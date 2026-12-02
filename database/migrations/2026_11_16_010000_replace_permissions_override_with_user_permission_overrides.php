<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_permission_overrides', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permission_id')
                ->constrained(config('permission.table_names.permissions'))
                ->cascadeOnDelete();
            $table->string('effect', 5);
            $table->primary(['user_id', 'permission_id']);
        });

        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $permissionKey = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $roleKey = $columnNames['role_pivot_key'] ?? 'role_id';
        $modelKey = $columnNames['model_morph_key'] ?? 'model_id';

        DB::table('users')
            ->where('permissions_override', true)
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($tableNames, $permissionKey, $roleKey, $modelKey) {
                foreach ($users as $user) {
                    $directPermissionIds = DB::table($tableNames['model_has_permissions'])
                        ->where('model_type', 'App\\Models\\User')
                        ->where($modelKey, $user->id)
                        ->pluck($permissionKey);

                    $roleIds = DB::table($tableNames['model_has_roles'])
                        ->where('model_type', 'App\\Models\\User')
                        ->where($modelKey, $user->id)
                        ->pluck($roleKey);

                    $inheritedPermissionIds = DB::table($tableNames['role_has_permissions'])
                        ->whereIn($roleKey, $roleIds)
                        ->pluck($permissionKey);

                    $deniedPermissionIds = $inheritedPermissionIds->diff($directPermissionIds);

                    foreach ($deniedPermissionIds as $permissionId) {
                        DB::table('user_permission_overrides')->insert([
                            'user_id' => $user->id,
                            'permission_id' => $permissionId,
                            'effect' => 'deny',
                        ]);
                    }
                }
            });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('permissions_override');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('permissions_override')->default(false);
        });

        Schema::dropIfExists('user_permission_overrides');
    }
};
