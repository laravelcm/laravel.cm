<?php

declare(strict_types=1);

use App\Livewire\Components\ReportSpam;
use App\Models\Reply;
use App\Models\SpamReport;
use App\Models\Thread;
use App\Notifications\ReportedSpamToTelegram;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

describe(ReportSpam::class, function (): void {
    it('guest user cannot report spam', function (): void {
        $thread = Thread::factory()->create();

        Livewire::test(ReportSpam::class)
            ->dispatch('report-spam', type: 'thread', id: $thread->id)
            ->assertSet('model', null);
    });

    it('opens the confirmation for the reported content', function (): void {
        $this->login();
        $reply = Reply::factory()->create();

        Livewire::test(ReportSpam::class)
            ->dispatch('report-spam', type: 'reply', id: $reply->id)
            ->assertSet('model', fn (?Reply $model): bool => $model?->is($reply) ?? false);
    });

    it('refuses a content type that cannot be reported', function (): void {
        $user = $this->login();

        Livewire::test(ReportSpam::class)
            ->dispatch('report-spam', type: 'user', id: $user->id)
            ->assertNotFound();
    });

    it('renders a single confirmation dialog on a thread with replies', function (): void {
        $this->login();
        $thread = Thread::factory()->create();

        Reply::factory()->count(3)->create()->each(function (Reply $reply) use ($thread): void {
            $reply->to($thread);
            $reply->save();
        });

        $html = (string) $this->get(route('forum.show', $thread))->assertOk()->getContent();

        expect(mb_substr_count($html, 'data-modal="'.ReportSpam::MODAL_NAME.'"'))->toBe(1)
            ->and(mb_substr_count($html, "report-spam', { type: 'reply'"))->toBe(3);
    });

    it('user can report a thread as spam', function (): void {
        Notification::fake();

        $user = $this->login();
        $thread = Thread::factory()->create();

        Livewire::test(ReportSpam::class, ['model' => $thread])
            ->call('report');

        expect(SpamReport::query()->count())
            ->toBe(1)
            ->and(SpamReport::query()->first()->reportable_type)
            ->toBe('thread');

        Notification::assertSentTo($user, ReportedSpamToTelegram::class);

        Notification::assertCount(1);
    });

    it('refuses a reason longer than the column allows', function (): void {
        $this->login();
        $thread = Thread::factory()->create();

        Livewire::test(ReportSpam::class, ['model' => $thread])
            ->set('reason', str_repeat('a', 256))
            ->call('report')
            ->assertHasErrors(['reason' => 'max']);

        expect(SpamReport::query()->count())->toBe(0);
    });

    it('refuses a report sent before any content was confirmed', function (): void {
        $this->login();

        Livewire::test(ReportSpam::class)
            ->call('report')
            ->assertNotFound();

        expect(SpamReport::query()->count())->toBe(0);
    });

    it('stops a user who reports content in bulk', function (): void {
        Notification::fake();
        $this->login();

        Thread::factory()->count(5)->create()->each(function (Thread $thread): void {
            Livewire::test(ReportSpam::class, ['model' => $thread])->call('report')->assertHasNoErrors();
        });

        Livewire::test(ReportSpam::class, ['model' => Thread::factory()->create()])
            ->call('report')
            ->assertHasErrors('form');

        expect(SpamReport::query()->count())->toBe(5);
    });

    it('user cannot report twice as spam', function (): void {
        /** @var Thread $thread */
        $thread = Thread::factory()->create();
        $user = $this->login();

        SpamReport::query()->create([
            'reason' => null,
            'user_id' => $user->id,
            'reportable_type' => 'thread',
            'reportable_id' => $thread->id,
        ]);

        expect($thread->spamReports()->count())
            ->toBe(1)
            ->and($thread->spamReports()->whereBelongsTo($user)->exists())
            ->toBeTrue();

        Livewire::test(ReportSpam::class, ['model' => $thread])
            ->call('report');

        expect($thread->spamReports()->count())
            ->toBe(1);
    });

    it('user cannot report a spam with unverified e-mail', function (): void {
        $this->login(['email_verified_at' => null]);

        $thread = Thread::factory()->create();

        Livewire::test(ReportSpam::class)
            ->dispatch('report-spam', type: 'thread', id: $thread->id)
            ->assertSet('model', null);
    });
});
