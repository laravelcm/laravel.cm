<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Collection;

interface ReactableInterface
{
    public function reactions(): MorphToMany;

    public function getReactionsSummary(): Collection;

    public function reacted(?User $responder = null): bool;
}
