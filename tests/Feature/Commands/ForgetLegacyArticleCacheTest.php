<?php

declare(strict_types=1);

use App\Console\Commands\Cleanup\ForgetLegacyArticleCache;
use App\Models\Article;
use Illuminate\Support\Facades\Cache;

it('forgets both legacy entries of every article and leaves the rest of the cache alone', function (): void {
    $article = Article::factory()->create();
    $legacyKeys = [
        'article.'.$article->id,
        'article.'.$article->id.'.'.$article->created_at->timestamp,
    ];

    foreach ($legacyKeys as $legacyKey) {
        Cache::forever($legacyKey, 'stale');
    }

    Cache::forever('unrelated', 'kept');

    $this->artisan(ForgetLegacyArticleCache::class)->assertSuccessful();

    expect(Cache::has($legacyKeys[0]))->toBeFalse()
        ->and(Cache::has($legacyKeys[1]))->toBeFalse()
        ->and(Cache::get('unrelated'))->toBe('kept');
});
