<?php

declare(strict_types=1);

it('gives public pages a canonical url without query string', function (): void {
    $this->get(route('forum.index', ['page' => 1, 'search' => 'livewire']))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('forum.index').'">', escape: false)
        ->assertSee('<meta property="og:url" content="'.route('forum.index').'">', escape: false);
});

it('declares the open graph locale with its territory', function (): void {
    $this->withHeader('Accept-Language', 'fr')
        ->get(route('forum.index'))
        ->assertSee('<meta property="og:locale" content="fr_FR">', escape: false);
});

it('gives the 404 page its own title', function (): void {
    $this->get('/page-introuvable')
        ->assertNotFound()
        ->assertSee('<title>404 Not Found | '.__('global.site_name').'</title>', escape: false);
});

it('keeps the seo defaults when the scoped manager is rebuilt', function (): void {
    seo();

    app()->forgetScopedInstances();

    expect(seo('description'))->toBe(__('global.site_description'))
        ->and(seo('title'))->toBe(__('pages/home.title'));
});

it('asks search engines not to index member profiles', function (): void {
    $user = App\Models\User::factory()->create();

    $this->get(route('profile', $user))
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, nofollow">', escape: false);
});

it('keeps the page number in the canonical url of a paginated listing', function (): void {
    App\Models\Thread::factory()->count(21)->create();

    $this->get(route('forum.index', ['page' => 2, 'search' => 'livewire']))
        ->assertOk()
        ->assertSee('<link rel="canonical" href="'.route('forum.index', ['page' => 2]).'">', escape: false);
});

it('links listing pages to each other with real urls', function (string $route, string $model, int $count): void {
    $model::factory()->count($count)->create();

    $this->get(route($route))
        ->assertOk()
        ->assertSee('href="'.route($route, ['page' => 2]).'"', escape: false);

    $this->get(route($route, ['page' => 2]))
        ->assertOk()
        ->assertSee('href="'.route($route, ['page' => 1]).'"', escape: false);
})->with([
    'forum' => ['forum.index', App\Models\Thread::class, 21],
    'discussions' => ['discussions.index', App\Models\Discussion::class, 13],
]);
