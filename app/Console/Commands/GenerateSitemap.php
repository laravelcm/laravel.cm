<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\GetGithubReleasesAction;
use App\Models\Builders\ArticleQueryBuilder;
use App\Models\Tag;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url;

#[Description('Generate the sitemap')]
#[Signature('sitemap:generate')]
final class GenerateSitemap extends Command
{
    public function handle(GetGithubReleasesAction $getReleases): void
    {
        $sitemap = Sitemap::create();

        foreach (['home', 'articles.index', 'forum.index', 'discussions.index', 'sponsors', 'about'] as $routeName) {
            $sitemap->add(
                Url::create(route($routeName))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                    ->setPriority(0.5)
            );
        }

        $changelog = Url::create(route('changelog'))
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
            ->setPriority(0.3);

        $latestRelease = $getReleases()->first();

        if ($latestRelease !== null) {
            $changelog->setLastModificationDate($latestRelease->published_at);
        }

        $sitemap->add($changelog);

        Tag::query()
            ->whereHas('articles', fn (ArticleQueryBuilder $query): ArticleQueryBuilder => $query->published())
            ->each(function (Tag $tag) use ($sitemap): void {
                $sitemap->add(
                    Url::create(route('articles.tag', $tag))
                        ->setChangeFrequency(Url::CHANGE_FREQUENCY_WEEKLY)
                        ->setPriority(0.3)
                );
            });

        $sitemap->writeToFile(public_path('sitemaps/base_sitemap.xml'));

        $index = SitemapIndex::create()->add('/sitemaps/base_sitemap.xml');

        foreach (['discussion', 'forum', 'blog'] as $section) {
            $path = sprintf('sitemaps/%s_sitemap.xml', $section);

            if (File::exists(public_path($path))) {
                $index->add('/'.$path);
            }
        }

        $index->writeToFile(public_path('sitemaps/sitemap.xml'));
    }
}
