<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\GetGithubReleasesAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\SitemapIndex;
use Spatie\Sitemap\Tags\Url;

#[Description('Generate the sitemap')]
#[Signature('sitemap:generate')]
final class GenerateSitemap extends Command
{
    public function handle(GetGithubReleasesAction $getReleases): void
    {
        $latestRelease = $getReleases()->first();
        $changelogLastMod = $latestRelease !== null
            ? $latestRelease->published_at
            : now()->subMinutes(10);

        Sitemap::create()
            ->add(
                Url::create(route('home'))
                    ->setLastModificationDate(now()->subMinutes(10))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                    ->setPriority(0.5)
            )
            ->add(
                Url::create(route('sponsors'))
                    ->setLastModificationDate(now()->subMinutes(10))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                    ->setPriority(0.5)
            )
            ->add(
                Url::create(route('about'))
                    ->setLastModificationDate(now()->subMinutes(10))
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_DAILY)
                    ->setPriority(0.5)
            )
            ->add(
                Url::create(route('changelog'))
                    ->setLastModificationDate($changelogLastMod)
                    ->setChangeFrequency(Url::CHANGE_FREQUENCY_MONTHLY)
                    ->setPriority(0.3)
            )
            ->writeToFile(public_path('sitemaps/base_sitemap.xml'));

        $sitemap = SitemapIndex::create()
            ->add('/sitemaps/base_sitemap.xml')
            ->add('/sitemaps/discussion_sitemap.xml')
            ->add('/sitemaps/blog_sitemap.xml');

        $sitemap->writeToFile(public_path('sitemaps/sitemap.xml'));
    }
}
