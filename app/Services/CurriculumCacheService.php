<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CurriculumCacheService
{
    private const CACHE_KEY = 'curricula.snapshot';

    /**
     * @return array{
     *     curricula: list<array<string, mixed>>,
     *     synced_at: ?string
     * }
     */
    public function getSnapshot(): array
    {
        return Cache::get(self::CACHE_KEY, [
            'curricula' => [],
            'synced_at' => null,
        ]);
    }

    /**
     * @param list<array<string, mixed>> $curricula
     */
    public function storeSnapshot(array $curricula): void
    {
        Cache::forever(self::CACHE_KEY, [
            'curricula' => $curricula,
            'synced_at' => now()->toIso8601String(),
        ]);
    }
}