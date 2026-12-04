<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\HasCachedMediaInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;

final readonly class MediaCacheService
{
    public function getCachedMediaUrl(HasCachedMediaInterface&HasMedia $model, string $collection): ?string
    {
        return Cache::remember(
            $model->getCacheKey($collection),
            $model->getCacheTtl(),
            fn (): ?string => $model->getFirstMedia($collection)?->getUrl()
        );
    }

    public function flushCache(HasCachedMediaInterface&HasMedia $model, ?string $collection = null): void
    {
        $collections = filled($collection) ? Arr::wrap($collection) : $model->getMediaCollections();

        foreach ($collections as $collectionName) {
            $this->flushCollectionCache($model, $collectionName);
        }
    }

    private function flushCollectionCache(HasCachedMediaInterface $model, string $collection): void
    {
        Cache::forget($model->getCacheKey($collection));
    }
}
