<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Exception;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\outro;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Description('Create user with admin role and all permissions.')]
#[Signature('lcm:admin')]
final class CreateAdminUser extends Command
{
    public function handle(): void
    {
        intro('Create Admin User.');
        $this->createUser();
        outro('User created successfully.');
    }

    protected function createUser(): void
    {
        $email = text(label: 'Email Address', default: 'admin@laravel.cm', required: true);
        $name = text(label: 'Name', default: 'Laravel Cameroun', required: true);
        $username = text(label: 'Username', default: 'admin', required: true);
        $password = password(label: 'Password', required: true);
        password(
            label: 'Confirm Password',
            required: true,
            validate: fn (string $confirmPassword): ?string => $confirmPassword !== $password ? "Passwords don't match" : null,
        );

        info('Creating admin account...');

        $userData = [
            'email' => $email,
            'name' => $name,
            'username' => $username,
            'password' => Hash::make($password),
            'email_verified_at' => now()->toDateTimeString(),
        ];

        try {
            $user = User::query()->create($userData);

            $user->assignRole('admin');
        } catch (Exception|QueryException $e) {
            error($e->getMessage());
        }
    }
}
