<?php

declare(strict_types=1);

use App\Livewire\Pages\Auth\ForgotPassword;
use App\Livewire\Pages\Auth\ResetPassword;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword as ResetPasswordNotification;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

test('reset password link screen can be rendered', function (): void {
    $response = $this->get('/forgot-password');

    $response
        ->assertOk()
        ->assertSeeLivewire(ForgotPassword::class);
});

test('reset password link can be requested', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

test('reset password screen can be rendered', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification): true {
        $response = $this->get('/reset-password/'.$notification->token);

        $response
            ->assertOk()
            ->assertSeeLivewire(ResetPassword::class);

        return true;
    });
});

test('password can be reset with valid token', function (): void {
    Notification::fake();

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink');

    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($notification) use ($user): true {
        $password = 'NewStrongP@ssw0rd123!';

        $component = Livewire::test(ResetPassword::class, ['token' => $notification->token])
            ->set('email', $user->email)
            ->set('password', $password)
            ->set('password_confirmation', $password);

        $component->call('resetPassword');

        $component
            ->assertHasNoErrors()
            ->assertRedirect(route('login', absolute: false));

        return true;
    });
});

test('an unknown email gets the same answer as a known one', function (): void {
    Livewire::test(ForgotPassword::class)
        ->set('email', 'nobody@example.com')
        ->call('sendPasswordResetLink')
        ->assertHasNoErrors()
        ->assertSet('email', '');
});

test('an address cannot request reset links without limit', function (): void {
    Notification::fake();

    foreach (range(1, 5) as $attempt) {
        Livewire::test(ForgotPassword::class)
            ->set('email', sprintf('nobody-%d@example.com', $attempt))
            ->call('sendPasswordResetLink');
    }

    $user = User::factory()->create();

    Livewire::test(ForgotPassword::class)
        ->set('email', $user->email)
        ->call('sendPasswordResetLink')
        ->assertHasErrors('email');

    Notification::assertNothingSent();
});
