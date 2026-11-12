<?php

declare(strict_types=1);

namespace Laravelcm\Sentinel\Console;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravelcm\Sentinel\Enums\IssueStatus;
use Laravelcm\Sentinel\Models\ContentIssue;
use Laravelcm\Sentinel\Notifications\ContentIssuesDetectedNotification;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;

#[Description('Notify authors about detected content issues')]
#[Signature('sentinel:notify')]
final class NotifyContentIssuesCommand extends Command
{
    public function handle(): int
    {
        $deadlineDays = config()->integer('sentinel.deadline_days', 30);

        $issues = ContentIssue::query()
            ->where('status', IssueStatus::Detected)
            ->whereHasMorph('issueable', '*')
            ->with('issueable.user')
            ->get();

        if ($issues->isEmpty()) {
            info('No pending issues to notify.');

            return self::SUCCESS;
        }

        $grouped = $issues->groupBy('issueable.user_id');

        $notified = 0;

        foreach ($grouped as $userIssues) {
            $user = $userIssues->first()?->issueable->getAttribute('user');

            if (! $user instanceof User) {
                continue;
            }

            $user->notify(new ContentIssuesDetectedNotification($userIssues, $deadlineDays));

            $userIssues->each(function (ContentIssue $issue) use ($deadlineDays): void {
                $issue->update([
                    'status' => IssueStatus::Notified,
                    'notified_at' => now(),
                    'deadline_at' => now()->addDays($deadlineDays),
                ]);
            });

            $notified++;
            note(sprintf('Notified %s (%d issues)', $user->name, $userIssues->count()));
        }

        info($notified.' author(s) notified.');

        return self::SUCCESS;
    }
}
