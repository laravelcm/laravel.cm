<?php

declare(strict_types=1);

namespace App\Console\Commands\Cleanup;

use App\Models\Article;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

use function Laravel\Prompts\info;

#[Description('Forget the article cache entries that were stored forever and are no longer read.')]
#[Signature('lcm:forget-legacy-article-cache')]
final class ForgetLegacyArticleCache extends Command
{
    public function handle(): void
    {
        $forgotten = 0;

        foreach (Article::query()->select(['id', 'created_at'])->lazyById() as $article) {
            $forgotten += (int) Cache::forget('article.'.$article->id);
            $forgotten += (int) Cache::forget('article.'.$article->id.'.'.$article->created_at->timestamp);
        }

        info(sprintf('Forgot %d article cache entries.', $forgotten));
    }
}
