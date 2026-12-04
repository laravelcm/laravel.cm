<?php

declare(strict_types=1);

namespace Laravelcm\Gamify\Traits;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Number;
use Laravelcm\Gamify\Exceptions\InvalidPayeeModelException;
use Laravelcm\Gamify\Exceptions\PointsNotDefinedException;
use Laravelcm\Gamify\Exceptions\PointSubjectNotSetException;
use Laravelcm\Gamify\Models\Reputation;
use Laravelcm\Gamify\PointType;
use Throwable;

/**
 * @property-read Collection<int, Reputation> $reputations
 * @property-read int|null $reputations_count
 */
trait HasReputations
{
    public function givePoint(PointType $pointType): bool
    {
        if (! $pointType->qualifier()) {
            return false;
        }

        if ($this->storeReputation($pointType)) {
            $pointType->payee()?->addPoint($pointType->getPoints());

            return true;
        }

        return false;
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException
     * @throws Throwable
     */
    public function undoPoint(PointType $pointType): bool
    {
        if (! $pointType->reputationExists()) {
            return true;
        }

        $reputation = $pointType->firstReputation();
        $reputation->undo();

        return true;
    }

    /**
     * @return HasMany<Reputation, $this>
     */
    public function reputations(): HasMany
    {
        return $this->hasMany(Reputation::class, 'payee_id');
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException
     * @throws PointsNotDefinedException
     */
    public function storeReputation(PointType $pointType, array $meta = []): bool
    {
        if (! $this->isDuplicatePointAllowed($pointType) && $pointType->reputationExists()) {
            return false;
        }

        $pointType->storeReputation($meta);

        return true;
    }

    public function addPoint(int $point = 1): static
    {
        $this->increment($this->getReputationField(), $point);

        return $this;
    }

    public function reducePoint(int $point = 1): static
    {
        $this->decrement($this->getReputationField(), $point);

        return $this;
    }

    public function resetPoint(): static
    {
        $this->forceFill([$this->getReputationField() => 0])->save();

        return $this;
    }

    public function getPoints(bool $formatted = false): int|string
    {
        $point = $this->{$this->getReputationField()};

        return $formatted ? (string) Number::abbreviate($point) : (int) $point;
    }

    protected function getReputationField(): string
    {
        return property_exists($this, 'reputationColumn')
            ? $this->reputationColumn
            : 'reputation';
    }

    protected function isDuplicatePointAllowed(PointType $pointType): bool
    {
        return property_exists($pointType, 'allowDuplicates')
            ? $pointType->allowDuplicates
            : config('gamify.allow_reputation_duplicate', true);
    }
}
