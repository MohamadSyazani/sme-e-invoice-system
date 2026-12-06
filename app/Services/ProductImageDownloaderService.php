<?php

namespace App\Services;

use finfo;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ProductImageDownloaderService
{
    public const MAX_BYTES = 5242880; // 5 MB

    public const MAX_REDIRECTS = 3;

    private const TEMP_PATH_REGEX = '/^products\/tmp\/[a-zA-Z0-9\-_]+\.(jpg|jpeg|png|webp)$/';

    /**
     * @var array<string, string>
     */
    private const ALLOWED_MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function __construct(
        private readonly DnsHostResolver $dnsResolver,
    ) {}

    public function isValidTempPath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        return preg_match(self::TEMP_PATH_REGEX, $path) === 1;
    }

    public function deleteTemp(?string $tmpPath): void
    {
        if (! $this->isValidTempPath($tmpPath)) {
            return;
        }

        if (Storage::disk('public')->exists($tmpPath)) {
            Storage::disk('public')->delete($tmpPath);
        }
    }

    public function promoteToPermanent(string $tmpPath): string
    {
        if (! $this->isValidTempPath($tmpPath)) {
            throw new InvalidArgumentException('Invalid temporary image path.');
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($tmpPath)) {
            throw new RuntimeException('Selected temporary product image no longer exists.');
        }

        $ext = strtolower((string) pathinfo($tmpPath, PATHINFO_EXTENSION));
        $permanentPath = 'products/'.Str::uuid().'.'.$ext;

        $disk->move($tmpPath, $permanentPath);

        return $permanentPath;
    }

    /**
     * Download an external image URL to temporary storage after strict SSRF, redirect, size, and MIME verification.
     */
    public function downloadToTemp(string $url): string
    {
        $verified = $this->downloadVerifiedBinary($url);
        $tmpPath = 'products/tmp/'.Str::uuid().'.'.$verified['ext'];

        Storage::disk('public')->put($tmpPath, $verified['body']);

        return $tmpPath;
    }

    /**
     * @return array{body: string, ext: string}
     */
    private function downloadVerifiedBinary(string $url): array
    {
        $currentUrl = trim($url);
        $this->assertSafeExternalUrl($currentUrl);

        $verifySsl = (bool) config('services.http.verify_ssl', true);
        $userAgent = (string) config('services.http.user_agent', 'SME-EInvoice-Workshop2/1.0 (UTeM Academic Project)');

        $response = null;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $response = Http::withOptions([
                'verify' => $verifySsl,
                'allow_redirects' => false,
            ])
                ->timeout(15)
                ->connectTimeout(5)
                ->withHeaders([
                    'User-Agent' => $userAgent,
                    'Accept' => 'image/avif,image/webp,image/png,image/jpeg,*/*;q=0.8',
                ])
                ->get($currentUrl);

            if (! $this->isRedirectResponse($response)) {
                break;
            }

            if ($hop === self::MAX_REDIRECTS) {
                throw new InvalidArgumentException('Image URL exceeded maximum allowed redirects.');
            }

            $location = trim((string) $response->header('Location'));
            if ($location === '') {
                throw new InvalidArgumentException('Image host returned an empty redirect target.');
            }

            $currentUrl = $this->resolveRedirectUrl($currentUrl, $location);
            $this->assertSafeExternalUrl($currentUrl);
        }

        if (! $response || ! $response->successful()) {
            $status = $response ? $response->status() : 0;
            throw new RuntimeException("Unable to download selected image (HTTP {$status}).");
        }

        $contentLength = (int) $response->header('Content-Length', 0);
        if ($contentLength > self::MAX_BYTES) {
            throw new InvalidArgumentException('Selected image exceeds the 5 MB maximum file size.');
        }

        $body = $response->body();
        $byteLength = strlen($body);

        if ($byteLength === 0) {
            throw new RuntimeException('Downloaded image file is empty.');
        }

        if ($byteLength > self::MAX_BYTES) {
            throw new InvalidArgumentException('Selected image exceeds the 5 MB maximum file size.');
        }

        return [
            'body' => $body,
            'ext' => $this->detectVerifiedImageExtension($body),
        ];
    }

    public function assertSafeExternalUrl(string $url): void
    {
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new InvalidArgumentException('Invalid image URL format.');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            throw new InvalidArgumentException('Unable to parse image URL.');
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if ($scheme !== 'https') {
            throw new InvalidArgumentException('Only HTTPS image URLs are permitted.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('Embedded credentials in image URLs are not allowed.');
        }

        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            throw new InvalidArgumentException('Non-standard ports are not allowed for image retrieval.');
        }

        $rawHost = strtolower(trim((string) ($parts['host'] ?? '')));
        $host = trim($rawHost, '[]');

        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException('Local or internal image hosts are blocked.');
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            if (! $this->isPublicIp($host)) {
                throw new InvalidArgumentException('Private, loopback, or reserved IP addresses are blocked.');
            }

            return;
        }

        $resolvedIps = $this->dnsResolver->resolve($host);
        if ($resolvedIps === []) {
            throw new InvalidArgumentException('Unable to resolve external image host.');
        }

        foreach ($resolvedIps as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw new InvalidArgumentException('Image host resolved to a restricted internal IP address.');
            }
        }
    }

    private function isPublicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return false;
        }

        $packed = @inet_pton($ip);
        if ($packed !== false && strlen($packed) === 16) {
            // Unwrap IPv4-mapped IPv6 addresses (::ffff:w.x.y.z) before standard range checks
            $v4Prefix = substr($packed, 0, 12);
            if ($v4Prefix === str_repeat("\x00", 10)."\xff\xff") {
                $mappedV4 = @inet_ntop(substr($packed, 12, 4));

                return is_string($mappedV4) && $this->isPublicIp($mappedV4);
            }
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            $long = ip2long($ip);
            if ($long !== false && $long >= ip2long('100.64.0.0') && $long <= ip2long('100.127.255.255')) {
                return false;
            }
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false && $packed !== false) {
            $firstByte = ord($packed[0]);
            $secondByte = ord($packed[1]);

            // Block multicast (ff00::/8) & unique local / link-local ranges explicitly
            if ($firstByte === 0xFF || ($firstByte & 0xFE) === 0xFC || ($firstByte === 0xFE && ($secondByte & 0xC0) === 0x80)) {
                return false;
            }
        }

        return true;
    }

    private function isRedirectResponse(Response $response): bool
    {
        return in_array($response->status(), [301, 302, 303, 307, 308], true);
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (preg_match('/^https?:\/\//i', $location) === 1) {
            return $location;
        }

        $base = parse_url($baseUrl);
        if (! is_array($base) || empty($base['scheme']) || empty($base['host'])) {
            throw new InvalidArgumentException('Invalid redirect base URL.');
        }

        $origin = $base['scheme'].'://'.$base['host'];
        if (str_starts_with($location, '//')) {
            return $base['scheme'].':'.$location;
        }

        if (str_starts_with($location, '/')) {
            return $origin.$location;
        }

        $basePath = (string) ($base['path'] ?? '/');
        $dir = str_ends_with($basePath, '/') ? $basePath : rtrim(dirname($basePath), '/').'/';

        return $origin.$dir.$location;
    }

    private function detectVerifiedImageExtension(string $binary): string
    {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = strtolower((string) $finfo->buffer($binary));

        if (! array_key_exists($detectedMime, self::ALLOWED_MIME_TO_EXT)) {
            throw new InvalidArgumentException('Downloaded file is not a valid JPEG, PNG, or WEBP image.');
        }

        $imageInfo = @getimagesizefromstring($binary);
        if (! is_array($imageInfo) || empty($imageInfo[0]) || empty($imageInfo[1]) || empty($imageInfo['mime'])) {
            throw new InvalidArgumentException('Downloaded payload failed binary image structure inspection.');
        }

        $structureMime = strtolower((string) $imageInfo['mime']);
        if (! array_key_exists($structureMime, self::ALLOWED_MIME_TO_EXT)) {
            throw new InvalidArgumentException('Unsupported image MIME type returned by host.');
        }

        return self::ALLOWED_MIME_TO_EXT[$structureMime];
    }
}
