<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\RepositoryData;
use Illuminate\Support\Collection;

final class GetGithubRepositoriesAction extends AbstractGithubApiAction
{
    private const string CACHE_KEY = 'github-repositories.v2';

    private const array SHOWCASED_REPOSITORIES = [
        'laravel-subscriptions',
        'livewire-slide-overs',
        'abstract-ip-geolocation',
        'angular-admin-panel',
        'filament-starter-kit',
    ];

    /**
     * @return Collection<int, RepositoryData>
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
        return 'https://api.github.com/orgs/laravelcm/repos';
    }

    /**
     * @return array<string, int|string>
     */
    protected function queryParameters(): array
    {
        return ['per_page' => 100];
    }

    protected function errorLogPrefix(): string
    {
        return 'Github repositories fetch failed';
    }

    /**
     * @param  array<int, array<string, mixed>>  $payload
     * @return Collection<int, RepositoryData>
     */
    private function collect(array $payload): Collection
    {
        return collect($payload)
            ->reject(fn (array $repository): bool => ($repository['fork'] ?? false) === true
                || ! in_array($repository['name'] ?? null, self::SHOWCASED_REPOSITORIES, true))
            ->map(fn (array $repository): RepositoryData => RepositoryData::from($repository))
            ->values();
    }
}
