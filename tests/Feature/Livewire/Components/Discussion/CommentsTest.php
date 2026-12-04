<?php

declare(strict_types=1);

use App\Livewire\Components\Discussion\Comments;
use App\Models\Discussion;
use App\Models\Reply;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

describe(Comments::class, function (): void {
    it('does not let an unverified user comment', function (): void {
        $this->login(['email_verified_at' => null]);

        Livewire::test(Comments::class, ['discussion' => Discussion::factory()->create()])
            ->set('body', 'My first comment')
            ->call('save');

        expect(Reply::query()->count())->toBe(0);
    });

    it('rejects an oversized comment', function (): void {
        $this->login();

        Livewire::test(Comments::class, ['discussion' => Discussion::factory()->create()])
            ->set('body', str_repeat('a', 20001))
            ->call('save')
            ->assertHasErrors(['body' => 'max']);
    });

    it('renders every comment in the page without a follow-up request', function (): void {
        $discussion = Discussion::factory()->create();
        $comment = Reply::factory()->create(['body' => 'A comment visible at first paint']);
        $comment->to($discussion);
        $comment->save();

        Livewire::test(Comments::class, ['discussion' => $discussion])
            ->assertSee('A comment visible at first paint');
    });

    it('renders five comments with as many queries as one', function (): void {
        $queriesToRender = function (int $comments): int {
            $discussion = Discussion::factory()->create();

            Reply::factory()->count($comments)->create()->each(function (Reply $comment) use ($discussion): void {
                $comment->to($discussion);
                $comment->save();
            });

            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(Comments::class, ['discussion' => $discussion->fresh()]);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        expect($queriesToRender(5))->toBe($queriesToRender(1));
    });

    it('renders comments and their answers for a member with as many queries as one comment', function (): void {
        $this->login();

        $queriesToRender = function (int $comments): int {
            $discussion = Discussion::factory()->create();

            Reply::factory()->count($comments)->create()->each(function (Reply $comment) use ($discussion): void {
                $comment->to($discussion);
                $comment->save();

                $answer = Reply::factory()->create();
                $answer->to($comment);
                $answer->save();
            });

            DB::flushQueryLog();
            DB::enableQueryLog();
            Livewire::test(Comments::class, ['discussion' => $discussion->fresh()]);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        };

        // The first render of a member also loads roles and permissions, cached for the next ones.
        $queriesToRender(1);

        expect($queriesToRender(5))->toBe($queriesToRender(1));
    });
});
