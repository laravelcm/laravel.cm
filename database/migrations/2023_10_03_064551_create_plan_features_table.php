<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Laravelcm\Subscriptions\Models\Plan;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config()->string('laravel-subscriptions.tables.features'), static function (Blueprint $table): void {
            $table->id();

            $table->foreignIdFor(Plan::class);
            $table->json('name');
            $table->string('slug')->unique();
            $table->json('description')->nullable();
            $table->string('value');
            $table->unsignedSmallInteger('resettable_period')->default(0);
            $table->string('resettable_interval')->default('month');
            $table->unsignedMediumInteger('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config()->string('laravel-subscriptions.tables.features'));
    }
};
