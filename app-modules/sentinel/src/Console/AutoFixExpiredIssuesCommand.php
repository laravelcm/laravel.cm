<?php

declare(strict_types=1);

namespace Laravelcm\Sentinel\Console;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Laravelcm\Sentinel\Actions\AutoFixContentAction;
use Laravelcm\Sentinel\Enums\IssueStatus;
use Laravelcm\Sentinel\Models\ContentIssue;

use function Laravel\Prompts\info;
use function Laravel\Prompts\note;

#[Description('Auto-fix content issues past their deadline')]
#[Signature('sentinel:auto-fix')]
final class AutoFixExpiredIssuesCommand extends Command
{
    public function handle(AutoFixContentAction $action): int
    {
        $issues = ContentIssue::query()
            ->where('status', IssueStatus::Notified)
            ->where('deadline_at', '<', now())
            ->with('issueable')
            ->get();

        if ($issues->isEmpty()) {
            info('No expired issues to fix.');

            return self::SUCCESS;
        }

        $fixed = 0;

        foreach ($issues as $issue) {
            if ($action->execute($issue)) {
                $fixed++;
                $modelName = class_basename($issue->issueable_type);
                note(sprintf('[%s #%d] %s auto-fixed', $modelName, $issue->issueable_id, $issue->type->value));
            }
        }

        info(sprintf('%d/%d issues auto-fixed.', $fixed, $issues->count()));

        return self::SUCCESS;
    }
}
