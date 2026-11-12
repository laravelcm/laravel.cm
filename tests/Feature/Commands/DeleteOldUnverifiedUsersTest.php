<?php

declare(strict_types=1);

use App\Console\Commands\Cleanup\DeleteOldUnverifiedUsers;
use App\Models\User;
use App\Notifications\SendEMailToDeletedUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;
use Spatie\TestTime\TestTime;

beforeEach(fn (): Carbon => TestTime::freeze('Y-m-d H:i:s', '2021-05-01 00:00:01'));

it('will delete unverified users after some days', function (): void {
    $user = User::factory()->create([
        'email_verified_at' => null,
    ]);

    TestTime::addDays(10);

    $this->artisan(DeleteOldUnverifiedUsers::class);
    $this->assertModelExists($user);

    TestTime::addSecond();

    $this->artisan(DeleteOldUnverifiedUsers::class);
    $this->assertModelMissing($user);
});

it('tells the deleted user by email', function (): void {
    Notification::fake();

    $user = User::factory()->create(['email_verified_at' => null]);

    TestTime::addDays(11);

    $this->artisan(DeleteOldUnverifiedUsers::class);

    Notification::assertSentOnDemand(
        SendEMailToDeletedUser::class,
        fn (SendEMailToDeletedUser $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === $user->email,
    );
});

it('will not delete verified users', function (): void {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    TestTime::addDays(20);

    $this->artisan(DeleteOldUnverifiedUsers::class);
    $this->assertModelExists($user);
});
