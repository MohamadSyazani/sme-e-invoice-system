<?php

namespace App\Contracts;

interface ImageSearchProviderInterface
{
    public function providerKey(): string;

    public function providerName(): string;

    public function isConfigured(): bool;

    /**
     * Search a single provider and return normalized image candidates.
     *
     * @return array<int, array{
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
     * }>
     */
    public function search(string $query, int $perPage = 6): array;
}
