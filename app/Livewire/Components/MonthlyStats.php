<?php

declare(strict_types=1);

namespace App\Livewire\Components;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

final class MonthlyStats extends Component
{
    #[Locked]
    public User $user;

    /** @var class-string<Model> */
    #[Locked]
    public string $modelClass;

    #[Locked]
    public string $dateColumn = 'created_at';

    public string $title;

    public string $icon;

    #[Locked]
    public ?string $whereNotNullColumn = null;

    /** @var array<string, int>|null */
    private ?array $monthlyCounts = null;

    #[Computed]
    public function count(): int
    {
        return array_sum($this->monthlyCounts());
    }

    #[Computed]
    public function percentChange(): float
    {
        $currentMonth = $this->countForMonthsAgo(0);
        $lastMonth = $this->countForMonthsAgo(1);

        if ($lastMonth === 0) {
            return $currentMonth > 0 ? 100.0 : 0.0;
        }

        return round((($currentMonth - $lastMonth) / $lastMonth) * 100, 1);
    }

    /**
     * @return list<int>
     */
    #[Computed]
    public function sparklineData(): array
    {
        return array_map($this->countForMonthsAgo(...), range(8, 0));
    }

    public function render(): View
    {
        return view('livewire.components.monthly-stats');
    }

    private function countForMonthsAgo(int $months): int
    {
        return $this->monthlyCounts()[Date::now()->startOfMonth()->subMonths($months)->format('Y-m')] ?? 0;
    }

    /**
     * @return array<string, int>
     */
    private function monthlyCounts(): array
    {
        return $this->monthlyCounts ??= $this->modelClass::query()
            ->where('user_id', $this->user->id)
            ->when($this->whereNotNullColumn, fn (Builder $query, string $column) => $query->whereNotNull($column))
            ->toBase()
            ->selectRaw($this->monthExpression().' as month, count(*) as total')
            ->groupByRaw($this->monthExpression())
            ->pluck('total', 'month')
            ->map(fn (mixed $total): int => is_numeric($total) ? (int) $total : 0)
            ->all();
    }

    /**
     * @return literal-string
     */
    private function monthExpression(): string
    {
        return match ($this->dateColumn) {
            'published_at' => "to_char(published_at, 'YYYY-MM')",
            default => "to_char(created_at, 'YYYY-MM')",
        };
    }
}
