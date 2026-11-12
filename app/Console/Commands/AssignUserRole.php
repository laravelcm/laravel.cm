<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;

#[Description('Assign user role to all users without any role.')]
#[Signature('lcm:assign-user-role')]
final class AssignUserRole extends Command
{
    public function handle(): void
    {
        info('Assigning user role to all users...');

        foreach (User::query()->withoutRole()->get() as $user) {
            $user->assignRole('user');
        }

        info('All done!');
    }
}
