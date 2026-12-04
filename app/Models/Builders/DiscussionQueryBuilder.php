<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Models\Discussion;
use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModel of Discussion
 *
 * @extends Builder<TModel>
 */
final class DiscussionQueryBuilder extends Builder
{
    public function pinned(): static
    {
        return $this->where('is_pinned', true);
    }

    public function notPinned(): static
    {
        return $this->where('is_pinned', false);
    }

    public function recent(): static
    {
        return $this->orderBy('is_pinned', 'desc')->latest();
    }

    public function popular(): static
    {
        return $this->orderBy('reactions_count', 'desc');
    }

    public function active(): static
    {
        return $this->withCount(['replies as recent_replies_count' => function ($query): void {
            $query->where('created_at', '>=', now()->subWeeks(2));
        }])
            ->orderBy('recent_replies_count', 'desc');
    }

    public function noComments(): static
    {
        return $this->whereDoesntHave('replies');
    }
}
