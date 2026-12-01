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

                $fullUrl = (string) ($item['url'] ?? '');
                $cleanThumbnail = $this->sanitizeThumbnailUrl((string) ($item['thumbnail'] ?? ''), $fullUrl);

                $normalized = $this->buildCandidate(
                    (string) ($item['id'] ?? ''),
                    (string) ($item['title'] ?? ''),
                    $cleanThumbnail,
                    $fullUrl,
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

    private function sanitizeThumbnailUrl(string $thumbnailUrl, string $fullUrl): string
    {
        $raw = trim($thumbnailUrl);
        if ($raw === '') {
            return trim($fullUrl);
        }

        $parts = parse_url($raw);
        if (! is_array($parts) || ! isset($parts['query'])) {
            return $raw;
        }

        parse_str($parts['query'], $params);
        if (! is_array($params) || ! array_key_exists('format', $params)) {
            return $raw;
        }

        if (strtolower((string) $params['format']) !== 'json') {
            return $raw;
        }

        unset($params['format']);

        $scheme = isset($parts['scheme']) ? $parts['scheme'].'://' : '';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':'.$parts['port'] : '';
        $path = $parts['path'] ?? '';
        $query = $params !== [] ? '?'.http_build_query($params) : '';
        $fragment = isset($parts['fragment']) ? '#'.$parts['fragment'] : '';

        return "{$scheme}{$host}{$port}{$path}{$query}{$fragment}";
    }
}
