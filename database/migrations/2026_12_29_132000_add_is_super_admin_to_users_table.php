<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'is_super_admin')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_super_admin')->default(false)->index()->after('is_active');
            });
        }

        // Migrate existing 'super-admin' role holders to the dedicated column and remove the role
        $role = DB::table('roles')
            ->where('name', 'super-admin')
            ->where('guard_name', 'web')
            ->first();

        if ($role) {
            $userMorphTypes = [
                \App\Infrastructure\Persistence\Eloquent\Models\User::class,
                \App\Models\User::class,
            ];

            $userIds = DB::table('model_has_roles')
                ->where('role_id', $role->id)
                ->whereIn('model_type', $userMorphTypes)
                ->pluck('model_id')
                ->unique()
                ->values()
                ->all();

            if (! empty($userIds)) {
                DB::table('users')
                    ->whereIn('id', $userIds)
                    ->update(['is_super_admin' => true]);
            }

            DB::table('model_has_roles')->where('role_id', $role->id)->delete();
            DB::table('role_has_permissions')->where('role_id', $role->id)->delete();
            DB::table('roles')->where('id', $role->id)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $roleId = DB::table('roles')
            ->where('name', 'super-admin')
            ->where('guard_name', 'web')
            ->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => 'super-admin',
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasColumn('users', 'is_super_admin')) {
            $superAdminIds = DB::table('users')
                ->where('is_super_admin', true)
                ->pluck('id')
                ->all();

            $morphType = \App\Infrastructure\Persistence\Eloquent\Models\User::class;

            foreach ($superAdminIds as $userId) {
                DB::table('model_has_roles')->updateOrInsert([
                    'role_id' => $roleId,
                    'model_type' => $morphType,
                    'model_id' => $userId,
                ]);
            }

            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['is_super_admin']);
                $table->dropColumn('is_super_admin');
            });
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
