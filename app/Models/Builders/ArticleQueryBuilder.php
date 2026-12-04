<?php

declare(strict_types=1);

namespace App\Models\Builders;

use App\Models\Article;
use Illuminate\Database\Eloquent\Builder;

/**
 * @template TModel of Article
 *
 * @extends Builder<TModel>
 */
final class ArticleQueryBuilder extends Builder
{
    public function submitted(): static
    {
        return $this->whereNotNull('submitted_at');
    }

    public function approved(): static
    {
        return $this->whereNotNull('approved_at');
    }

    public function notApproved(): static
    {
        return $this->whereNull('approved_at');
    }

    public function published(): static
    {
        return $this->whereDate('published_at', '<=', now())
            ->submitted()
            ->approved();
    }

    public function notPublished(): static
    {
        return $this->where(function (Builder $query): void {
            $query->whereNull('submitted_at')
                ->orWhereNull('approved_at')
                ->orWhereNull('published_at')
                ->orWhereNotNull('declined_at');
        });
    }

    public function pinned(): static
    {
        return $this->where('is_pinned', true);
    }

    public function notPinned(): static
    {
        return $this->where('is_pinned', false);
    }

    public function shared(): static
    {
        return $this->whereNotNull('shared_at');
    }

    public function notShared(): static
    {
        return $this->whereNull('shared_at');
    }

    public function declined(): static
    {
        return $this->whereNotNull('declined_at');
    }

    public function sponsored(): static
    {
        return $this->whereNotNull('sponsored_at');
    }

    public function activelySponsored(): static
    {
        return $this->where('is_sponsored', true);
    }

    public function sponsoredFirst(): static
    {
        return $this->orderByDesc('is_sponsored');
    }

    public function notDeclined(): static
    {
        return $this->whereNull('declined_at');
    }

    public function awaitingApproval(): static
    {
        return $this->submitted()
            ->notApproved()
            ->notDeclined();
    }

    public function recent(): static
    {
        return $this->latest('published_at')->latest();
    }

    public function popular(): static
    {
        return $this->withCount('reactions')
            ->orderBy('reactions_count', 'desc')
            ->latest('published_at');
    }

    public function trending(): static
    {
        return $this->withCount(['reactions' => function (Builder $query): void {
            $query->where('created_at', '>=', now()->subWeek());
        }])
            ->orderBy('reactions_count', 'desc')
            ->latest('published_at');
    }
}
