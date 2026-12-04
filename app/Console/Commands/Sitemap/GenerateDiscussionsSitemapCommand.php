<?php

declare(strict_types=1);

namespace App\Console\Commands\Sitemap;

use App\Models\Discussion;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;

#[Description('Generate the discussions sitemaps.')]
#[Signature('sitemap:discussion-generate')]
final class GenerateDiscussionsSitemapCommand extends Command
{
    public function handle(): void
    {
        $sitemap = Sitemap::create();

        $sitemap->add(Discussion::query()->whereHas('replies')->lazy());

        $sitemap->writeToFile(public_path('sitemaps/discussion_sitemap.xml'));
    }
}
