<?php

declare(strict_types=1);

use App\Ai\Agents\NewsWriter;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\ToolCall as ToolCallData;
use Laravel\Ai\Responses\Data\ToolResult as ToolResultData;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;

it('returns the streamed text of a digest pass', function (): void {
    NewsWriter::fake(['{"articles":[]}']);

    $responseText = NewsWriter::readStream(
        NewsWriter::make()->stream('Effectue ta veille'),
        fn (string $url, bool $successful): null => null,
    );

    expect($responseText)->toBe('{"articles":[]}');
});

it('reports each fetched source with its url and outcome in call order', function (): void {
    $toolCall = fn (string $id, array $arguments): ToolCall => new ToolCall($id, new ToolCallData($id, 'FetchRssFeed', $arguments), 0);
    $toolResult = fn (string $id, bool $successful): ToolResult => new ToolResult($id, new ToolResultData($id, 'FetchRssFeed', [], 'feed'), $successful, null, 0);

    $stream = new StreamableAgentResponse('invocation', function () use ($toolCall, $toolResult) {
        yield $toolCall('1', ['url' => 'https://laravel-news.com/feed']);
        yield $toolCall('2', ['url' => 'https://php.watch/feed']);
        yield $toolCall('3', []);
        yield $toolResult('1', true);
        yield $toolResult('2', false);
        yield $toolResult('3', true);
        yield new TextDelta('4', 'message', '{"articles":[]}', 0);
    }, new Meta);

    $fetched = [];

    $responseText = NewsWriter::readStream($stream, function (string $url, bool $successful) use (&$fetched): void {
        $fetched[] = [$url, $successful];
    });

    expect($fetched)->toBe([
        ['https://laravel-news.com/feed', true],
        ['https://php.watch/feed', false],
        ['unknown', true],
    ])->and($responseText)->toBe('{"articles":[]}');
});
