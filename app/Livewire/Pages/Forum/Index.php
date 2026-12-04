<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Forum;

use App\Models\Channel;
use App\Models\Thread;
use App\Traits\WithLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.forum')]
final class Index extends Component
{
    use WithLocale;
    use WithPagination;

    #[Url]
    public ?string $channel = null;

    #[Url]
    public ?string $solved = null;

    #[Url(as: 'me')]
    public ?string $user = null;

    #[Url(as: 'no-replies')]
    public ?string $unAnswered = null;

    #[Url(as: 'follow')]
    public ?string $subscribe = null;

    #[Url]
    public ?string $popular = null;

    public ?Channel $currentChannel = null;

    public string $search = '';

    #[Locked]
    public int $perPage = 20;

    public function mount(): void
    {
        if (filled($this->channel)) {
            $this->currentChannel = Channel::findBySlug($this->channel);
        }
    }

    #[On('channelUpdated')]
    public function reloadThreads(?int $channelId): void
    {
        $this->currentChannel = filled($channelId) ? Channel::query()->find($channelId) : null;
        $this->channel = $this->currentChannel?->slug;

        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    #[On('redirectToLogin')]
    public function redirectToLogin(): void
    {
        $this->redirectRoute('login', navigate: true);
    }

    public function render(): View
    {
        $query = Thread::with([
            'channels',
            'channels.parent',
            'user:id,username,name,avatar_type',
            'user.providers:id,user_id,provider,avatar',
            'user.media',
        ]);

        if (blank($this->solved)) {
            $query->withCount('replies')->withViewsCount();
        }

        $query = $this->applyChannel($query);
        $query = $this->applySearch($query);
        $query = $this->applySolved($query);
        $query = $this->applyLocale($query);
        $query = $this->applyAuthor($query);
        $query = $this->applySubscribe($query);
        $query = $this->applyUnAnswer($query);
        $query = $this->applySorting($query);

        $threads = $query->paginate($this->perPage)->withQueryString();

        seo(['description' => __('pages/forum.meta_description')]);

        return view('livewire.pages.forum.index', [
            'threads' => $threads,
        ])
            ->title(mb_trim(__('pages/forum.channel_title', ['channel' => filled($this->currentChannel) ? '~ '.$this->currentChannel->name : ''])));
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applyPopular(Builder $query): Builder
    {
        if (filled($this->popular)) {
            return $query
                ->orderByDesc('replies_count')
                ->orderByDesc('views_count');
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applySearch(Builder $query): Builder
    {
        if (filled($this->search)) {
            return $query->where(function (Builder $query): void {
                $query->where('title', 'like', '%'.$this->search.'%');
            });
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applySolved(Builder $query): Builder
    {
        if (filled($this->solved)) {
            $query = match ($this->solved) {
                'no' => $query->unresolved(),
                'yes' => $query->resolved(),
                default => $query,
            };

            return $query->withCount('replies')->withViewsCount();
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applyLocale(Builder $query): Builder
    {
        if (filled($this->locale)) {
            $query->forLocale($this->locale);
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applyAuthor(Builder $query): Builder
    {
        if (Auth::check() && $this->user) {
            return $query->whereHas('user', function (Builder $query): void {
                $query->where('user_id', Auth::id());
            });
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applyChannel(Builder $query): Builder
    {
        if ($this->currentChannel?->id) {
            return $query->channel($this->currentChannel);
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applySubscribe(Builder $query): Builder
    {
        if (Auth::check() && $this->subscribe) {
            $query->whereHas('subscribes', function (Builder $query): void {
                $query->where('user_id', Auth::id());
            });
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applyUnAnswer(Builder $query): Builder
    {
        if (filled($this->unAnswered)) {
            return $query->whereDoesntHave('replies');
        }

        return $query;
    }

    /**
     * @param  Builder<Thread>  $query
     * @return Builder<Thread>
     */
    protected function applySorting(Builder $query): Builder
    {
        return filled($this->popular)
            ? $this->applyPopular($query)
            : $query->latest();
    }
}
