<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tokens written before the encrypted cast was honoured are plain text. An encrypted
     * payload is base64 JSON starting with {"iv", hence the eyJpdiI6 prefix.
     */
    public function up(): void
    {
        DB::table('social_accounts')
            ->whereNotNull('token')
            ->whereNotLike('token', 'eyJpdiI6%')
            ->update(['token' => null]);
    }
};
