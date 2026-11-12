<?php

declare(strict_types=1);

use App\Livewire\Components\MonthlyStats;
use App\Models\Article;
use App\Models\Discussion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

describe(MonthlyStats::class, function (): void {
    beforeEach(function (): void {
        $this->travelTo('2026-05-15 10:00:00');

        $this->user = User::factory()->create();

        collect(['2026-05-02', '2026-05-09', '2026-04-10', '2025-09-20', '2024-01-01', null])
            ->each(fn (?string $publishedAt) => Article::factory()->create([
                'user_id' => $this->user->id,
                'published_at' => $publishedAt,
            ]));

        Article::factory()->create(['published_at' => '2026-05-03']);

        $this->parameters = [
            'user' => $this->user,
            'modelClass' => Article::class,
            'dateColumn' => 'published_at',
            'whereNotNullColumn' => 'published_at',
            'title' => 'Articles',
            'icon' => 'phosphor-pencil-line-duotone',
        ];
    });

    it('counts the published articles of the user per month', function (): void {
        $component = Livewire::test(MonthlyStats::class, $this->parameters)->instance();

        expect($component->count)->toBe(5)
            ->and($component->percentChange)->toBe(100.0)
            ->and($component->sparklineData)->toBe([1, 0, 0, 0, 0, 0, 0, 1, 2]);
    });

    it('reads the statistics with a single query', function (): void {
        DB::enableQueryLog();

        Livewire::test(MonthlyStats::class, $this->parameters)->assertOk();

        $articleQueries = collect(DB::getQueryLog())
            ->filter(fn (array $query): bool => str_contains($query['query'], 'from "articles"'));

        expect($articleQueries)->toHaveCount(1);
    });

    it('counts discussions by creation month when no date column is given', function (): void {
        collect(['2026-05-04', '2026-04-20', '2026-04-21'])
            ->each(fn (string $createdAt) => Discussion::factory()->create([
                'user_id' => $this->user->id,
                'created_at' => $createdAt,
            ]));

        $component = Livewire::test(MonthlyStats::class, [
            'user' => $this->user,
            'modelClass' => Discussion::class,
            'title' => 'Discussions',
            'icon' => 'phosphor-chats-duotone',
        ])->instance();

        expect($component->count)->toBe(3)
            ->and($component->percentChange)->toBe(-50.0)
            ->and($component->sparklineData)->toBe([0, 0, 0, 0, 0, 0, 0, 2, 1]);
    });

    it('does not let the browser change the queried model or columns', function (string $property, string $value): void {
        Livewire::test(MonthlyStats::class, $this->parameters)->set($property, $value);
    })->with([
        ['modelClass', Discussion::class],
        ['dateColumn', 'created_at'],
        ['whereNotNullColumn', 'approved_at'],
    ])->throws(CannotUpdateLockedPropertyException::class);
});
