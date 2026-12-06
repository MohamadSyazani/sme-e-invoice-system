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
     * Parse an explicit customer or WhatsApp item list into matched catalog SKUs.
     *
     * @return array{
     *     status: string,
     *     http_status: int,
     *     items?: array<int, array{product_id: int, qty: int, sale_mode: string}>,
     *     unavailable_items?: array<int, string>,
     *     message?: string
     * }
     */
    public function parse(string $rawText): array
    {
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
            'stock_quantity',
        ]);

        $catalogById = $activeProducts->keyBy('id');
        $systemPrompt = $this->buildSystemPrompt($activeProducts->toJson());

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
                    'temperature' => 0.0,
                    'max_tokens' => 2048,
                    'response_format' => ['type' => 'json_object'],
                ]);

            if (! $response->successful()) {
                Log::error('Groq POS order parser request failed', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return [
                    'status' => 'error',
                    'http_status' => 500,
                    'message' => 'Unable to parse order right now. Please add items manually from the catalog.',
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

            $rawUnavailable = [];
            if (isset($parsedData['unavailable_items']) && is_array($parsedData['unavailable_items'])) {
                $rawUnavailable = array_merge($rawUnavailable, $parsedData['unavailable_items']);
            }
            if (isset($parsedData['unmatched']) && is_array($parsedData['unmatched'])) {
                $rawUnavailable = array_merge($rawUnavailable, $parsedData['unmatched']);
            }

            $unavailableItems = array_values(array_filter(
                array_map(fn ($entry): string => trim(strip_tags((string) $entry)), $rawUnavailable),
                fn (string $entry): bool => $entry !== ''
            ));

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

                if ((int) $product->stock_quantity <= 0) {
                    $unavailableItems[] = "{$product->name} (out of stock)";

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

            return [
                'status' => 'success',
                'http_status' => 200,
                'items' => $items,
                'unavailable_items' => array_values(array_unique($unavailableItems)),
            ];
        } catch (Throwable $e) {
            Log::error('Groq POS order parser exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'http_status' => 500,
                'message' => 'Unable to parse order right now. Please add items manually from the catalog.',
            ];
        }
    }

    private function buildSystemPrompt(string $catalogJson): string
    {
        return "
        You are a strict Malaysian hardware store POS order parser.
        Extract ONLY the hardware items and quantities explicitly requested in the customer or WhatsApp message, and match them strictly against the active catalog JSON below.

        STRICT PARSING RULES:
        1. Respond ONLY with a valid JSON object formatted exactly like this:
           { \"status\": \"success\", \"items\": [ { \"product_id\": 1, \"qty\": 10, \"sale_mode\": \"BASE\" } ], \"unavailable_items\": [\"requested item not sold or out of stock\"] }
        2. EXPLICIT ITEMS ONLY: Never guess, invent, or recommend extra/unrequested supplies. Extract only items explicitly asked for by the customer.
        3. EXACT PRODUCT TYPE ONLY: Every \"product_id\" MUST exist verbatim in the Catalog below. Never substitute a different tool, material, or dimension just because it is in a similar category.
           - Example: 'spanar' (wrench/spanner) is NOT 'pliers' (playar).
           - Example: 'tukul' (hammer) is NOT 'paku' (nails).
           - Example: 'besi Y12' is NOT 'besi Y10'.
           - If an explicitly requested item is not in the catalog or has stock_quantity <= 0, put it in \"unavailable_items\" and DO NOT add any substitute to \"items\".
        4. Direct Malay-to-English translations are allowed ONLY for the exact same item:
           - simen = cement, bata = brick, besi = steel/rebar, paku = nail, dawai = wire, cat = paint, paip = pipe, gam = glue/solvent, playar = pliers, spanar = wrench/spanner, skru = screw, tukul = hammer.
        5. Unit translations: beg = bag, btg/batang = piece/rod/length, kotak = box, tong = bucket/tin.
        6. BULK VS BASE: Set \"sale_mode\" to \"BULK\" ONLY when the customer asks for a bulk unit ('kotak', 'pallet', 'tong', 'roll', 'bundle') AND the matched product has a non-null \"bulk_unit_type\"; otherwise use \"BASE\".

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
