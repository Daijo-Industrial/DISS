<?php

namespace Tests\Feature;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_is_super_admin_cannot_be_mass_assigned(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'regular@example.com',
            'password' => bcrypt('password'),
            'is_super_admin' => true,
        ]);

        $this->assertFalse($user->fresh()->isSuperAdmin());

        $user->fill(['is_super_admin' => true])->save();

        $this->assertFalse($user->fresh()->isSuperAdmin());
    }

    public function test_gate_before_grants_all_abilities_to_super_admin(): void
    {
        $regular = User::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('some.arbitrary.permission'));
        $this->assertFalse(Gate::forUser($regular)->allows('some.arbitrary.permission'));
    }

    public function test_super_admin_middleware_allows_only_super_admins(): void
    {
        Route::middleware(['web', 'super_admin'])->get('/_test/super-admin-only', fn () => response('ok'));

        $regular = User::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $this->actingAs($regular)->get('/_test/super-admin-only')->assertForbidden();
        $this->actingAs($superAdmin)->get('/_test/super-admin-only')->assertOk()->assertSee('ok');
    }

    public function test_scope_super_admins_returns_only_flagged_users(): void
    {
        User::factory()->count(2)->create();
        $superAdmin = User::factory()->superAdmin()->create();

        $results = User::superAdmins()->pluck('id')->all();

        $this->assertSame([$superAdmin->id], $results);
    }

    public function test_migration_moves_role_holders_and_is_reversible(): void
    {
        $migration = require database_path('migrations/2026_12_29_132000_add_is_super_admin_to_users_table.php');

        // Start from pre-migration state by calling down()
        $user = User::factory()->superAdmin()->create();
        $migration->down();

        $this->assertTrue(Role::where('name', 'super-admin')->exists());
        $this->assertTrue($user->fresh()->hasRole('super-admin'));

        // Re-apply migration up()
        $migration->up();

        $this->assertFalse(Role::where('name', 'super-admin')->exists());
        $this->assertTrue($user->fresh()->isSuperAdmin());
    }
}
