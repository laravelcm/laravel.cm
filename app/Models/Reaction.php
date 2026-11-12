<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ReactionFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Unguarded]
final class Reaction extends Model
{
    /** @use HasFactory<ReactionFactory> */
    use HasFactory;

    public static function createFromName(string $name): self
    {
        return self::query()->create(['name' => $name]);
    }

    public function getResponder(): mixed
    {
        $responderType = $this->getOriginal('pivot_responder_type');

        if (is_string($responderType) && is_subclass_of($responderType, Model::class)) {
            return $responderType::query()->find($this->getOriginal('pivot_responder_id'));
        }

        return null;
    }
}
