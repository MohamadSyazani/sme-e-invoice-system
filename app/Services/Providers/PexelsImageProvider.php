<?php

namespace App\Services\Providers;

use Illuminate\Support\Facades\Log;
use Throwable;

class PexelsImageProvider extends AbstractImageProvider
{
    private const API_URL = 'https://api.pexels.com/v1/search';

    public function providerKey(): string
    {
        return 'pexels';
    }

    public function providerName(): string
    {
        return 'Pexels';
    }

    public function isConfigured(): bool
    {
        return trim((string) config('services.pexels.api_key', '')) !== '';
    }

    public function search(string $query, int $perPage = 6): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $apiKey = trim((string) config('services.pexels.api_key', ''));

        try {
            $response = $this->httpClient()
                ->withHeaders(['Authorization' => $apiKey])
                ->get(self::API_URL, [
                    'query' => $query,
                    'per_page' => max(1, min(20, $perPage)),
                ]);

            if (! $response->successful()) {
                Log::warning('Pexels image search failed', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return [];
            }

            $photos = $response->json('photos');
            if (! is_array($photos)) {
                return [];
            }

            $candidates = [];
            foreach ($photos as $photo) {
                if (! is_array($photo)) {
                    continue;
                }

                $src = is_array($photo['src'] ?? null) ? $photo['src'] : [];
                $fullUrl = (string) ($src['large2x'] ?? ($src['large'] ?? ($src['original'] ?? '')));
                $thumbUrl = (string) ($src['medium'] ?? ($src['small'] ?? $fullUrl));

                $normalized = $this->buildCandidate(
                    (string) ($photo['id'] ?? ''),
                    (string) ($photo['alt'] ?? 'Hardware Photo'),
                    $thumbUrl,
                    $fullUrl,
                    (int) ($photo['width'] ?? 0),
                    (int) ($photo['height'] ?? 0),
                    'Pexels',
                    (string) ($photo['url'] ?? $fullUrl),
                    'Pexels License'
                );

                if ($normalized !== null) {
                    $candidates[] = $normalized;
                }
            }

            return $candidates;
        } catch (Throwable $e) {
            Log::warning('Pexels image search exception', [
                'query' => $query,
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
