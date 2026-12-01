<?php

namespace App\Services\Providers;

use Illuminate\Support\Facades\Log;
use Throwable;

class PixabayImageProvider extends AbstractImageProvider
{
    private const API_URL = 'https://pixabay.com/api/';

    public function providerKey(): string
    {
        return 'pixabay';
    }

    public function providerName(): string
    {
        return 'Pixabay';
    }

    public function isConfigured(): bool
    {
        return trim((string) config('services.pixabay.api_key', '')) !== '';
    }

    public function search(string $query, int $perPage = 6): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $apiKey = trim((string) config('services.pixabay.api_key', ''));

        try {
            $response = $this->httpClient()->get(self::API_URL, [
                'key' => $apiKey,
                'q' => $query,
                'image_type' => 'photo',
                'safesearch' => 'true',
                'per_page' => max(3, min(20, $perPage)),
            ]);

            if (! $response->successful()) {
                Log::warning('Pixabay image search failed', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return [];
            }

            $hits = $response->json('hits');
            if (! is_array($hits)) {
                return [];
            }

            $candidates = [];
            foreach ($hits as $hit) {
                if (! is_array($hit)) {
                    continue;
                }

                $fullUrl = (string) ($hit['largeImageURL'] ?? ($hit['webformatURL'] ?? ''));
                $thumbUrl = (string) ($hit['webformatURL'] ?? ($hit['previewURL'] ?? $fullUrl));

                $normalized = $this->buildCandidate(
                    (string) ($hit['id'] ?? ''),
                    (string) ($hit['tags'] ?? 'Hardware Photo'),
                    $thumbUrl,
                    $fullUrl,
                    (int) ($hit['imageWidth'] ?? 0),
                    (int) ($hit['imageHeight'] ?? 0),
                    'Pixabay',
                    (string) ($hit['pageURL'] ?? $fullUrl),
                    'Pixabay License'
                );

                if ($normalized !== null) {
                    $candidates[] = $normalized;
                }
            }

            return $candidates;
        } catch (Throwable $e) {
            Log::warning('Pixabay image search exception', [
                'query' => $query,
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
