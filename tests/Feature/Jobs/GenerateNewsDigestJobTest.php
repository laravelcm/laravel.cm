<?php

declare(strict_types=1);

use App\Ai\Agents\NewsWriter;
use App\Enums\NewsDigestCacheKey;
use App\Jobs\GenerateNewsDigestJob;
use App\Models\Article;
use App\Models\User;
use App\Notifications\NewsDigestCompletedNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Sleep;

beforeEach(function (): void {
    Sleep::fake();
    Notification::fake();
    config(['services.telegram-bot-api.token' => 'telegram-token', 'services.telegram-bot-api.channel' => '@editors']);

    $this->logged = [];

    Redis::shouldReceive('del', 'expire');
    Redis::shouldReceive('rpush')->andReturnUsing(function (string $key, string $entry): void {
        $this->logged[] = json_decode($entry, true)['type'];
    });

    User::factory()->create(['email' => config('lcm.ai_author_email')]);
});

function digestJob(array $sources, int $batchSize): GenerateNewsDigestJob
{
    return new GenerateNewsDigestJob(provider: 'openai', model: 'gpt-4.1-mini', batchSize: $batchSize, sources: $sources);
}

it('submits the articles of every pass for review and notifies the editors', function (): void {
    NewsWriter::fake([
        '{"articles":[{"title":"Laravel 13.2 et Pest 5","body":"Premier digest"}]}',
        '{"articles":[{"title":"Filament 5.1 et Livewire 4","body":"Second digest"}]}',
    ]);

    digestJob(['https://laravel-news.com/feed', 'https://laravel.com/feed'], batchSize: 1)->handle();

    expect(Article::query()->whereNotNull('submitted_at')->pluck('title')->all())
        ->toEqualCanonicalizing(['Laravel 13.2 et Pest 5', 'Filament 5.1 et Livewire 4'])
        ->and(Cache::get(NewsDigestCacheKey::Status->value))->toBe('completed')
        ->and(Cache::get(NewsDigestCacheKey::Result->value))->toMatchArray(['count' => 2, 'provider' => 'openai']);

    Sleep::assertSleptTimes(1);
    Notification::assertSentOnDemand(NewsDigestCompletedNotification::class);
});

it('keeps the articles of the other passes when one pass fails', function (): void {
    NewsWriter::fake(function (string $prompt): string {
        throw_if(str_contains($prompt, 'laravel-news.com'), RuntimeException::class, 'Provider overloaded');

        return '{"articles":[{"title":"Filament 5.1 et Livewire 4","body":"Second digest"}]}';
    });

    digestJob(['https://laravel-news.com/feed', 'https://laravel.com/feed'], batchSize: 1)->handle();

    expect(Article::query()->pluck('title')->all())->toBe(['Filament 5.1 et Livewire 4'])
        ->and($this->logged)->toContain('error', 'complete');
});

it('completes without article or notification when the sources bring nothing new', function (): void {
    NewsWriter::fake(['{"articles":[]}']);

    digestJob(['https://laravel-news.com/feed'], batchSize: 4)->handle();

    expect(Article::query()->count())->toBe(0)
        ->and(Cache::get(NewsDigestCacheKey::Result->value))->toMatchArray(['count' => 0]);

    Notification::assertNothingSent();
});

it('saves the valid articles when the model returns one without a title or a body', function (): void {
    NewsWriter::fake(['{"articles":[{"title":"Sans corps"},{"body":"Sans titre"},{"title":"Laravel 13.2 et Pest 5","body":"Premier digest"}]}']);

    digestJob(['https://laravel-news.com/feed'], batchSize: 4)->handle();

    expect(Article::query()->pluck('title')->all())->toBe(['Laravel 13.2 et Pest 5'])
        ->and(Cache::get(NewsDigestCacheKey::Result->value))->toMatchArray(['count' => 1]);
});

it('stops starting passes near the job timeout and saves the articles already written', function (): void {
    $this->freezeTime();

    NewsWriter::fake(function (string $prompt): string {
        Date::setTestNow(now()->addMinutes(25));

        return sprintf('{"articles":[{"title":"Digest %s","body":"Corps"}]}', md5($prompt));
    });

    digestJob(['https://laravel-news.com/feed', 'https://laravel.com/feed', 'https://filamentphp.com/feed'], batchSize: 1)->handle();

    expect(Article::query()->count())->toBe(2)
        ->and(Cache::get(NewsDigestCacheKey::Status->value))->toBe('completed')
        ->and(array_count_values($this->logged)['pass_start'])->toBe(2);
});

it('marks the digest as failed when the job fails', function (): void {
    digestJob(['https://laravel-news.com/feed'], batchSize: 4)->failed(new RuntimeException('Worker timed out'));

    expect(Cache::get(NewsDigestCacheKey::Status->value))->toBe('failed')
        ->and($this->logged)->toContain('fatal');
});

it('runs on the long queue', function (): void {
    Queue::fake();

    dispatch(digestJob(['https://laravel-news.com/feed'], batchSize: 4));

    Queue::assertPushedOn('long', GenerateNewsDigestJob::class);
});
