<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SocialAccount;
use App\Models\User;
use App\Traits\HasSocialite;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialUser;

final class OAuthController extends Controller
{
    use HasSocialite;

    public function redirectToProvider(string $provider): RedirectResponse|\Symfony\Component\HttpFoundation\RedirectResponse
    {
        if (! in_array($provider, $this->getAcceptedProviders(), true)) {
            return to_route('login')
                ->withErrors(__("La connexion via :provider n'est pas disponible", ['provider' => e($provider)]));
        }

        return $this->getAuthorizationFirst($provider);
    }

    public function handleProviderCallback(string $provider): RedirectResponse
    {
        try {
            $socialiteUser = $this->getSocialiteUser($provider);
        } catch (InvalidStateException $invalidStateException) {
            session()->flash('error', __('La demande a expirée. Veuillez réessayer.'));

            return to_route('login');
        }

        if (! $socialiteUser instanceof SocialUser) {
            return to_route('login')
                ->withErrors(__("La connexion via :provider n'est pas disponible", ['provider' => e($provider)]));
        }

        try {
            $user = User::findOrCreateSocialUserProvider($socialiteUser, $provider);
        } catch (ModelNotFoundException $modelNotFoundException) {
            return $this->userNotFound($socialiteUser->getRaw(), $modelNotFoundException->getMessage());
        }

        $this->updateOrRegisterProvider($user, $socialiteUser, $provider);

        return $this->userFound($user);
    }

    private function userFound(User $user): RedirectResponse
    {
        Auth::login($user, remember: true);

        request()->session()->regenerate();

        return redirect('/dashboard');
    }

    /**
     * @param  array<array-key, mixed>  $socialData
     */
    private function userNotFound(array $socialData, string $errorMessage): RedirectResponse
    {
        session(['socialData' => $socialData]);

        return to_route('register')->withErrors($errorMessage);
    }

    private function updateOrRegisterProvider(User $user, SocialUser $socialiteUser, string $provider): void
    {
        if (! $user->hasProvider($provider)) {
            $user->providers()->save(new SocialAccount([
                'provider' => $provider,
                'provider_id' => $socialiteUser->id,
                'token' => $socialiteUser->token,
                'avatar' => $socialiteUser->avatar,
            ]));

            return;
        }

        $user->providers()
            ->firstWhere('provider', $provider)
            ?->update([
                'token' => $socialiteUser->token,
                'avatar' => $socialiteUser->avatar,
            ]);
    }
}
