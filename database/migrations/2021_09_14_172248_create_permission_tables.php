<?php

declare(strict_types=1);

use Illuminate\Contracts\Cache\Factory;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        $registrar = resolve(PermissionRegistrar::class);
        $teams = $registrar->teams;
        $pivotRole = $registrar->pivotRole;
        $pivotPermission = $registrar->pivotPermission;
        'permission.table_names'
            |> config(...)
            |> blank(...)
            |> (fn ($x) => throw_if($x, Exception::class, 'Error: config/permission.php not loaded. Run [php artisan config:clear] and try again.'));

        throw_if($teams && blank(config('permission.column_names.team_foreign_key')), Exception::class, 'Error: team_foreign_key on config/permission.php not loaded. Run [php artisan config:clear] and try again.');

        $permissionsTable = config()->string('permission.table_names.permissions');
        $rolesTable = config()->string('permission.table_names.roles');
        $modelMorphKey = config()->string('permission.column_names.model_morph_key');
        $teamForeignKey = $registrar->teamsKey;

        Schema::create($permissionsTable, static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            $table->unique(['name', 'guard_name']);
        });

        Schema::create($rolesTable, static function (Blueprint $table) use ($teams, $teamForeignKey): void {
            $table->bigIncrements('id');

            if ($teams || config('permission.testing')) {
                $table->unsignedBigInteger($teamForeignKey)->nullable();
                $table->index($teamForeignKey, 'roles_team_foreign_key_index');
            }

            $table->string('name');
            $table->string('guard_name');
            $table->timestamps();

            if ($teams || config('permission.testing')) {
                $table->unique([$teamForeignKey, 'name', 'guard_name']);
            } else {
                $table->unique(['name', 'guard_name']);
            }
        });

        Schema::create(config()->string('permission.table_names.model_has_permissions'), static function (Blueprint $table) use ($permissionsTable, $modelMorphKey, $teamForeignKey, $pivotPermission, $teams): void {
            $table->unsignedBigInteger($pivotPermission);

            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type'], 'model_has_permissions_model_id_model_type_index');

            $table->foreign($pivotPermission)
                ->references('id')
                ->on($permissionsTable)
                ->onDelete('cascade');

            if ($teams) {
                $table->unsignedBigInteger($teamForeignKey);
                $table->index($teamForeignKey, 'model_has_permissions_team_foreign_key_index');

                $table->primary(
                    [$teamForeignKey, $pivotPermission, $modelMorphKey, 'model_type'],
                    'model_has_permissions_permission_model_type_primary'
                );
            } else {
                $table->primary(
                    [$pivotPermission, $modelMorphKey, 'model_type'],
                    'model_has_permissions_permission_model_type_primary'
                );
            }
        });

        Schema::create(config()->string('permission.table_names.model_has_roles'), static function (Blueprint $table) use ($rolesTable, $modelMorphKey, $teamForeignKey, $pivotRole, $teams): void {
            $table->unsignedBigInteger($pivotRole);

            $table->string('model_type');
            $table->unsignedBigInteger($modelMorphKey);
            $table->index([$modelMorphKey, 'model_type'], 'model_has_roles_model_id_model_type_index');

            $table->foreign($pivotRole)
                ->references('id')
                ->on($rolesTable)
                ->onDelete('cascade');

            if ($teams) {
                $table->unsignedBigInteger($teamForeignKey);
                $table->index($teamForeignKey, 'model_has_roles_team_foreign_key_index');

                $table->primary(
                    [$teamForeignKey, $pivotRole, $modelMorphKey, 'model_type'],
                    'model_has_roles_role_model_type_primary'
                );
            } else {
                $table->primary(
                    [$pivotRole, $modelMorphKey, 'model_type'],
                    'model_has_roles_role_model_type_primary'
                );
            }
        });

        Schema::create(config()->string('permission.table_names.role_has_permissions'), static function (Blueprint $table) use ($permissionsTable, $rolesTable, $pivotRole, $pivotPermission): void {
            $table->unsignedBigInteger($pivotPermission);
            $table->unsignedBigInteger($pivotRole);

            $table->foreign($pivotPermission)
                ->references('id')
                ->on($permissionsTable)
                ->onDelete('cascade');

            $table->foreign($pivotRole)
                ->references('id')
                ->on($rolesTable)
                ->onDelete('cascade');

            $table->primary([$pivotPermission, $pivotRole], 'role_has_permissions_permission_id_role_id_primary');
        });

        $cacheStore = config()->string('permission.cache.store');

        resolve(Factory::class)
            ->store($cacheStore !== 'default' ? $cacheStore : null)
            ->forget($registrar->cacheKey);
    }

    public function down(): void
    {
        'permission.table_names'
            |> config(...)
            |> blank(...)
            |> (fn ($x) => throw_if($x, Exception::class, 'Error: config/permission.php not found and defaults could not be merged. Please publish the package configuration before proceeding, or drop the tables manually.'));

        Schema::drop(config()->string('permission.table_names.role_has_permissions'));
        Schema::drop(config()->string('permission.table_names.model_has_roles'));
        Schema::drop(config()->string('permission.table_names.model_has_permissions'));
        Schema::drop(config()->string('permission.table_names.roles'));
        Schema::drop(config()->string('permission.table_names.permissions'));
    }
};
