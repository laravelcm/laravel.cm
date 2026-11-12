<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Tag;
use App\Models\Thread;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    $this->publicPath = storage_path('framework/testing/sitemap-'.uniqid());

    File::ensureDirectoryExists($this->publicPath.'/sitemaps');
    app()->usePublicPath($this->publicPath);
});

afterEach(function (): void {
    File::deleteDirectory($this->publicPath);
});

it('lists published articles only in the blog sitemap', function (): void {
    $published = Article::factory()->approved()->create(['published_at' => now()->subDay()]);
    $scheduled = Article::factory()->approved()->create();

    $this->artisan('sitemap:blog-generate')->assertSuccessful();

    expect(File::get($this->publicPath.'/sitemaps/blog_sitemap.xml'))
        ->toContain(route('articles.show', $published))
        ->not->toContain(route('articles.show', $scheduled));
});

it('lists forum threads with their last activity date', function (): void {
    $thread = Thread::factory()->create(['last_posted_at' => '2026-03-04 10:00:00']);

    $this->artisan('sitemap:forum-generate')->assertSuccessful();

    expect(File::get($this->publicPath.'/sitemaps/forum_sitemap.xml'))
        ->toContain(route('forum.show', $thread))
        ->toContain('<lastmod>2026-03-04');
});

it('lists the listing pages and the tags that have published articles', function (): void {
    Http::fake(['api.github.com/*' => Http::response([])]);

    $usedTag = Tag::factory()->article()->create();
    $unusedTag = Tag::factory()->article()->create();

    Article::factory()->approved()->create(['published_at' => now()->subDay()])->tags()->attach($usedTag);

    $this->artisan('sitemap:generate')->assertSuccessful();

    expect(File::get($this->publicPath.'/sitemaps/base_sitemap.xml'))
        ->toContain('<loc>'.route('articles.index').'</loc>')
        ->toContain('<loc>'.route('discussions.index').'</loc>')
        ->toContain('<loc>'.route('forum.index').'</loc>')
        ->toContain(route('articles.tag', $usedTag))
        ->not->toContain(route('articles.tag', $unusedTag))
        ->not->toContain('<lastmod>')
        ->and(File::get($this->publicPath.'/sitemaps/sitemap.xml'))
        ->toContain('/sitemaps/forum_sitemap.xml');
});
