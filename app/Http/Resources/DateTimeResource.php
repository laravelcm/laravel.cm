<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CarbonInterface
 */
final class DateTimeResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'human' => $this->diffForHumans(),
            'dateTime' => $this->toDateTimeString(),
        ];
    }
}
