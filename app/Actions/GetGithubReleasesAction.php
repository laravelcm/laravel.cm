<?php

declare(strict_types=1);

namespace App\Actions;

use App\Data\ContributorData;
use App\Data\ReleaseAuthorData;
use App\Data\ReleaseData;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Date;

final class GetGithubReleasesAction extends AbstractGithubApiAction
{
    private const string CACHE_KEY = 'github-releases.v3';

    private const int MAX_RELEASES = 10;

    private const array EXCLUDED_CONTRIBUTORS = [
        'dependabot',
        'github-actions',
        'dependabot-preview',
    ];

    /**
     * @return Collection<int, ReleaseData>
     */
    public function __invoke(): Collection
    {
        return $this->remember(
            key: self::CACHE_KEY,
            ttl: now()->addDays(3),
            toCollection: fn (array $payload): Collection => $this->collect($payload),
        );
    }

    protected function endpoint(): string
    {
        return 'https://api.github.com/repos/laravelcm/laravel.cm/releases';
    }

    /**
     * @return array<string, int|string>
     */
    protected function queryParameters(): array
    {
        return ['per_page' => self::MAX_RELEASES];
    }

    protected function errorLogPrefix(): string
    {
        return 'Github releases fetch failed';
    }

    /**
     * @param  array<int, array<string, mixed>>  $payload
     * @return Collection<int, ReleaseData>
     */
    private function collect(array $payload): Collection
    {
        return collect($payload)
            ->reject(fn (array $release): bool => (bool) ($release['draft'] ?? false))
            ->take(self::MAX_RELEASES)
            ->map(function (array $release): ReleaseData {
                /** @var array{tag_name: string, name: ?string, body: ?string, html_url: string, published_at: string, author: array{login: string, avatar_url: string, html_url: string}, prerelease?: bool} $release */
                return $this->toReleaseData($release);
            })
            ->values();
    }

    /**
     * @param  array{tag_name: string, name: ?string, body: ?string, html_url: string, published_at: string, author: array{login: string, avatar_url: string, html_url: string}, prerelease?: bool}  $release
     */
    private function toReleaseData(array $release): ReleaseData
    {
        $author = ReleaseAuthorData::from($release['author']);
        $body = $release['body'] ?? '';

        return new ReleaseData(
            tag_name: $release['tag_name'],
            name: $release['name'] ?? $release['tag_name'],
            body: $body,
            html_url: $release['html_url'],
            published_at: Date::parse($release['published_at']),
            author: $author,
            contributors: $this->extractContributors($body, $author),
            prerelease: $release['prerelease'] ?? false,
        );
    }

    /**
     * @return Collection<int, ContributorData>
     */
    private function extractContributors(string $body, ReleaseAuthorData $author): Collection
    {
        $contributors = collect([
            new ContributorData(
                login: $author->login,
                avatar: $author->avatar_url,
            ),
        ]);

        preg_match_all('/@([\w-]+)\s+in\s+https:\/\/github\.com/', $body, $matches);

        $seen = [mb_strtolower($author->login)];

        foreach ($matches[1] as $login) {
            $lower = mb_strtolower($login);

            if (in_array($lower, $seen, true)) {
                continue;
            }

            if (in_array($lower, self::EXCLUDED_CONTRIBUTORS, true)) {
                continue;
            }

            $seen[] = $lower;
            $contributors->push(new ContributorData(
                login: $login,
                avatar: sprintf('https://github.com/%s.png', $login),
            ));
        }

        return $contributors;
    }
}
