<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected Builder $schema;

    protected string $table;

    public function __construct()
    {
        $connection = config('eloquent-viewable.models.view.connection');

        $this->schema = Schema::connection(is_string($connection) ? $connection : null);

        $this->table = config()->string('eloquent-viewable.models.view.table_name');
    }

    public function up(): void
    {
        $this->schema->create($this->table, function (Blueprint $table): void {
            $table->bigIncrements('id');

            $table->morphs('viewable');
            $table->text('visitor')->nullable();
            $table->string('collection')->nullable();

            $table->timestamp('viewed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists($this->table);
    }
};
