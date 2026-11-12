<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\HasCachedMediaInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;

final readonly class MediaCacheService
{
    public function getCachedMediaUrl(HasCachedMediaInterface&HasMedia $model, string $collection, ?string $conversion = null): ?string
    {
        $cacheKey = $model->getCacheKey($collection);
        $urls = $this->cachedUrls($cacheKey);
        $conversion ??= '';

        if (! array_key_exists($conversion, $urls)) {
            $urls[$conversion] = $this->resolveMediaUrl($model, $collection, $conversion);

            Cache::put($cacheKey, $urls, $model->getCacheTtl());
        }

        return $urls[$conversion];
    }

    public function flushCache(HasCachedMediaInterface&HasMedia $model, ?string $collection = null): void
    {
        $collections = filled($collection) ? Arr::wrap($collection) : $model->getMediaCollections();

        foreach ($collections as $collectionName) {
            $this->flushCollectionCache($model, $collectionName);
        }
    }

    private function resolveMediaUrl(HasMedia $model, string $collection, ?string $conversion = null): ?string
    {
        $media = $model->getFirstMedia($collection);

        if (! $media) {
            return null;
        }

        return filled($conversion) ? $media->getUrl($conversion) : $media->getUrl();
    }

    /**
     * Entries written before the urls of a collection shared one key hold a single url and are rebuilt.
     *
     * @return array<string, string|null>
     */
    private function cachedUrls(string $cacheKey): array
    {
        $urls = Cache::get($cacheKey);

        return is_array($urls) ? array_filter($urls, fn (mixed $url): bool => is_string($url) || $url === null) : [];
    }

    private function flushCollectionCache(HasCachedMediaInterface $model, string $collection): void
    {
        Cache::forget($model->getCacheKey($collection));
    }
}
