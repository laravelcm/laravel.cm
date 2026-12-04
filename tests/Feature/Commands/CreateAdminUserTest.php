<?php

declare(strict_types=1);

use App\Console\Commands\CreateAdminUser;
use App\Models\User;

it('creates a verified admin user', function (): void {
    $this->artisan(CreateAdminUser::class)
        ->expectsQuestion('Email Address', 'root@laravel.cm')
        ->expectsQuestion('Name', 'Root')
        ->expectsQuestion('Username', 'root')
        ->expectsQuestion('Password', 'secret-password')
        ->expectsQuestion('Confirm Password', 'secret-password')
        ->assertSuccessful();

    $user = User::query()->where('email', 'root@laravel.cm')->firstOrFail();

    expect($user->hasRole('admin'))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});

it('rejects a password confirmation that does not match', function (): void {
    $this->artisan(CreateAdminUser::class)
        ->expectsQuestion('Email Address', 'root@laravel.cm')
        ->expectsQuestion('Name', 'Root')
        ->expectsQuestion('Username', 'root')
        ->expectsQuestion('Password', 'secret-password')
        ->expectsQuestion('Confirm Password', 'other-password')
        ->expectsOutputToContain("Passwords don't match")
        ->assertFailed();

    expect(User::query()->where('email', 'root@laravel.cm')->exists())->toBeFalse();
});

it('fails without creating anything when the email is already taken', function (): void {
    User::factory()->create(['email' => 'root@laravel.cm']);

    $this->artisan(CreateAdminUser::class)
        ->expectsQuestion('Email Address', 'root@laravel.cm')
        ->expectsQuestion('Name', 'Root')
        ->expectsQuestion('Username', 'root')
        ->expectsQuestion('Password', 'secret-password')
        ->expectsQuestion('Confirm Password', 'secret-password')
        ->doesntExpectOutputToContain('User created successfully.')
        ->assertFailed();

    expect(User::query()->where('email', 'root@laravel.cm')->count())->toBe(1);
});

it('fails without creating anything when the username is already taken', function (): void {
    User::factory()->create(['username' => 'root']);

    $this->artisan(CreateAdminUser::class)
        ->expectsQuestion('Email Address', 'root@laravel.cm')
        ->expectsQuestion('Name', 'Root')
        ->expectsQuestion('Username', 'root')
        ->expectsQuestion('Password', 'secret-password')
        ->expectsQuestion('Confirm Password', 'secret-password')
        ->doesntExpectOutputToContain('User created successfully.')
        ->assertFailed();

    expect(User::query()->where('email', 'root@laravel.cm')->exists())->toBeFalse();
});
