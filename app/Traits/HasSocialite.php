<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Http\RedirectResponse;
use Laravel\Socialite\Contracts\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\AbstractProvider;
use Laravel\Socialite\Two\FacebookProvider;

trait HasSocialite
{
    /**
     * @return string[]
     */
    public function getAcceptedProviders(): array
    {
        return ['github'];
    }

    protected function getSocialiteUser(string $provider): User
    {
        return Socialite::driver($provider)->user();
    }

    protected function getAuthorizationFirst(string $provider): RedirectResponse|\Symfony\Component\HttpFoundation\RedirectResponse
    {
        $socialite = Socialite::driver($provider);
        $scopes = config()->array(sprintf('services.%s.scopes', $provider), []);
        $with = config()->array(sprintf('services.%s.with', $provider), []);
        $fields = config()->array(sprintf('services.%s.fields', $provider), []);

        if ($socialite instanceof AbstractProvider) {
            $socialite->scopes($scopes)->with($with);
        }

        if ($socialite instanceof FacebookProvider && filled($fields)) {
            $socialite->fields($fields);
        }

        return $socialite->redirect();
    }
}
