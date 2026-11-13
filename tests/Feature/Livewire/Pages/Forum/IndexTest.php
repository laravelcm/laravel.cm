<?php

declare(strict_types=1);

use App\Livewire\Pages\Forum\Index;
use App\Models\Channel;
use App\Models\Thread;
use Illuminate\Support\Facades\App;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

use function Pest\Laravel\get;

describe(Index::class, function (): void {
    it('forum page renders successfully', function (): void {
        get(route('forum.index'))->assertOk();

        Livewire::test(Index::class)
            ->assertStatus(200);
    });

    it('forum page renders views with threads', function (): void {
        get(route('forum.index'))->assertOk();

        Thread::factory()->count(50)->create(['locale' => 'fr']);
        App::setLocale('fr');

        Livewire::test(Index::class)
            ->assertViewHas('threads', fn ($threads): bool => count($threads) === 20)
            ->assertSeeHtml(__('pagination.next'))
            ->assertOk();
    });
    it('filters threads by the selected channel and keeps it in the url', function (): void {
        $channel = Channel::factory()->create();
        $inChannel = Thread::factory()->create();
        $inChannel->channels()->attach($channel);
        $elsewhere = Thread::factory()->create();

        Livewire::test(Index::class)
            ->dispatch('channelUpdated', channelId: $channel->id)
            ->assertSet('channel', $channel->slug)
            ->assertSee($inChannel->title)
            ->assertDontSee($elsewhere->title)
            ->dispatch('channelUpdated', channelId: null)
            ->assertSet('channel', null)
            ->assertSee($elsewhere->title);
    });

    it('goes back to the first page when the search changes', function (): void {
        Thread::factory()->count(21)->create();

        Livewire::withQueryParams(['page' => 2])
            ->test(Index::class)
            ->set('search', 'a')
            ->assertSet('paginators.page', 1);
    });

    it('refuses a page size sent by the browser', function (): void {
        expect(fn () => Livewire::test(Index::class)->set('perPage', 100000))
            ->toThrow(CannotUpdateLockedPropertyException::class);
    });
})->group('forum');
