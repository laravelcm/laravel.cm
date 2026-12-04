<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\User;

final class UserObserver
{
    public function updated(User $user): void
    {
        if ($user->isDirty(['avatar_type', 'name'])) {
            $user->flushAvatarCache();
        }
    }
}
