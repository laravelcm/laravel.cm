<?php

declare(strict_types=1);

namespace App\Models\Traits;

use App\Models\Reply;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait HasReplies
{
    /**
     * @return Collection<int, Reply>
     */
    public function latestReplies(int $amount = 5): Collection
    {
        return $this->replies()->latest()->limit($amount)->get();
    }

    public function deleteReplies(): void
    {
        foreach ($this->replies()->get() as $reply) {
            $reply->delete();
        }

        $this->unsetRelation('replies');
    }

    public function isConversationOld(): bool
    {
        $sixMonthsAgo = now()->subMonths(6);

        if ($reply = $this->replies()->latest()->first()) {
            /** @var Reply $reply */
            return $reply->created_at->lt($sixMonthsAgo);
        }

        return $this->created_at->lt($sixMonthsAgo);
    }

    /**
     * @return HasOne<Reply, $this>
     */
    public function latestReply(): HasOne
    {
        return $this->hasOne(Reply::class)->latestOfMany();
    }

    /**
     * @return MorphMany<Reply, $this>
     */
    public function replies(): MorphMany
    {
        return $this->morphMany(Reply::class, 'replies', 'replyable_type', 'replyable_id');
    }
}
