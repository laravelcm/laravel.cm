<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\ContributorData;
use Illuminate\Support\Collection;

final class GetGithubContributorsAction extends AbstractGithubApiAction
{
    private const string CACHE_KEY = 'github-contributors.v3';

    private const int MAX_CONTRIBUTORS = 100;

    private const array EXCLUDED_CONTRIBUTORS = [
        'dependabot',
        'dependabot[bot]',
        'github-actions',
        'github-actions[bot]',
        'dependabot-preview',
    ];

    /**
     * @return Collection<int, ContributorData>
     */
    public function __invoke(): Collection
    {
        return $this->remember(
            key: self::CACHE_KEY,
            ttl: now()->addDays(7),
            toCollection: fn (array $payload): Collection => $this->collect($payload),
        );
    }

    protected function endpoint(): string
    {
        return 'https://api.github.com/repos/laravelcm/laravel.cm/contributors';
    }

    /**
     * @return array<string, int|string>
     */
    protected function queryParameters(): array
    {
        return ['per_page' => self::MAX_CONTRIBUTORS];
    }

    protected function errorLogPrefix(): string
    {
        return 'Github contributors fetch failed';
    }

    /**
     * @param  array<int, array<string, mixed>>  $payload
     * @return Collection<int, ContributorData>
     */
    private function collect(array $payload): Collection
    {
        return collect($payload)
            ->filter(
                fn (array $contributor): bool => is_string($contributor['login'] ?? null)
                && $contributor['login'] !== ''
                && ! in_array(mb_strtolower($contributor['login']), self::EXCLUDED_CONTRIBUTORS, true),
            )
            ->map(function (array $contributor): ContributorData {
                /** @var array{login: string, avatar_url: string} $contributor */
                return new ContributorData(
                    login: $contributor['login'],
                    avatar: $contributor['avatar_url'],
                );
            })
            ->values();
    }
}
