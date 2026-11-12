<?php

declare(strict_types=1);

namespace App\Livewire\Components;

use App\Actions\ReportSpamAction;
use App\Contracts\SpamReportableContract;
use App\Exceptions\CanReportSpamException;
use App\Livewire\Traits\HandlesAuthorizationExceptions;
use App\Livewire\Traits\RateLimitsContentCreation;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Validate;
use Livewire\Component;

final class ReportSpam extends Component
{
    use HandlesAuthorizationExceptions;
    use RateLimitsContentCreation;

    public const string MODAL_NAME = 'confirm-report-spam';

    #[Locked]
    public ?SpamReportableContract $model = null;

    #[Validate('nullable|string|max:255')]
    public ?string $reason = null;

    #[On('report-spam')]
    public function confirmReport(string $type, int $id): void
    {
        $modelClass = Relation::getMorphedModel($type);

        abort_unless($modelClass !== null && is_subclass_of($modelClass, SpamReportableContract::class), 404);

        /** @var Model&SpamReportableContract $model */
        $model = $modelClass::query()->findOrFail($id);

        $this->authorize('report', $model);

        $this->model = $model;
        $this->reset('reason');

        Flux::modal(self::MODAL_NAME)->show();
    }

    public function report(): void
    {
        $this->validate();
        $this->ensureIsNotSpammingContent(bucket: 'spam-report', maxAttempts: 5, decaySeconds: 600);

        abort_if(! $this->model instanceof SpamReportableContract, 404);

        $this->authorize('report', $this->model);
        /** @var User $user */
        $user = Auth::user();

        try {
            resolve(ReportSpamAction::class)->execute(
                user: $user,
                model: $this->model,
                content: $this->reason,
            );

            Flux::toast(
                text: __('notifications.spam_send'),
                variant: 'success'
            );

            $this->reset('reason');

            Flux::modal(self::MODAL_NAME)->close();
        } catch (CanReportSpamException $canReportSpamException) {
            Flux::toast(
                text: $canReportSpamException->getMessage(),
                variant: 'danger'
            );
        }
    }

    public function render(): View
    {
        return view('livewire.components.report-spam');
    }
}
