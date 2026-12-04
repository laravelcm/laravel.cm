<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\ReactableInterface;
use App\Contracts\ReplyInterface;
use App\Contracts\SpamReportableContract;
use App\Contracts\SubscribeInterface;
use App\Models\Builders\DiscussionQueryBuilder;
use App\Models\Concerns\HasRenderedBody;
use App\Models\Traits\HasAuthor;
use App\Models\Traits\HasLocaleScope;
use App\Models\Traits\HasPublicId;
use App\Models\Traits\HasReplies;
use App\Models\Traits\HasSlug;
use App\Policies\DiscussionPolicy;
use App\Traits\HasSpamReports;
use App\Traits\HasSubscribers;
use App\Traits\HasTags;
use App\Traits\Reactable;
use App\Traits\RecordsActivity;
use Carbon\CarbonInterface;
use CyrildeWit\EloquentViewable\Concerns\InteractsWithViews;
use CyrildeWit\EloquentViewable\Contracts\Viewable;
use Database\Factories\DiscussionFactory;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use Laravelcm\Sentinel\Contracts\Scannable;
use Laravelcm\Sentinel\Traits\HasContentIssues;
use Spatie\Feed\Feedable;
use Spatie\Feed\FeedItem;
use Spatie\Sitemap\Contracts\Sitemapable;
use Spatie\Sitemap\Tags\Url;

/**
 * @property-read int $id
 * @property-read string $public_id
 * @property-read string $title
 * @property-read string $slug
 * @property-read string $body
 * @property-read bool $locked
 * @property-read bool $is_pinned
 * @property-read ?string $locale
 * @property-read int $user_id
 * @property-read User $user
 * @property-read CarbonInterface $created_at
 * @property-read CarbonInterface $updated_at
 * @property-read Collection<int, SpamReport> $spamReports
 * @property-read Collection<int, Reply> $replies
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, Reaction> $reactions
 */
#[UsePolicy(DiscussionPolicy::class)]
#[Unguarded]
#[RouteKey('slug')]
final class Discussion extends Model implements Feedable, ReactableInterface, ReplyInterface, Scannable, Sitemapable, SpamReportableContract, SubscribeInterface, Viewable
{
    use HasAuthor;
    use HasContentIssues;

    /** @use HasFactory<DiscussionFactory> */
    use HasFactory;

    use HasLocaleScope;
    use HasPublicId;
    use HasRenderedBody;
    use HasReplies;
    use HasSlug;
    use HasSpamReports;
    use HasSubscribers;
    use HasTags;
    use InteractsWithViews;
    use Reactable;
    use RecordsActivity;
    use Searchable;

    /**
     * @return \Illuminate\Support\Collection<int, self>
     */
    public static function getFeedItems(): \Illuminate\Support\Collection
    {
        return self::with(['user', 'tags', 'replies'])
            ->latest()
            ->limit(50)
            ->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (string) $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'body' => mb_substr(md_to_text($this->body), 0, 5000),
            'tags' => $this->tags->pluck('name')->toArray(),
            'author' => $this->user->name,
            'created_at' => $this->created_at->timestamp,
        ];
    }

    /**
     * @return DiscussionQueryBuilder<self>
     */
    public function newEloquentBuilder($query): DiscussionQueryBuilder
    {
        return new DiscussionQueryBuilder($query);
    }

    public function subject(): string
    {
        return $this->title;
    }

    public function replyAbleSubject(): string
    {
        return $this->title;
    }

    public function getPathUrl(): string
    {
        return route('discussions.show', $this);
    }

    public function excerpt(int $limit = 110): string
    {
        return Str::limit(md_to_text($this->body), $limit);
    }

    public function toFeedItem(): FeedItem
    {
        return FeedItem::create()
            ->id((string) $this->id)
            ->title($this->title)
            ->summary($this->excerpt(250))
            ->updated($this->updated_at)
            ->link(route('discussions.show', $this->slug))
            ->authorName($this->user->name)
            ->category('Discussion');
    }

    public function toSitemapTag(): Url
    {
        return Url::create(route('discussions.show', $this))
            ->setLastModificationDate(Date::create($this->updated_at))
            ->setChangeFrequency(Url::CHANGE_FREQUENCY_YEARLY)
            ->setPriority(0.5);
    }

    public function isPinned(): bool
    {
        return $this->is_pinned;
    }

    public function isLocked(): bool
    {
        return $this->locked;
    }

    public function lockedDiscussion(): void
    {
        $this->update(['locked' => true]);
    }

    public function delete(): ?bool
    {
        $this->removeTags();
        $this->deleteReplies();

        return parent::delete();
    }

    protected function casts(): array
    {
        return [
            'locked' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }
}
