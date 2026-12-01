<?php

namespace App\Services;

use App\Contracts\ImageSearchProviderInterface;
use App\Services\Providers\OpenverseImageProvider;
use App\Services\Providers\PexelsImageProvider;
use App\Services\Providers\PixabayImageProvider;
use Illuminate\Support\Facades\Cache;

class ProductImageRetrieverService
{
    private const CACHE_TTL_SECONDS = 86400;

    private const TARGET_MIN_CANDIDATES = 3;

    private const MAX_CANDIDATES = 8;

    public function __construct(
        private readonly OpenverseImageProvider $openverse,
        private readonly PixabayImageProvider $pixabay,
        private readonly PexelsImageProvider $pexels,
    ) {}

    /**
     * Search configured providers using tiered specific-to-general queries with automatic failover.
     *
     * @return array{
     *     candidates: array<int, array<string, mixed>>,
     *     queries_tried: array<int, string>,
     *     used_fallback_query: bool,
     *     matched_query: string,
     *     providers_used: array<int, string>
     * }
     */
    public function retrieve(
        string $name,
        ?string $brand = null,
        ?string $modelNumber = null,
        ?string $category = null
    ): array {
        $queries = $this->buildTieredQueries($name, $brand, $modelNumber, $category);
        /** @var array<int, ImageSearchProviderInterface> $providers */
        $providers = [$this->openverse, $this->pixabay, $this->pexels];

        $candidatesByUrl = [];
        $queriesTried = [];
        $providersUsed = [];
        $matchedQuery = '';
        $usedFallbackQuery = false;

        foreach ($queries as $tierIndex => $query) {
            $queriesTried[] = $query;

            foreach ($providers as $provider) {
                if (! $provider->isConfigured()) {
                    continue;
                }

                $cacheKey = 'product_image_search:'.$provider->providerKey().':'.sha1(strtolower($query));
                $results = Cache::get($cacheKey);

                if (! is_array($results) || $results === []) {
                    $results = $provider->search($query, 6);
                    if ($results !== []) {
                        Cache::put($cacheKey, $results, self::CACHE_TTL_SECONDS);
                    }
                }

                if ($results === []) {
                    continue;
                }

                foreach ($results as $item) {
                    $fullUrl = (string) ($item['full_url'] ?? '');
                    if ($fullUrl === '' || isset($candidatesByUrl[$fullUrl])) {
                        continue;
                    }

                    $candidatesByUrl[$fullUrl] = $item;

                    if (! in_array($provider->providerKey(), $providersUsed, true)) {
                        $providersUsed[] = $provider->providerKey();
                    }

                    if ($tierIndex === 0 && $matchedQuery === '') {
                        $matchedQuery = $query;
                    } elseif ($tierIndex > 0) {
                        $usedFallbackQuery = true;
                        $matchedQuery = $query;
                    }

                    if (count($candidatesByUrl) >= self::MAX_CANDIDATES) {
                        break 3;
                    }
                }

                if (count($candidatesByUrl) >= self::TARGET_MIN_CANDIDATES && $tierIndex === 0) {
                    break 2;
                }
            }

            if (count($candidatesByUrl) >= self::TARGET_MIN_CANDIDATES) {
                break;
            }
        }

        return [
            'candidates' => array_values($candidatesByUrl),
            'queries_tried' => $queriesTried,
            'used_fallback_query' => $usedFallbackQuery,
            'matched_query' => $matchedQuery,
            'providers_used' => $providersUsed,
        ];
    }

    /**
     * @return array<int, string>
     */
    private function buildTieredQueries(
        string $name,
        ?string $brand,
        ?string $modelNumber,
        ?string $category
    ): array {
        $cleanName = $this->cleanTerm($name);
        $cleanBrand = $this->cleanTerm((string) $brand);
        $cleanModel = $this->cleanTerm((string) $modelNumber);
        $cleanCategory = $this->cleanTerm((string) $category);

        $rawQueries = [];

        if ($cleanBrand !== '' || $cleanModel !== '') {
            $rawQueries[] = $this->deduplicateWords(implode(' ', array_filter([$cleanBrand, $cleanModel, $cleanName])));
        }

        if ($cleanBrand !== '' && $cleanModel !== '') {
            $rawQueries[] = $this->deduplicateWords("{$cleanBrand} {$cleanName}");
        }

        if ($cleanCategory !== '' && strtolower($cleanCategory) !== 'general hardware') {
            $rawQueries[] = $this->deduplicateWords("{$cleanName} {$cleanCategory}");
        }

        $rawQueries[] = $this->deduplicateWords($cleanName);

        $simplifiedName = $this->simplifyProductName($cleanName, $cleanBrand);
        if ($simplifiedName !== '') {
            $rawQueries[] = $simplifiedName;

            foreach ($this->extractCoreNounPhrases($simplifiedName) as $phrase) {
                $rawQueries[] = $phrase;
            }
        }

        $deduped = [];
        $seenLower = [];
        foreach ($rawQueries as $q) {
            $trimmed = trim($q);
            if ($trimmed === '') {
                continue;
            }
            $lower = strtolower($trimmed);
            if (isset($seenLower[$lower])) {
                continue;
            }
            $seenLower[$lower] = true;
            $deduped[] = $trimmed;
        }

        return $deduped;
    }

    /**
     * Deduplicate repeated tokens within a query case-insensitively while preserving word order.
     */
    private function deduplicateWords(string $query): string
    {
        $tokens = preg_split('/\s+/', trim($query)) ?: [];
        $unique = [];
        $seen = [];

        foreach ($tokens as $token) {
            $lower = strtolower($token);
            if ($token === '' || isset($seen[$lower])) {
                continue;
            }
            $seen[$lower] = true;
            $unique[] = $token;
        }

        return implode(' ', $unique);
    }

    /**
     * Strip model codes, digit-bearing measurement tokens, uppercase model prefixes before numbers, and brand.
     */
    private function simplifyProductName(string $name, string $brand): string
    {
        $tokens = preg_split('/\s+/', trim($name)) ?: [];
        $brandTokens = array_map(
            'strtolower',
            array_filter(preg_split('/\s+/', trim($brand)) ?: [])
        );

        $kept = [];
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            $plain = trim($token, "()[]{},.;:/");
            if ($plain === '') {
                continue;
            }

            if ($brandTokens !== [] && in_array(strtolower($plain), $brandTokens, true)) {
                continue;
            }

            if (preg_match('/\d/', $plain) === 1) {
                continue;
            }

            $nextPlain = $i + 1 < $count ? trim($tokens[$i + 1], "()[]{},.;:/") : '';
            if ($nextPlain !== '' && preg_match('/\d/', $nextPlain) === 1 && preg_match('/^[A-Z]{2,5}$/', $plain) === 1) {
                continue;
            }

            $kept[] = $plain;
        }

        return $this->deduplicateWords(implode(' ', $kept));
    }

    /**
     * Derive broader 3-word and 2-word trailing core hardware noun phrases for 3+ word product names.
     *
     * @return array<int, string>
     */
    private function extractCoreNounPhrases(string $cleanedName): array
    {
        $words = preg_split('/\s+/', trim($cleanedName)) ?: [];
        $count = count($words);
        $phrases = [];

        if ($count > 3) {
            $phrases[] = implode(' ', array_slice($words, -3));
        }

        if ($count >= 3) {
            $phrases[] = implode(' ', array_slice($words, -2));
        }

        return $phrases;
    }

    private function cleanTerm(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', strip_tags($value)));
    }
}
