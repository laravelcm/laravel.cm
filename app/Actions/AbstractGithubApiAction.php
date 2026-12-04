<?php

declare(strict_types=1);

namespace App\Actions;

use Closure;
use DateTimeInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

abstract class AbstractGithubApiAction
{
    abstract protected function endpoint(): string;

    /**
     * @return array<string, int|string>
     */
    abstract protected function queryParameters(): array;

    abstract protected function errorLogPrefix(): string;

    /**
     * A failed fetch is kept ten minutes only, so an outage neither empties the page for the whole
     * duration nor sends every visitor to GitHub.
     *
     * @template TValue
     *
     * @param  Closure(array<int, array<string, mixed>>): Collection<int, TValue>  $toCollection
     * @return Collection<int, TValue>
     */
    protected function remember(string $key, DateTimeInterface $ttl, Closure $toCollection): Collection
    {
        /** @var Collection<int, TValue>|null $cached */
        $cached = Cache::get($key);

        if ($cached !== null) {
            return $cached;
        }

        $payload = $this->fetch();
        $collection = $toCollection($payload ?? []);

        Cache::put($key, $collection, $payload === null ? now()->addMinutes(10) : $ttl);

        return $collection;
    }

    /**
     * @return array<int, array<string, mixed>>|null
     */
    protected function fetch(): ?array
    {
        $request = Http::acceptJson()
            ->timeout(5)
            ->retry(2, 200, throw: false);

        $token = config('services.github.token');

        if (is_string($token) && filled($token)) {
            $request->withToken($token);
        }

        try {
            /** @var Response $response */
            $response = $request->get($this->endpoint(), $this->queryParameters());
        } catch (ConnectionException) {
            Log::warning($this->errorLogPrefix().': connection error');

            return null;
        } catch (Throwable $exception) {
            Log::warning($this->errorLogPrefix(), ['class' => $exception::class]);

            return null;
        }

        if ($response->failed()) {
            Log::warning($this->errorLogPrefix().': non-2xx response', ['status' => $response->status()]);

            return null;
        }

        /** @var array<int, array<string, mixed>> $payload */
        $payload = $response->json();

        return $payload;
    }
}
