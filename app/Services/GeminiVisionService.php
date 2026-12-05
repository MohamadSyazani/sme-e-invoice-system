<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiVisionService
{
    private const ALLOWED_UNITS = ['PIECE', 'BAG', 'KG', 'METER', 'BOX', 'TIN', 'ROLL', 'SET'];

    /**
     * Scan an uploaded hardware photo via Gemini Vision and extract SKU attributes.
     *
     * @return array{status: string, data?: array<string, string>, message?: string}
     */
    public function scanHardwareImage(UploadedFile $image): array
    {
        $apiKey = trim((string) config('services.gemini.api_key', ''));
        if ($apiKey === '') {
            return [
                'status' => 'error',
                'message' => 'System Error: Gemini API Key is missing.',
            ];
        }

        $base64Image = base64_encode((string) file_get_contents($image->getPathname()));
        $mimeType = $image->getMimeType() ?: 'image/jpeg';
        $url = "https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent?key={$apiKey}";

        $payload = [
            'contents' => [
                [
                    'parts' => [
                        [
                            'text' => 'You are a hardware store assistant. Analyze this image and return a JSON object with these exact keys: "is_hardware" (boolean: true if this is a physical hardware/construction/plumbing/paint/tool product or packaging, false otherwise), "name" (string), "category" (string), "sku" (string, generate a short logical SKU like HW-XXX), "unit_type" (string, choose from PIECE, BAG, KG, METER, BOX, TIN, ROLL, SET). Output ONLY raw JSON, no markdown formatting.',
                        ],
                        [
                            'inline_data' => [
                                'mime_type' => $mimeType,
                                'data' => $base64Image,
                            ],
                        ],
                    ],
                ],
            ],
        ];

        try {
            $verifySsl = (bool) config('services.http.verify_ssl', true);

            $response = Http::withOptions(['verify' => $verifySsl])
                ->timeout(30)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post($url, $payload);

            if (! $response->successful()) {
                Log::error('Gemini Vision scan failed', [
                    'status' => $response->status(),
                    'error' => $response->json('error.message'),
                    'body' => $response->body(),
                ]);

                return [
                    'status' => 'error',
                    'message' => 'Unable to scan the hardware image right now. Please try again or enter SKU details manually.',
                ];
            }

            $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
            $cleanJson = trim(str_replace(['```json', '```'], '', $rawText));
            $decoded = json_decode($cleanJson, true);

            if (! is_array($decoded)) {
                Log::warning('Gemini Vision scan returned invalid JSON', [
                    'raw_text' => $rawText,
                ]);

                return [
                    'status' => 'error',
                    'message' => 'Unable to extract SKU details from this image. Please try another photo or enter details manually.',
                ];
            }

            if (($decoded['is_hardware'] ?? true) === false) {
                return [
                    'status' => 'error',
                    'message' => 'This photo does not look like a hardware product. Please upload a photo of a hardware item or its packaging.',
                ];
            }

            $unitType = strtoupper(trim((string) ($decoded['unit_type'] ?? 'PIECE')));
            if (! in_array($unitType, self::ALLOWED_UNITS, true)) {
                $unitType = 'PIECE';
            }

            return [
                'status' => 'success',
                'data' => [
                    'name' => trim(strip_tags((string) ($decoded['name'] ?? ''))),
                    'category' => trim(strip_tags((string) ($decoded['category'] ?? 'General Hardware'))),
                    'sku' => trim(strip_tags((string) ($decoded['sku'] ?? ''))),
                    'unit_type' => $unitType,
                ],
            ];
        } catch (Throwable $e) {
            Log::error('Gemini Vision scan exception', [
                'message' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'message' => 'Unable to scan the hardware image right now. Please try again or enter SKU details manually.',
            ];
        }
    }
}
