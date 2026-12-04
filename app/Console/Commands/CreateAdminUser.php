<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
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
    public function handle(): int
    {
        intro('Create Admin User.');

        if (! $this->createUser()) {
            return self::FAILURE;
        }

        outro('User created successfully.');

        return self::SUCCESS;
    }

    protected function createUser(): bool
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

        if (User::query()->where('email', $email)->orWhere('username', $username)->exists()) {
            error('A user with this email or username already exists.');

            return false;
        }

        User::query()->create($userData)->assignRole('admin');

        return true;
    }
}
