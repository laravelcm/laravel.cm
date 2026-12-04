<?php

declare(strict_types=1);

use App\Ai\Agents\NewsWriter;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\ToolResult as ToolResultData;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolResult;

it('returns the streamed text of a digest pass', function (): void {
    NewsWriter::fake(['{"articles":[]}']);

    $responseText = NewsWriter::readStream(
        NewsWriter::make()->stream('Effectue ta veille'),
        fn (string $url, bool $successful): null => null,
    );

    expect($responseText)->toBe('{"articles":[]}');
});

it('reports each fetched source with the url of its own call, whatever the order of the results', function (): void {
    $toolResult = fn (string $id, array $arguments, bool $successful): ToolResult => new ToolResult($id, new ToolResultData($id, 'FetchRssFeed', $arguments, 'feed'), $successful, null, 0);

    $stream = new StreamableAgentResponse('invocation', function () use ($toolResult) {
        yield $toolResult('2', ['url' => 'https://php.watch/feed'], false);
        yield $toolResult('1', ['url' => 'https://laravel-news.com/feed'], true);
        yield $toolResult('3', [], true);
        yield $toolResult('4', ['url' => ['https://laravel.com/feed']], true);
        yield new TextDelta('5', 'message', '{"articles":[]}', 0);
    }, new Meta);

    $fetched = [];

    $responseText = NewsWriter::readStream($stream, function (string $url, bool $successful) use (&$fetched): void {
        $fetched[] = [$url, $successful];
    });

    expect($fetched)->toBe([
        ['https://php.watch/feed', false],
        ['https://laravel-news.com/feed', true],
        ['unknown', true],
        ['unknown', true],
    ])->and($responseText)->toBe('{"articles":[]}');
});
