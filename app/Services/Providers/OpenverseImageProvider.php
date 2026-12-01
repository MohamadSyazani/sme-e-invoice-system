<?php

namespace App\Services\Providers;

use Illuminate\Support\Facades\Log;
use Throwable;

class OpenverseImageProvider extends AbstractImageProvider
{
    public function providerKey(): string
    {
        return 'openverse';
    }

    public function providerName(): string
    {
        return 'Openverse';
    }

    public function isConfigured(): bool
    {
        return trim((string) config('services.openverse.api_url', '')) !== '';
    }

    public function search(string $query, int $perPage = 6): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $apiUrl = (string) config('services.openverse.api_url', 'https://api.openverse.org/v1/images/');
        $token = trim((string) config('services.openverse.token', ''));

        try {
            $request = $this->httpClient();
            if ($token !== '') {
                $request = $request->withToken($token);
            }

            $response = $request->get($apiUrl, [
                'q' => $query,
                'page_size' => max(1, min(20, $perPage)),
                'mature' => 'false',
                'format' => 'json',
            ]);

            if (! $response->successful()) {
                Log::warning('Openverse image search failed', [
                    'status' => $response->status(),
                    'query' => $query,
                ]);

                return [];
            }

            $results = $response->json('results');
            if (! is_array($results)) {
                return [];
            }

            $candidates = [];
            foreach ($results as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $license = strtoupper(trim((string) ($item['license'] ?? 'CC')));
                $licenseVersion = trim((string) ($item['license_version'] ?? ''));
                $licenseLabel = $licenseVersion !== '' ? "{$license} {$licenseVersion}" : $license;

                $normalized = $this->buildCandidate(
                    (string) ($item['id'] ?? ''),
                    (string) ($item['title'] ?? ''),
                    (string) ($item['thumbnail'] ?? ''),
                    (string) ($item['url'] ?? ''),
                    (int) ($item['width'] ?? 0),
                    (int) ($item['height'] ?? 0),
                    (string) ($item['source'] ?? 'Openverse'),
                    (string) ($item['foreign_landing_url'] ?? ''),
                    $licenseLabel
                );

                if ($normalized !== null) {
                    $candidates[] = $normalized;
                }
            }

            return $candidates;
        } catch (Throwable $e) {
            Log::warning('Openverse image search exception', [
                'query' => $query,
                'message' => $e->getMessage(),
            ]);

            return [];
        }
    }
}
