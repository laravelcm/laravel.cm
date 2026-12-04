<?php

declare(strict_types=1);

namespace App\Console\Commands\Cleanup;

use App\Models\User;
use App\Notifications\SendEMailToDeletedUser;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;

#[Description('Removed all unverified users.')]
#[Signature('lcm:delete-old-unverified-users')]
final class DeleteOldUnverifiedUsers extends Command
{
    public function handle(): void
    {
        info('Deleting old unverified users...');

        $query = User::query()
            ->whereNull('email_verified_at')
            ->where('created_at', '<', now()->subDays(10));

        $users = $query->get();

        foreach ($users as $user) {
            Notification::route('mail', $user->email)
                ->notify((new SendEMailToDeletedUser)->delay(now()->addMinutes(5)));
        }

        $count = $query->toBase()->delete();

        note(sprintf('Deleted %d unverified users.', $count));

        info('All done!');
    }
}
