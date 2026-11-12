<?php

declare(strict_types=1);

use App\Models\User;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Laravel\Socialite\Two\User as SocialUser;

function githubUser(string $email = 'dev@laravel.cm'): SocialUser
{
    $socialUser = new SocialUser;
    $socialUser->id = '4242';
    $socialUser->nickname = 'devcm';
    $socialUser->name = 'Dev Cameroun';
    $socialUser->email = $email;
    $socialUser->avatar = 'https://avatars.example.test/4242';
    $socialUser->token = 'github-token';

    return $socialUser;
}

it('refuses a provider that is not accepted', function (): void {
    $this->get(route('social.auth', 'facebook'))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors();
});

it('registers and logs in a new user coming back from github', function (): void {
    Socialite::fake('github', githubUser());

    $this->get('/auth/github/callback')->assertRedirect('/dashboard');

    $user = User::query()->where('email', 'dev@laravel.cm')->firstOrFail();

    $this->assertAuthenticatedAs($user);

    expect($user->email_verified_at)->not->toBeNull()
        ->and($user->github_profile)->toBe('devcm')
        ->and($user->hasProvider('github'))->toBeTrue();
});

it('logs in an existing user and refreshes the provider token', function (): void {
    $user = User::factory()->create(['email' => 'dev@laravel.cm']);
    $user->providers()->create(['provider' => 'github', 'provider_id' => '4242', 'token' => 'old-token']);

    Socialite::fake('github', githubUser());

    $this->get('/auth/github/callback')->assertRedirect('/dashboard');

    $this->assertAuthenticatedAs($user);

    expect(User::query()->where('email', 'dev@laravel.cm')->count())->toBe(1)
        ->and($user->providers()->sole()->token)->toBe('github-token');
});

it('sends the user back to login when the oauth state has expired', function (): void {
    Socialite::shouldReceive('driver->user')->andThrow(new InvalidStateException);

    $this->get('/auth/github/callback')->assertRedirect(route('login'));

    $this->assertGuest();
});
