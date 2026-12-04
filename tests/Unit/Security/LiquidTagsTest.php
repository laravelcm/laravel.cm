<?php

declare(strict_types=1);

use App\Markdown\MarkdownRenderer;

uses(Tests\TestCase::class);

describe('liquid tags', function (): void {
    it('embeds a youtube video from its id', function (): void {
        $html = resolve(MarkdownRenderer::class)->renderWithoutCache('{% youtube G-LifC6c8Y4 %}');

        expect($html)->toContain('src="https://www.youtube.com/embed/G-LifC6c8Y4"');
    });

    it('embeds a giphy url', function (): void {
        $html = resolve(MarkdownRenderer::class)->renderWithoutCache('{% giphy https://giphy.com/embed/xIJLgO6rizUJi %}');

        expect($html)->toContain('<iframe src="https://giphy.com/embed/xIJLgO6rizUJi"');
    });

    it('embeds a codepen url with its default tab', function (): void {
        $html = resolve(MarkdownRenderer::class)->renderWithoutCache('{% codepen https://codepen.io/team/pen/abcdef default-tab=js %}');

        expect($html)->toContain('src="https://codepen.io/team/embed/abcdef?height=600&theme-id=24057&default-tab=js"');
    });

    it('does not render an iframe for a malicious tag argument', function (string $markdown): void {
        $html = resolve(MarkdownRenderer::class)->renderWithoutCache($markdown);

        expect($html)->not->toContain('<iframe')
            ->not->toContain('<img');
    })->with([
        'giphy javascript url' => '{% giphy javascript:alert(document.domain) %}',
        'giphy foreign host' => '{% giphy https://evil.example/embed %}',
        'giphy userinfo host' => '{% giphy https://giphy.com@evil.example/embed %}',
        'youtube attribute injection' => '{% youtube x"onload="alert(document.domain) %}',
        'codepen javascript url' => '{% codepen javascript:alert(1)// %}',
        'codepen attribute in default tab' => '{% codepen https://codepen.io/team/pen/abcdef x"onload="alert(1) %}',
        'codesandbox javascript scheme' => '{% codesandbox javascript://codesandbox.io/%0Aalert(1) %}',
        'buymeacoffee attribute injection' => '{% buymeacoffee x"onmouseover="alert(1) %}',
    ]);

    it('escapes quotes in an allowed embed url', function (): void {
        $html = resolve(MarkdownRenderer::class)->renderWithoutCache('{% giphy https://giphy.com/embed/x"onload="alert(1) %}');

        expect($html)->not->toContain('"onload="');
    });
});
