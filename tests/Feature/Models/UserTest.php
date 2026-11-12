<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Two\User as SocialUser;

describe(User::class, function (): void {
    it('takes an unverified account back from whoever registered it before the social login', function (): void {
        $squatted = User::factory()->create([
            'email' => 'owner@example.com',
            'email_verified_at' => null,
            'password' => Hash::make('attacker-password'),
        ]);

        $user = User::findOrCreateSocialUserProvider(
            (new SocialUser)->map(['id' => '42', 'email' => 'owner@example.com']),
            'github',
        );

        expect($user->is($squatted))->toBeTrue()
            ->and($user->password)->toBeNull()
            ->and($user->hasVerifiedEmail())->toBeTrue();
    });

    it('keeps the password of a verified account on social login', function (): void {
        $verified = User::factory()->create(['email' => 'owner@example.com']);

        $user = User::findOrCreateSocialUserProvider(
            (new SocialUser)->map(['id' => '42', 'email' => 'owner@example.com']),
            'github',
        );

        expect($user->password)->toBe($verified->password);
    });

    it('does not open the panel to a moderator whose laravel.cm address is not verified', function (): void {
        $moderator = User::factory()->create([
            'email' => 'intruder@laravel.cm',
            'email_verified_at' => null,
        ]);
        $moderator->assignRole(UserRole::Moderator->value);

        expect($moderator->canAccessPanel(Filament::getPanel('cpanel')))->toBeFalse();
    });
});
