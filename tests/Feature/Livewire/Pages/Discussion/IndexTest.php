<?php

declare(strict_types=1);

use App\Livewire\Pages\Discussions\Index;
use App\Models\Discussion;
use App\Models\Reaction;
use App\Models\Reply;
use App\Models\Tag;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

describe(Index::class, function (): void {
    it('refuses a sort set from the browser and deletes no discussion', function (): void {
        Discussion::factory()->count(2)->create();

        expect(fn () => Livewire::test(Index::class)->set('sortBy', 'delete'))
            ->toThrow(CannotUpdateLockedPropertyException::class)
            ->and(Discussion::query()->count())->toBe(2);
    });

    it('sorts by the requested order and falls back to recent on an unknown one', function (): void {
        Discussion::factory()->count(2)->create();

        Livewire::test(Index::class)
            ->call('sort', 'popular')
            ->assertSet('sortBy', 'popular')
            ->call('sort', 'delete')
            ->assertSet('sortBy', 'recent');

        expect(Discussion::query()->count())->toBe(2);
    });

    it('lists the most reacted discussion first when sorted by popular', function (): void {
        $quiet = Discussion::factory()->create(['title' => 'Quiet discussion']);
        $reacted = Discussion::factory()->create(['title' => 'Reacted discussion', 'created_at' => now()->subDay()]);
        $reacted->reactions()->attach(Reaction::createFromName('clap'), [
            'responder_id' => $reacted->user_id,
            'responder_type' => 'user',
        ]);

        $page = Livewire::test(Index::class);

        expect($page->viewData('discussions')->pluck('id')->all())->toBe([$quiet->id, $reacted->id])
            ->and($page->call('sort', 'popular')->viewData('discussions')->pluck('id')->all())
            ->toBe([$reacted->id, $quiet->id]);
    });

    it('lists the discussion with the most recent replies first when sorted by active', function (): void {
        Discussion::factory()->create(['title' => 'Quiet discussion']);
        $answered = Discussion::factory()->create(['title' => 'Answered discussion', 'created_at' => now()->subDay()]);
        $forgotten = Discussion::factory()->create(['title' => 'Forgotten discussion', 'created_at' => now()->subDays(2)]);

        $recentReply = Reply::factory()->create();
        $recentReply->to($answered);
        $recentReply->save();

        Reply::factory()->count(2)->create(['created_at' => now()->subWeeks(3)])
            ->each(function (Reply $reply) use ($forgotten): void {
                $reply->to($forgotten);
                $reply->save();
            });

        $page = Livewire::test(Index::class)->call('sort', 'active');

        expect($page->viewData('discussions')->first()->id)->toBe($answered->id);
    });

    it('keeps the selected tag in the link to the next page', function (): void {
        $tag = Tag::factory()->create(['concerns' => ['discussion']]);

        Discussion::factory()->count(13)->create()->each(fn (Discussion $discussion) => $discussion->tags()->attach($tag));

        $this->get(route('discussions.index', ['tag' => $tag->slug]))
            ->assertOk()
            ->assertSee('tag='.$tag->slug.'&amp;page=2', escape: false);
    });
});
