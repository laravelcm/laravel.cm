<?php

declare(strict_types=1);

use App\Models\Article;
use App\Models\Thread;
use Illuminate\Support\Facades\Http;

beforeEach(function (): void {
    Http::fake(['api.github.com/*' => Http::response([])]);
});

it('describes each listing page with its own meta description', function (string $route, string $translationKey): void {
    $this->get(route($route))
        ->assertOk()
        ->assertSee('<meta name="description" content="'.e(__($translationKey)).'">', escape: false);
})->with([
    'forum' => ['forum.index', 'pages/forum.meta_description'],
    'articles' => ['articles.index', 'pages/article.meta_description'],
    'discussions' => ['discussions.index', 'pages/discussion.meta_description'],
]);

it('titles the forum listing without a double space', function (): void {
    $this->get(route('forum.index'))
        ->assertSee('<title>Forum | '.__('global.site_name').'</title>', escape: false);
});

it('describes a thread with an excerpt of its body', function (): void {
    $thread = Thread::factory()->create(['body' => 'How do I dispatch a job after the response is sent?']);

    $this->get(route('forum.show', $thread))
        ->assertOk()
        ->assertSee('<meta name="description" content="How do I dispatch a job after the response is sent?">', escape: false);
});

it('marks a published article as an open graph article with its publication date', function (): void {
    $article = Article::factory()->approved()->create(['published_at' => now()->subDay()]);

    $this->get(route('articles.show', $article))
        ->assertOk()
        ->assertSee('<meta property="og:type" content="article">', escape: false)
        ->assertSee('<meta property="article:published_time" content="'.$article->published_at->toIso8601String().'">', escape: false);
});

it('advertises the RSS feed in the head', function (): void {
    $this->get(route('home'))
        ->assertSee('<link rel="alternate" type="application/rss+xml" href="'.route('feeds.main').'"', escape: false);
});

it('marks a thread as a QAPage only once it has an answer', function (): void {
    $thread = Thread::factory()->create();

    $this->get(route('forum.show', $thread))
        ->assertOk()
        ->assertDontSee('"@type": "QAPage"', escape: false);

    App\Models\Reply::factory()->create(['replyable_id' => $thread->id]);

    $this->get(route('forum.show', $thread))
        ->assertSee('"@type": "QAPage"', escape: false);
});

it('bounds the article body and uses a raster logo in the article schema', function (): void {
    $article = Article::factory()->approved()->create([
        'published_at' => now()->subDay(),
        'body' => str_repeat('Laravel ', 2000),
    ]);

    $html = $this->get(route('articles.show', $article))->assertOk()->getContent();

    preg_match('/"articleBody": "(.*?)",?\n/', $html, $matches);

    expect(mb_strlen($matches[1]))->toBeLessThanOrEqual(5010)
        ->and($html)->toContain('android-chrome-384x384.png')
        ->not->toContain('logo.svg');
});
