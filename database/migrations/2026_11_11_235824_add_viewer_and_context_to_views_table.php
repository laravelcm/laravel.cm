<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('views', static function (Blueprint $table): void {
            $table->nullableMorphs('viewer');
            $table->json('context')->nullable();
            $table->index(['viewable_type', 'viewable_id', 'viewed_at'], 'views_viewable_viewed_at_index');
            $table->index('viewed_at', 'views_viewed_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('views', static function (Blueprint $table): void {
            $table->dropIndex('views_viewable_viewed_at_index');
            $table->dropIndex('views_viewed_at_index');
            $table->dropMorphs('viewer');
            $table->dropColumn('context');
        });
    }
};
