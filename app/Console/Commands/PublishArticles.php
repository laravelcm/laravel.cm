<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Article;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;

#[Description('Published all articles already submitted and approved')]
#[Signature('lcm:publish-articles')]
final class PublishArticles extends Command
{
    public function handle(): void
    {
        info('Published all submitted articles...');

        $articles = Article::submitted()->approved()->whereNull('published_at')->get();

        foreach ($articles as $article) {
            $article->update([
                'published_at' => $article->submitted_at,
            ]);
        }

        $count = $articles->count();

        note(sprintf('Published %s articles.', $count));

        info('All done!');
    }
}
