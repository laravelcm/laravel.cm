<?php

declare(strict_types=1);

use App\Livewire\Pages\Auth\Register;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

/**
 * @var Tests\TestCase $this
 */
describe('Registration', function (): void {
    test('registration screen can be rendered', function (): void {
        $response = $this->get('/register');

        $response
            ->assertOk()
            ->assertSeeLivewire(Register::class);
    });

    test('new users can register', function (): void {
        Mail::fake();

        $email = fake()->unique()->safeEmail();
        $username = fake()->unique()->userName();
        $name = fake()->name();
        $password = 'StrongP@ssw0rd123!';

        $component = Livewire::test(Register::class)
            ->set('form.name', $name)
            ->set('form.email', $email)
            ->set('form.username', $username)
            ->set('form.password', $password);

        $component->call('register');

        $component->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'email' => $email,
            'username' => $username,
            'name' => $name,
        ]);

        $this->assertGuest();
    });

    test('an address cannot register accounts without limit', function (): void {
        Mail::fake();

        foreach (range(1, 20) as $attempt) {
            Livewire::test(Register::class)->call('register');
        }

        Livewire::test(Register::class)
            ->set('form.name', 'Jane Doe')
            ->set('form.email', 'jane@example.com')
            ->set('form.username', 'janedoe')
            ->set('form.password', 'StrongP@ssw0rd123!')
            ->call('register')
            ->assertHasErrors('form.email');

        $this->assertDatabaseMissing('users', ['email' => 'jane@example.com']);
    });
});
