<?php

declare(strict_types=1);

namespace App\Livewire\Pages\Discussions;

use App\Models\Builders\DiscussionQueryBuilder;
use App\Models\Discussion;
use App\Models\Tag;
use App\Traits\WithLocale;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

final class Index extends Component
{
    use WithLocale;
    use WithPagination;

    #[Url(as: 'tag', except: '')]
    public string $currentTag = '';

    #[Locked]
    public string $sortBy = 'recent';

    public function validSort(string $sort): bool
    {
        return in_array(
            $sort,
            [
                'recent',
                'popular',
                'active',
            ],
            true
        );
    }

    public function toggleTag(string $tag): void
    {
        $this->currentTag = $this->currentTag !== $tag && $this->tagExists($tag) ? $tag : '';
    }

    public function sort(string $sort): void
    {
        $this->sortBy = $this->validSort($sort) ? $sort : 'recent';
    }

    public function tagExists(string $tag): bool
    {
        return Tag::query()->where('slug', $tag)->exists();
    }

    public function render(): View
    {
        /** @var DiscussionQueryBuilder $query */
        $query = Discussion::with([
            'tags',
            'user:id,name,username,avatar_type',
        ])
            ->withCount(['reactions', 'replies'])
            ->forLocale($this->locale)
            ->notPinned();

        /** @var Collection<int, Tag> $tags */
        $tags = Cache::tags(['tags'])->remember(
            key: 'discussions.tags',
            ttl: now()->addWeek(),
            callback: fn (): Collection => Tag::query()
                ->whereJsonContains('concerns', ['discussion'])
                ->orderBy('name')
                ->get()
        );

        if (filled($this->currentTag)) {
            $query->forTag($this->currentTag);
        }

        match ($this->sortBy) {
            'popular' => $query->popular(),
            'active' => $query->active(),
            default => $query->recent(),
        };

        $discussions = $query->simplePaginate(12)->withQueryString();

        seo(['description' => __('pages/discussion.meta_description')]);

        return view('livewire.pages.discussions.index', [
            'discussions' => $discussions,
            'tags' => $tags,
            'selectedSortBy' => $this->sortBy,
        ])->title(__('pages/discussion.title'));
    }
}
