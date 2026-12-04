<?php

declare(strict_types=1);

namespace App\Console\Commands\Sitemap;

use App\Models\Thread;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Spatie\Sitemap\Sitemap;

#[Description('Generate the forum threads sitemaps.')]
#[Signature('sitemap:forum-generate')]
final class GenerateThreadsSitemapCommand extends Command
{
    public function handle(): void
    {
        $sitemap = Sitemap::create();

        $sitemap->add(Thread::query()->lazy());

        $sitemap->writeToFile(public_path('sitemaps/forum_sitemap.xml'));
    }
}
