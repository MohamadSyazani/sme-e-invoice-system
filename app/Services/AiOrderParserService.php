<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class AiOrderParserService
{
    private const GROQ_ENDPOINT = 'https://api.groq.com/openai/v1/chat/completions';

    private const MODEL = 'openai/gpt-oss-20b';

    /**
     * Parse natural-language contractor messages or project descriptions into matched catalog items.
     *
     * @return array{
     *     status: string,
     *     http_status: int,
     *     mode?: string,
     *     detected_intent?: string,
     *     project_summary?: string,
     *     items?: array<int, array{product_id: int, qty: int, sale_mode: string}>,
     *     unmatched?: array<int, string>,
     *     message?: string
     * }
     */
    public function parse(string $rawText, string $mode = 'auto'): array
    {
        $resolvedMode = in_array($mode, ['auto', 'direct', 'estimator'], true) ? $mode : 'auto';

        $apiKey = trim((string) config('services.groq.api_key', ''));
        if ($apiKey === '') {
            return [
                'status' => 'error',
                'http_status' => 500,
                'message' => 'Missing GROQ_API_KEY in .env',
            ];
        }

        $activeProducts = Product::where('status', 'ACTIVE')->get([
            'id',
            'sku',
            'name',
            'category',
            'unit_type',
            'bulk_unit_type',
            'bulk_conversion_rate',
        ]);

        $catalogById = $activeProducts->keyBy('id');
        $systemPrompt = $this->buildSystemPrompt($resolvedMode, $activeProducts->toJson());

        try {
            $verifySsl = (bool) config('services.http.verify_ssl', true);

            $response = Http::withOptions(['verify' => $verifySsl])
                ->timeout(30)
                ->connectTimeout(10)
                ->withToken($apiKey)
                ->withHeaders([
                    'User-Agent' => 'SME-Hardware-Hub/1.0',
                    'Accept' => 'application/json',
                ])
                ->post(self::GROQ_ENDPOINT, [
                    'model' => self::MODEL,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $rawText],
                    ],
                    'temperature' => $resolvedMode === 'direct' ? 0.0 : 0.2,
                    'max_tokens' => 2048,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::error('Groq POS order parser request failed', [
                    'mode' => $resolvedMode,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'status' => 'error',
                    'http_status' => 500,
                    'message' => $response->json('error.message') ?? ('Groq API Error ('.$response->status().')'),
                ];
            }

            $rawContent = (string) $response->json('choices.0.message.content', '');
            $parsedData = $this->decodeJsonObject($rawContent);

            if (! is_array($parsedData)) {
                return [
                    'status' => 'error',
                    'http_status' => 422,
                    'message' => 'AI returned an unreadable format.',
                ];
            }

            $rawItems = isset($parsedData['items']) && is_array($parsedData['items'])
                ? $parsedData['items']
                : (array_is_list($parsedData) ? $parsedData : []);

            $items = [];
            foreach ($rawItems as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $productId = (int) ($row['product_id'] ?? 0);
                /** @var Product|null $product */
                $product = $catalogById->get($productId);
                if (! $product) {
                    continue;
                }

                $qty = max(1, (int) ($row['qty'] ?? 1));
                $requestedSaleMode = strtoupper((string) ($row['sale_mode'] ?? 'BASE'));
                $saleMode = ($requestedSaleMode === 'BULK' && ! empty($product->bulk_unit_type))
                    ? 'BULK'
                    : 'BASE';

                $items[] = [
                    'product_id' => $product->id,
                    'qty' => $qty,
                    'sale_mode' => $saleMode,
                ];
            }

            $unmatched = isset($parsedData['unmatched']) && is_array($parsedData['unmatched'])
                ? array_values(array_filter(
                    array_map(fn ($entry): string => trim(strip_tags((string) $entry)), $parsedData['unmatched']),
                    fn (string $entry): bool => $entry !== ''
                ))
                : [];

            $detectedIntent = match ($resolvedMode) {
                'direct' => 'direct',
                'estimator' => 'estimator',
                default => $this->resolveAutoIntent($parsedData),
            };

            $payload = [
                'status' => 'success',
                'http_status' => 200,
                'mode' => $resolvedMode,
                'detected_intent' => $detectedIntent,
                'items' => $items,
                'unmatched' => $unmatched,
            ];

            if ($detectedIntent === 'estimator') {
                $summary = trim(strip_tags((string) ($parsedData['project_summary'] ?? 'Recommended hardware bundle from active catalog.')));
                $payload['project_summary'] = $summary !== ''
                    ? $summary
                    : 'Recommended hardware bundle from active catalog.';
            }

            return $payload;
        } catch (Throwable $e) {
            Log::error('Groq POS order parser exception', [
                'mode' => $resolvedMode,
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'http_status' => 500,
                'message' => 'Unable to parse contractor message right now.',
            ];
        }
    }

    private function resolveAutoIntent(array $parsedData): string
    {
        $rawIntent = strtolower(trim((string) ($parsedData['detected_intent'] ?? '')));
        if (in_array($rawIntent, ['direct', 'estimator'], true)) {
            return $rawIntent;
        }

        $summary = trim(strip_tags((string) ($parsedData['project_summary'] ?? '')));

        return $summary !== '' ? 'estimator' : 'direct';
    }

    private function buildSystemPrompt(string $mode, string $catalogJson): string
    {
        if ($mode === 'auto') {
            return "
            You are a smart Malaysian hardware store POS AI Assistant.
            Automatically detect whether the user typed:
            - 'direct': a shopping list / contractor order of specific items and quantities (e.g. '5 beg simen, 10 paip PVC').
            - 'estimator': a repair, plumbing, electrical, painting, or renovation problem/job description (e.g. 'baiki paip sinki bocor dan cat bilik').

            STRICT SMART ASSISTANT RULES:
            1. Respond ONLY with a valid JSON object:
               - If 'direct': { \"status\": \"success\", \"detected_intent\": \"direct\", \"items\": [ { \"product_id\": 1, \"qty\": 10, \"sale_mode\": \"BASE\" } ], \"unmatched\": [\"missing item\"] }
               - If 'estimator': { \"status\": \"success\", \"detected_intent\": \"estimator\", \"project_summary\": \"Brief 1-2 sentence plain-text bill-of-materials explanation\", \"items\": [ { \"product_id\": 1, \"qty\": 2, \"sale_mode\": \"BASE\" } ], \"unmatched\": [\"missing material name\"] }
            2. CATALOG-ONLY PRODUCT IDS: Every \"product_id\" MUST exist verbatim in the Catalog below. Never invent IDs or substitute a wrong tool/material.
            3. DIRECT MODE EXACTNESS: For 'direct' requests, match only the exact product type (Malay-to-English allowed: simen=cement, bata=brick, besi=steel/rebar, paku=nail, dawai=wire, cat=paint, paip=pipe, gam=glue/solvent, playar=pliers, spanar=wrench/spanner, skru=screw). Put missing items in \"unmatched\".
            4. ESTIMATOR MODE BUNDLES: For 'estimator' jobs, recommend practical hardware items from the catalog with realistic quantities and put essential missing items in \"unmatched\". Keep \"project_summary\" plain text (no HTML).
            5. BULK VS BASE: Set \"sale_mode\" to \"BULK\" only when bulk is requested/warranted AND the product has a non-null \"bulk_unit_type\"; otherwise use \"BASE\".

            Catalog: {$catalogJson}
            ";
        }

        if ($mode === 'estimator') {
            return "
            You are an expert Malaysian hardware store AI Project Estimator.
            Given a customer's repair, plumbing, electrical, painting, or renovation problem (in English or Bahasa Melayu), recommend a practical hardware bundle strictly using products available in the JSON catalog below.

            STRICT ESTIMATOR RULES:
            1. Respond ONLY with a valid JSON object formatted exactly like this:
               { \"status\": \"success\", \"project_summary\": \"Brief 1-2 sentence bill-of-materials explanation\", \"items\": [ { \"product_id\": 1, \"qty\": 2, \"sale_mode\": \"BASE\" } ], \"unmatched\": [\"missing material name\"] }
            2. CATALOG-ONLY PRODUCT IDS: Every \"product_id\" MUST exist verbatim in the Catalog below. Estimate realistic quantities needed for the job.
            3. UNMATCHED ITEMS: If the job requires essential items not found in the catalog, list them concisely in \"unmatched\" instead of inventing fake IDs.
            4. BULK VS BASE: Set \"sale_mode\" to \"BULK\" only when a bulk quantity is warranted AND the product has a non-null \"bulk_unit_type\"; otherwise use \"BASE\".
            5. Keep \"project_summary\" plain text (no HTML tags or markdown scripts).

            Catalog: {$catalogJson}
            ";
        }

        return "
        You are a strict hardware store inventory matcher.
        Analyze the Malaysian contractor message and match items ONLY to the exact product in the provided JSON catalog.

        STRICT MATCHING RULES:
        1. Respond ONLY with a valid JSON object formatted exactly like this:
           { \"status\": \"success\", \"items\": [ { \"product_id\": 1, \"qty\": 10, \"sale_mode\": \"BASE\" } ], \"unmatched\": [\"item name\"] }
        2. EXACT PRODUCT TYPE ONLY: Never substitute a different tool, material, or dimension just because it is in a similar category.
           - Example: 'spanar' (wrench/spanner) is NOT 'pliers' (playar).
           - Example: 'tukul' (hammer) is NOT 'paku' (nails).
           - Example: 'besi Y12' is NOT 'besi Y10'.
           - If the exact product type is not in the catalog, you MUST put it in the \"unmatched\" array and DO NOT add any substitute to \"items\".
        3. Direct Malay-to-English translations are allowed ONLY for the exact same item:
           - simen = cement, bata = brick, besi = steel/rebar, paku = nail, dawai = wire, cat = paint, paip = pipe, gam = glue/solvent, playar = pliers, spanar = wrench/spanner, skru = screw.
        4. Unit translations: beg = bag, btg/batang = piece/rod/length, kotak = box, tong = bucket/tin.
        5. If the user asks for a bulk unit ('kotak', 'pallet', 'tong', 'roll', 'bundle') AND the matched product has a non-null 'bulk_unit_type', set 'sale_mode' to 'BULK'. Otherwise, set 'sale_mode' to 'BASE'.

        Catalog: {$catalogJson}
        ";
    }

    /**
     * Extract and decode a JSON payload returned by an LLM response.
     *
     * @return array<string, mixed>|null
     */
    private function decodeJsonObject(string $rawContent): ?array
    {
        $cleanJson = preg_replace('/<think>.*?<\/think>/is', '', $rawContent) ?? $rawContent;
        $cleanJson = preg_replace('/```(?:json)?\s*/i', '', $cleanJson) ?? $cleanJson;
        $cleanJson = trim(str_replace('```', '', $cleanJson));

        $start = strpos($cleanJson, '{');
        $end = strrpos($cleanJson, '}');
        if ($start !== false && $end !== false && $end >= $start) {
            $cleanJson = substr($cleanJson, $start, $end - $start + 1);
        }

        $decoded = json_decode($cleanJson, true);

        return is_array($decoded) ? $decoded : null;
    }
}
