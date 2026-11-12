<?php

declare(strict_types=1);

use App\Gamify\Points\ThreadCreated;
use App\Livewire\Components\Forum\ReplyForm;
use App\Livewire\Pages\Forum\DetailThread;
use App\Models\Reply;
use App\Models\Thread;
use CyrildeWit\EloquentViewable\Recording\Jobs\RecordViewJob;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

describe(DetailThread::class, function (): void {
    it('renders thread successfully', function (): void {
        $thread = Thread::factory()->create();

        Livewire::test(DetailThread::class, ['thread' => $thread])
            ->assertStatus(200);
    });

    it('hands the view over to the queue instead of writing it during the request', function (): void {
        Queue::fake();
        $thread = Thread::factory()->create();

        Livewire::test(DetailThread::class, ['thread' => $thread])->assertOk();

        Queue::assertPushed(RecordViewJob::class);
        expect($thread->views()->count())->toBe(0);
    });

    it('user can delete his own thread', function (): void {
        $user = $this->login();
        $thread = Thread::factory(['user_id' => $user->id])->create();

        givePoint(new ThreadCreated($thread));

        Livewire::test(DetailThread::class, ['thread' => $thread])
            ->call('delete')
            ->assertStatus(200)
            ->assertRedirect(route('forum.index'));

        $user->refresh();

        expect($user->getPoints())
            ->toBe(0);

        $this->assertModelMissing($thread);
    });

    it('user cannot delete a thread of another user', function (): void {
        $user = $this->createUser(['email' => 'john@doe.cm']);
        $thread = Thread::factory()->create(['user_id' => $user->id]);

        $this->login();

        Livewire::test(DetailThread::class, ['thread' => $thread])
            ->call('delete')
            ->assertStatus(200);

        expect(Thread::query()->where('id', $thread->id)->exists())->toBeTrue();
    });

    it('can view the reply form when logged', function (): void {
        $this->login();

        $thread = Thread::factory()->create();

        Livewire::test(DetailThread::class, ['thread' => $thread])
            ->assertStatus(200);

        Livewire::test(ReplyForm::class, ['thread' => $thread])
            ->assertSuccessful();
    });

    it('does not let a clean reply be edited into spam', function (): void {
        $user = $this->login();
        $thread = Thread::factory()->create();
        $reply = Reply::factory()->create(['user_id' => $user->id, 'body' => 'A perfectly honest reply']);
        $reply->to($thread);
        $reply->save();

        $spam = collect(range(1, 12))
            ->map(fn (int $index): string => sprintf('Lien %d : https://example.com/page-%d', $index, $index))
            ->implode("\n");

        Livewire::test(ReplyForm::class, ['thread' => $thread])
            ->call('open', $reply->id)
            ->set('body', $spam)
            ->call('save');

        expect($reply->fresh()->body)->toBe('A perfectly honest reply');
    });

    it('user can reply to thread', function (): void {
        $user = $this->login();
        $thread = Thread::factory()->create();

        Livewire::test(ReplyForm::class, ['thread' => $thread])
            ->set('body', 'This is a reply body')
            ->call('save');

        $thread->fresh();

        expect($thread->replies->count())
            ->toBe(1)
            ->and($thread->replies->first()->user->id)
            ->toBe($user->id);
    });

    it('refuses a reply on a thread whose conversation is old', function (): void {
        $this->login();
        $thread = Thread::factory()->create(['created_at' => now()->subMonths(7)]);

        Livewire::test(ReplyForm::class, ['thread' => $thread])
            ->set('body', 'This is a reply body')
            ->call('save')
            ->assertForbidden();

        expect($thread->replies()->count())->toBe(0);
    });
})->group('forum');
