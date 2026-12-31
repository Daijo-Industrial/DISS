<?php

namespace Tests\Feature\Admin;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\Admin\Roles\RoleEdit;
use App\Livewire\Admin\Users\UserCreate;
use App\Livewire\Admin\Users\UserEdit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserRolePickerTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('user.view', 'web');
        Permission::findOrCreate('user.create', 'web');
        Permission::findOrCreate('user.update', 'web');

        $this->admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $this->admin->forceFill(['is_super_admin' => true])->save();
    }

    public function test_role_catalog_deduplicates_roles_and_marks_cross_module_access_from_live_db(): void
    {
        Permission::findOrCreate('pr.view', 'web');
        Permission::findOrCreate('overtime.view', 'web');
        Permission::findOrCreate('fleet.view', 'web');

        $multiModuleRole = Role::findOrCreate('department-head', 'web');
        $multiModuleRole->syncPermissions(['pr.view', 'overtime.view']);

        $singleModuleRole = Role::findOrCreate('fleet-only', 'web');
        $singleModuleRole->syncPermissions(['fleet.view']);

        $component = Livewire::actingAs($this->admin)->test(UserCreate::class);
        $catalog = collect($component->get('roleCatalog'));

        $this->assertCount(1, $catalog->where('name', 'department-head'));

        $deptHead = $catalog->firstWhere('name', 'department-head');
        $this->assertTrue($deptHead['is_cross_module']);
        $this->assertEqualsCanonicalizing(['Overtime', 'Purchase Request'], $deptHead['modules']);
        $this->assertEqualsCanonicalizing(['overtime.view', 'pr.view'], $deptHead['permissions']);
        $this->assertSame(2, $deptHead['permission_count']);

        $fleetOnly = $catalog->firstWhere('name', 'fleet-only');
        $this->assertFalse($fleetOnly['is_cross_module']);
        $this->assertSame(['Fleet Management'], $fleetOnly['modules']);
    }

    public function test_user_create_renders_role_picker_and_saves_multiple_roles(): void
    {
        Permission::findOrCreate('pr.view', 'web');
        Permission::findOrCreate('overtime.view', 'web');

        $deptHead = Role::findOrCreate('department-head', 'web');
        $deptHead->syncPermissions(['pr.view', 'overtime.view']);
        Role::findOrCreate('staff', 'web');

        Livewire::actingAs($this->admin)
            ->test(UserCreate::class)
            ->assertSee('2 modules')
            ->assertSee('Department Head')
            ->set('name', 'New Manager')
            ->set('email', 'new.manager@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('selectedRoles', ['department-head', 'staff'])
            ->call('save')
            ->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'new.manager@example.com')->firstOrFail();
        $this->assertEqualsCanonicalizing(['department-head', 'staff'], $created->getRoleNames()->all());
    }

    public function test_user_create_allows_zero_roles_and_no_employee(): void
    {
        Role::findOrCreate('staff', 'web');

        Livewire::actingAs($this->admin)
            ->test(UserCreate::class)
            ->set('name', 'System Bot')
            ->set('email', 'bot@example.com')
            ->set('password', 'password123')
            ->set('password_confirmation', 'password123')
            ->set('selectedRoles', [])
            ->call('save')
            ->assertRedirect(route('admin.users.index'));

        $created = User::where('email', 'bot@example.com')->firstOrFail();
        $this->assertNull($created->employee_id);
        $this->assertSame([], $created->getRoleNames()->all());
    }

    public function test_user_edit_tracks_original_roles_logs_changes_and_preserves_direct_permission_revocation(): void
    {
        $legacyPerm = Permission::findOrCreate('legacy.export', 'web');
        $keptPerm = Permission::findOrCreate('legacy.view', 'web');

        $staff = Role::findOrCreate('staff', 'web');
        $manager = Role::findOrCreate('manager', 'web');

        $user = User::factory()->create();
        $user->assignRole($staff);
        $user->givePermissionTo([$legacyPerm, $keptPerm]);

        $component = Livewire::actingAs($this->admin)
            ->test(UserEdit::class, ['userId' => $user->id])
            ->set('tab', 'roles')
            ->assertSet('originalRoles', ['staff'])
            ->assertSee('Legacy Direct Permissions Assigned')
            ->set('selectedRoles', ['manager'])
            ->set('selectedDirectPermissions', ['legacy.view'])
            ->call('saveRoles')
            ->assertSet('originalRoles', ['manager'])
            ->assertSet('originalDirectPermissions', ['legacy.view']);

        $user->refresh();
        $this->assertSame(['manager'], $user->getRoleNames()->all());
        $this->assertSame(['legacy.view'], $user->getDirectPermissions()->pluck('name')->all());

        $log = Activity::query()
            ->where('log_name', 'security')
            ->where('subject_id', (string) $user->id)
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame(['manager'], $log->properties['roles_added']);
        $this->assertSame(['staff'], $log->properties['roles_removed']);
        $this->assertSame(['legacy.export'], $log->properties['direct_permissions_removed']);
    }

    public function test_role_description_reads_from_database_and_reflects_role_edit_changes(): void
    {
        Permission::findOrCreate('role.update', 'web');

        $role = Role::findOrCreate('staff', 'web');
        $role->description = 'Initial DB description';
        $role->save();

        Livewire::actingAs($this->admin)
            ->test(RoleEdit::class, ['roleId' => $role->id])
            ->set('description', 'Updated via RoleEdit screen')
            ->call('save')
            ->assertHasNoErrors();

        $component = Livewire::actingAs($this->admin)->test(UserCreate::class);
        $catalog = collect($component->get('roleCatalog'));
        $staff = $catalog->firstWhere('name', 'staff');

        $this->assertSame('Updated via RoleEdit screen', $staff['description']);
    }
}
