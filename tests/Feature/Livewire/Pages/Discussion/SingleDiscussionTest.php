<?php

declare(strict_types=1);

use App\Actions\Discussion\CreateDiscussionAction;
use App\Data\CreateDiscussionData;
use App\Livewire\Pages\Discussions\SingleDiscussion;
use App\Models\Discussion;
use CyrildeWit\EloquentViewable\Recording\Jobs\RecordViewJob;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function (): void {
    Notification::fake();
});

it('delete user action can remove discussion point ', function (): void {
    $user = $this->login();
    $discussionData = CreateDiscussionData::from([
        'title' => 'Discussion title',
        'body' => 'Discussion body',
        'tags' => [],
    ]);

    $discussion = resolve(CreateDiscussionAction::class)->execute($discussionData);

    Livewire::test(SingleDiscussion::class, ['discussion' => $discussion])
        ->call('confirmDelete')
        ->call('delete')
        ->assertStatus(200);

    $user->refresh();

    expect($user->getPoints())
        ->toBe(0);
});

it('hands the view over to the queue instead of writing it during the request', function (): void {
    Queue::fake();
    $discussion = Discussion::factory()->create();

    Livewire::test(SingleDiscussion::class, ['discussion' => $discussion])->assertOk();

    Queue::assertPushed(RecordViewJob::class);
    expect($discussion->views()->count())->toBe(0);
});

it('shows an edited discussion on its next visit', function (): void {
    $discussion = Discussion::factory()->create(['title' => 'First title']);

    Livewire::test(SingleDiscussion::class, ['discussion' => $discussion])->assertSee('First title');

    Discussion::query()->whereKey($discussion->id)->update(['title' => 'Edited title']);

    Livewire::test(SingleDiscussion::class, ['discussion' => Discussion::query()->findOrFail($discussion->id)])
        ->assertSee('Edited title');
});
