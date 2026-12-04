<?php

declare(strict_types=1);

use App\Livewire\Components\Discussion\Comment;
use App\Models\Discussion;
use App\Models\Reply;
use Livewire\Livewire;

describe(Comment::class, function (): void {
    it('lets the author delete their comment', function (): void {
        $user = $this->login();
        $comment = Reply::factory()->create(['user_id' => $user->id]);
        $comment->to(Discussion::factory()->create());
        $comment->save();

        Livewire::withoutLazyLoading()
            ->test(Comment::class, ['comment' => $comment])
            ->call('delete')
            ->assertDispatched('comments.change');

        $this->assertModelMissing($comment);
    });

    it('does not let another user delete a comment', function (): void {
        $this->login();
        $comment = Reply::factory()->create();
        $comment->to(Discussion::factory()->create());
        $comment->save();

        Livewire::withoutLazyLoading()
            ->test(Comment::class, ['comment' => $comment])
            ->call('delete')
            ->assertNotDispatched('comments.change');

        $this->assertModelExists($comment);
    });

    it('does not let a guest delete a comment', function (): void {
        $comment = Reply::factory()->create();
        $comment->to(Discussion::factory()->create());
        $comment->save();

        Livewire::withoutLazyLoading()
            ->test(Comment::class, ['comment' => $comment])
            ->call('delete')
            ->assertNotDispatched('comments.change');

        $this->assertModelExists($comment);
    });
});
