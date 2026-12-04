<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const array INDEXED_COLUMNS = [
        'articles' => ['user_id'],
        'threads' => ['user_id'],
        'discussions' => ['user_id'],
        'replies' => ['user_id'],
        'taggables' => ['tag_id'],
        'reactables' => ['reaction_id'],
        'channel_thread' => ['thread_id', 'channel_id'],
    ];

    public function up(): void
    {
        foreach (self::INDEXED_COLUMNS as $tableName => $columns) {
            Schema::table($tableName, static function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    $table->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXED_COLUMNS as $tableName => $columns) {
            Schema::table($tableName, static function (Blueprint $table) use ($columns): void {
                foreach ($columns as $column) {
                    $table->dropIndex([$column]);
                }
            });
        }
    }
};
