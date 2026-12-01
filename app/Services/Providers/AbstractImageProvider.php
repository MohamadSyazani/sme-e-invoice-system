<?php

namespace App\Services\Providers;

use App\Contracts\ImageSearchProviderInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

abstract class AbstractImageProvider implements ImageSearchProviderInterface
{
    protected const MIN_DIMENSION = 300;

    protected const MAX_ASPECT_RATIO = 3.5;

    protected function httpClient(): PendingRequest
    {
        $verifySsl = (bool) config('services.http.verify_ssl', true);
        $userAgent = (string) config('services.http.user_agent', 'SME-EInvoice-Workshop2/1.0 (UTeM Academic Project)');

        return Http::withOptions(['verify' => $verifySsl])
            ->timeout(10)
            ->connectTimeout(5)
            ->withHeaders([
                'User-Agent' => $userAgent,
                'Accept' => 'application/json',
            ]);
    }

    protected function isValidHttpsUrl(string $url): bool
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        $host = (string) parse_url($url, PHP_URL_HOST);

        return $scheme === 'https' && $host !== '';
    }

    protected function hasAcceptableDimensions(int $width, int $height): bool
    {
        if ($width < self::MIN_DIMENSION || $height < self::MIN_DIMENSION) {
            return false;
        }

        $ratio = max($width / $height, $height / $width);

        return $ratio <= self::MAX_ASPECT_RATIO;
    }

    /**
     * Normalize and validate a candidate item against HTTPS, size, and aspect-ratio filters.
     *
     * @return array{
     *     id: string,
     *     title: string,
     *     thumbnail_url: string,
     *     full_url: string,
     *     width: int,
     *     height: int,
     *     source_name: string,
     *     source_url: string,
     *     license: string,
     *     provider: string
     * }|null
     */
    protected function buildCandidate(
        string $id,
        string $title,
        string $thumbnailUrl,
        string $fullUrl,
        int $width,
        int $height,
        string $sourceName,
        string $sourceUrl,
        string $license
    ): ?array {
        $cleanFullUrl = trim($fullUrl);
        $cleanThumbUrl = trim($thumbnailUrl) !== '' ? trim($thumbnailUrl) : $cleanFullUrl;

        if (! $this->isValidHttpsUrl($cleanFullUrl) || ! $this->isValidHttpsUrl($cleanThumbUrl)) {
            return null;
        }

        if (! $this->hasAcceptableDimensions($width, $height)) {
            return null;
        }

        $cleanTitle = trim(strip_tags($title));

        return [
            'id' => $id,
            'title' => $cleanTitle !== '' ? $cleanTitle : 'Hardware Product Photo',
            'thumbnail_url' => $cleanThumbUrl,
            'full_url' => $cleanFullUrl,
            'width' => $width,
            'height' => $height,
            'source_name' => trim(strip_tags($sourceName)) ?: $this->providerName(),
            'source_url' => $this->isValidHttpsUrl($sourceUrl) ? trim($sourceUrl) : $cleanFullUrl,
            'license' => trim(strip_tags($license)) ?: 'Public License',
            'provider' => $this->providerKey(),
        ];
    }
}
