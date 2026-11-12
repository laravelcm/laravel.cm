<?php

declare(strict_types=1);

namespace App\Livewire\Traits;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

trait RateLimitsByIp
{
    /**
     * @throws ValidationException
     */
    protected function ensureIpIsNotRateLimited(string $bucket, int $maxAttempts, int $decaySeconds, string $field): void
    {
        $key = $bucket.':'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                $field => trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        RateLimiter::hit($key, $decaySeconds);
    }
}
