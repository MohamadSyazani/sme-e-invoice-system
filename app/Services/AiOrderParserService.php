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
     * Parse natural-language contractor messages into matched catalog items.
     *
     * @return array{status: string, http_status: int, items?: array<int, mixed>, unmatched?: array<int, mixed>, message?: string}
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

        $catalog = Product::where('status', 'ACTIVE')->get([
            'id', 'sku', 'name', 'unit_type', 'bulk_unit_type', 'bulk_conversion_rate',
        ])->toJson();

        $systemPrompt = "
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

        Catalog: {$catalog}
        ";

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

            $items = isset($parsedData['items']) && is_array($parsedData['items'])
                ? $parsedData['items']
                : (array_is_list($parsedData) ? $parsedData : []);

            $unmatched = isset($parsedData['unmatched']) && is_array($parsedData['unmatched'])
                ? array_values(array_map(fn ($entry) => trim(strip_tags((string) $entry)), $parsedData['unmatched']))
                : [];

            return [
                'status' => 'success',
                'http_status' => 200,
                'items' => $items,
                'unmatched' => $unmatched,
            ];
        } catch (Throwable $e) {
            Log::error('Groq POS order parser exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'http_status' => 500,
                'message' => 'Unable to parse contractor message right now.',
            ];
        }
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
