<?php

declare(strict_types=1);

use App\Actions\GetGithubRepositoriesAction;
use App\Data\RepositoryData;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

describe(GetGithubRepositoriesAction::class, function (): void {
    beforeEach(function (): void {
        Cache::flush();
        Sleep::fake();
    });

    it('keeps only the showcased repositories that are not forks', function (): void {
        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => Http::response([
                ['name' => 'laravel-subscriptions', 'html_url' => 'https://github.com/laravelcm/laravel-subscriptions', 'fork' => false, 'stargazers_count' => 12],
                ['name' => 'filament-starter-kit', 'html_url' => 'https://github.com/laravelcm/filament-starter-kit', 'fork' => true],
                ['name' => 'laravel.cm', 'html_url' => 'https://github.com/laravelcm/laravel.cm', 'fork' => false],
            ]),
        ]);

        $repositories = resolve(GetGithubRepositoriesAction::class)();

        expect($repositories)->toHaveCount(1)
            ->and($repositories->first())->toBeInstanceOf(RepositoryData::class)
            ->and($repositories->first()->name)->toBe('laravel-subscriptions')
            ->and($repositories->first()->stargazers_count)->toBe(12);
    });

    it('caches results and does not hit github twice', function (): void {
        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => Http::response([
                ['name' => 'laravel-subscriptions', 'html_url' => 'https://github.com/laravelcm/laravel-subscriptions', 'fork' => false],
            ]),
        ]);

        resolve(GetGithubRepositoriesAction::class)();
        resolve(GetGithubRepositoriesAction::class)();

        Http::assertSentCount(1);
    });

    it('returns an empty collection when github answers with an error', function (): void {
        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => Http::response(['message' => 'Bad credentials'], 401),
        ]);

        expect(resolve(GetGithubRepositoriesAction::class)())->toBeEmpty();
    });

    it('returns an empty collection when github is unreachable', function (): void {
        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => Http::failedConnection(),
        ]);

        expect(resolve(GetGithubRepositoriesAction::class)())->toBeEmpty();
    });

    it('asks github again shortly after a failure instead of keeping the empty list for a week', function (): void {
        $githubIsDown = true;

        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => function () use (&$githubIsDown) {
                return $githubIsDown
                    ? Http::response(['message' => 'Server error'], 500)
                    : Http::response([
                        ['name' => 'laravel-subscriptions', 'html_url' => 'https://github.com/laravelcm/laravel-subscriptions', 'fork' => false],
                    ]);
            },
        ]);

        expect(resolve(GetGithubRepositoriesAction::class)())->toBeEmpty();

        $githubIsDown = false;
        $this->travel(11)->minutes();

        expect(resolve(GetGithubRepositoriesAction::class)())->toHaveCount(1);
    });

    it('does not ask github on every request while it is down', function (): void {
        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => Http::response(['message' => 'Server error'], 500),
        ]);

        resolve(GetGithubRepositoriesAction::class)();
        $requestsOfFirstCall = Http::recorded()->count();
        resolve(GetGithubRepositoriesAction::class)();

        expect(Http::recorded()->count())->toBe($requestsOfFirstCall);
    });

    it('still renders the home page when github is down', function (): void {
        config(['services.github.token' => 'github-token']);

        Http::fake([
            'api.github.com/orgs/laravelcm/repos*' => Http::response(['message' => 'Bad credentials'], 401),
        ]);

        $this->get(route('home'))->assertOk();
    });
});
