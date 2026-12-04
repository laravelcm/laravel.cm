<?php

declare(strict_types=1);

use App\Livewire\Pages\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

/**
 * @var Tests\TestCase $this
 */
describe('Authentication', function (): void {
    test('login screen can be rendered', function (): void {
        $response = $this->get('/login');

        $response
            ->assertOk()
            ->assertSeeLivewire(Login::class);
    });

    test('users can authenticate using the login screen', function (): void {
        $user = User::factory()->create();

        $component = Livewire::test(Login::class)
            ->set('form.email', $user->email)
            ->set('form.password', 'password');

        $component->call('login');

        $component
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard.index', absolute: false));

        $this->assertAuthenticated();
    });

    test('users can not authenticate with invalid password', function (): void {
        $user = User::factory()->create();

        $component = Livewire::test(Login::class)
            ->set('form.email', $user->email)
            ->set('form.password', 'wrong-password');

        $component->call('login');

        $component
            ->assertHasErrors()
            ->assertNoRedirect();

        $this->assertGuest();
    });

    test('a banned user is signed out on the next page', function (): void {
        $this->actingAs(User::factory()->create(['banned_at' => now()]));

        $this->get(route('forum.index'))->assertRedirect(route('login'));

        $this->assertGuest();
    });

    test('an address that keeps failing cannot sign in anymore', function (): void {
        $user = User::factory()->create();

        foreach (range(1, 30) as $attempt) {
            Livewire::test(Login::class)
                ->set('form.email', sprintf('guess-%d@example.com', $attempt))
                ->set('form.password', 'wrong-password')
                ->call('login');
        }

        Livewire::test(Login::class)
            ->set('form.email', $user->email)
            ->set('form.password', 'password')
            ->call('login')
            ->assertHasErrors('form.email');

        $this->assertGuest();
    });

    test('users can logout', function (): void {
        $user = User::factory()->create();

        $this->actingAs($user);

        $component = Livewire::test('components.logout');

        $component->call('logout');

        $component
            ->assertHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
    });
});
