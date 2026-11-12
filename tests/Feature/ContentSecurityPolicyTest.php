<?php

declare(strict_types=1);

use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

function scriptSourceDirective(TestResponse $response): string
{
    return collect(explode('; ', (string) $response->headers->get('Content-Security-Policy')))
        ->first(fn (string $directive): bool => str_starts_with($directive, 'script-src '), '');
}

describe('content security policy', function (): void {
    it('allows inline scripts through a per-request nonce only', function (string $route): void {
        $this->login();

        $response = $this->get(route($route))->assertOk();

        $directive = scriptSourceDirective($response);
        $nonce = Str::betweenFirst($directive, "'nonce-", "'");

        preg_match_all('/<script(?![^>]*\bsrc=)(?![^>]*application\/ld\+json)[^>]*>/', (string) $response->getContent(), $inlineScripts);

        expect($directive)->not->toContain("'unsafe-inline'")
            ->and($nonce)->not->toBeEmpty()
            ->and($inlineScripts[0])->not->toBeEmpty()
            ->each->toContain('nonce="'.$nonce.'"');
    })->with(['home', 'forum.index', 'articles.index', 'discussions.index']);

    it('renders no inline event handler', function (string $route): void {
        $this->login();

        $html = (string) $this->get(route($route))->assertOk()->getContent();

        expect($html)->not->toMatch('/\son[a-z]+="/');
    })->with(['home', 'forum.index', 'articles.index', 'discussions.index']);

    it('issues a different nonce on every request', function (): void {
        $first = scriptSourceDirective($this->get(route('home')));
        $second = scriptSourceDirective($this->get(route('home')));

        expect($first)->not->toBe($second);
    });
});
