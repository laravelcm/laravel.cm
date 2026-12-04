<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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

    it('reads the profile photo url from the cache store once per request', function (): void {
        $user = User::factory()->create();
        $cacheKey = sprintf('user.%s.profile_photo_url', $user->id);

        $url = $user->profile_photo_url;
        User::query()->findOrFail($user->id)->profile_photo_url;
        Cache::put($cacheKey, 'https://example.com/changed-by-another-request.png');

        expect(User::query()->findOrFail($user->id)->profile_photo_url)->toBe($url);

        $user->flushAvatarCache();

        expect(Cache::has($cacheKey))->toBeFalse()
            ->and(User::query()->findOrFail($user->id)->profile_photo_url)->toBe($url);
    });

    it('shows a replaced avatar without waiting for the cache to expire', function (): void {
        Storage::fake('public');
        $user = User::factory()->create(['avatar_type' => 'storage']);
        $user->addMedia(UploadedFile::fake()->image('first.jpg'))->toMediaCollection('avatar');

        expect($user->profile_photo_url)->toContain('first.jpg');

        $user->clearMediaCollection('avatar');
        $user->addMedia(UploadedFile::fake()->image('second.jpg'))->toMediaCollection('avatar');

        expect(User::query()->findOrFail($user->id)->profile_photo_url)->toContain('second.jpg');
    });
});
