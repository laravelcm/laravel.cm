<?php

declare(strict_types=1);

namespace Laravelcm\Gamify;

use App\Models\User;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Laravelcm\Gamify\Exceptions\InvalidPayeeModelException;
use Laravelcm\Gamify\Exceptions\PointsNotDefinedException;
use Laravelcm\Gamify\Exceptions\PointSubjectNotSetException;
use Laravelcm\Gamify\Models\Reputation;
use Throwable;

/**
 * @property-read Authenticatable|string|null $payer
 */
abstract class PointType
{
    public ?string $payee = null;

    public ?string $name = null;

    public ?int $points = null;

    protected ?Model $subject = null;

    public function qualifier(): bool
    {
        return true;
    }

    /**
     * @throws PointSubjectNotSetException|Throwable
     */
    public function payee(): ?User
    {
        if (blank($this->payee)) {
            return null;
        }

        return $this->getSubject()->{$this->payee};
    }

    /**
     * @throws PointSubjectNotSetException|Throwable
     */
    public function getSubject(): Model
    {
        throw_if(blank($this->subject), PointSubjectNotSetException::class);

        return $this->subject;
    }

    public function getName(): string
    {
        return filled($this->name)
            ? $this->name
            : class_basename(static::class);
    }

    /**
     * @throws PointsNotDefinedException|Throwable
     */
    public function getPoints(): int
    {
        throw_if(blank($this->points), PointsNotDefinedException::class);

        return $this->points;
    }

    public function setSubject(Model $subject): void
    {
        $this->subject = $subject;
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException|Throwable
     */
    public function reputationExists(): bool
    {
        return $this->reputationQuery()->exists();
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException|Throwable
     */
    public function firstReputation(): Reputation
    {
        /** @var Reputation */
        return $this->reputationQuery()->first();
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException
     * @throws PointsNotDefinedException|Throwable
     */
    public function storeReputation(array $meta): Reputation
    {
        /** @var Reputation */
        return $this->payeeReputations()->create([
            'payee_id' => $this->payee()?->id,
            'subject_type' => $this->getSubject()->getMorphClass(),
            'subject_id' => $this->getSubject()->getKey(),
            'name' => $this->getName(),
            'meta' => json_encode($meta),
            'point' => $this->getPoints(),
        ]);
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException|Throwable
     */
    public function reputationQuery(): HasMany
    {
        return $this->payeeReputations()->where([
            ['payee_id', $this->payee()?->id],
            ['subject_type', $this->getSubject()->getMorphClass()],
            ['subject_id', $this->getSubject()->getKey()],
            ['name', $this->getName()],
        ]);
    }

    /**
     * @throws InvalidPayeeModelException
     * @throws PointSubjectNotSetException|Throwable
     */
    protected function payeeReputations(): HasMany
    {
        $model = $this->payee();

        throw_unless($model instanceof Authenticatable, InvalidPayeeModelException::class);

        return $model->reputations();
    }
}
