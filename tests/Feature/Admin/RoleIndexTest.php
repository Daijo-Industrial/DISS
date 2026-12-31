<?php

namespace Tests\Feature\Admin;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\Admin\Roles\RoleEdit;
use App\Livewire\Admin\Roles\RoleIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleIndexTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('role.view-any', 'web');
        Permission::findOrCreate('role.create', 'web');
        Permission::findOrCreate('role.update', 'web');
        Permission::findOrCreate('role.delete', 'web');

        $this->superAdmin = User::factory()->superAdmin()->create([
            'email_verified_at' => now(),
        ]);
    }

    public function test_roles_index_page_renders_successfully(): void
    {
        $role = Role::findOrCreate('aaa-role-index-sample', 'web');
        $role->description = 'Handles POs';
        $role->save();

        $this->assertDatabaseHas('roles', [
            'name' => 'aaa-role-index-sample',
            'description' => 'Handles POs',
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Roles')
            ->assertSee('aaa-role-index-sample')
            ->assertSee('Handles POs');
    }

    public function test_search_filters_by_name_and_description(): void
    {
        $alpha = Role::findOrCreate('search-alpha', 'web');
        $alpha->description = 'Handles purchasing';
        $alpha->save();

        $beta = Role::findOrCreate('search-beta', 'web');
        $beta->description = 'Reviews finance reports';
        $beta->save();

        Livewire::actingAs($this->superAdmin)
            ->test(RoleIndex::class)
            ->set('search', 'search-alpha')
            ->assertSee('search-alpha')
            ->assertDontSee('search-beta')
            ->set('search', 'finance reports')
            ->assertSee('search-beta')
            ->assertDontSee('search-alpha');
    }

    public function test_admin_role_is_not_special_cased_as_system_role(): void
    {
        $adminRole = Role::findOrCreate('admin', 'web');

        Livewire::actingAs($this->superAdmin)
            ->test(RoleIndex::class)
            ->set('search', 'admin')
            ->assertSee('admin')
            ->assertDontSee('System')
            ->assertSee('title="Delete Role"', escape: false);

        $editHtml = Livewire::actingAs($this->superAdmin)
            ->test(RoleEdit::class, ['roleId' => $adminRole->id])
            ->assertDontSee('System Role')
            ->html();

        $this->assertDoesNotMatchRegularExpression('/<input[^>]*id="name"[^>]*\sdisabled(\s|>|=)/', $editHtml);
    }

    public function test_single_delete_removes_role_and_clears_it_from_selection(): void
    {
        $role = Role::create(['name' => 'temporary-role', 'guard_name' => 'web']);

        Livewire::actingAs($this->superAdmin)
            ->test(RoleIndex::class)
            ->set('selectedRows', [(string) $role->id])
            ->call('confirmDelete', $role->id)
            ->assertSet('showDeleteModal', true)
            ->assertSee('Delete Role: temporary-role')
            ->call('executeDelete')
            ->assertSet('showDeleteModal', false)
            ->assertSet('roleToDeleteId', null)
            ->assertSet('selectedRows', [])
            ->assertDispatched('toast');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'security',
            'event' => 'deleted',
            'description' => 'Deleted role temporary-role',
        ]);
    }

    public function test_bulk_delete_removes_selected_roles_and_logs_activity(): void
    {
        $roleA = Role::create(['name' => 'bulk-a', 'guard_name' => 'web']);
        $roleB = Role::create(['name' => 'bulk-b', 'guard_name' => 'web']);

        Livewire::actingAs($this->superAdmin)
            ->test(RoleIndex::class)
            ->set('selectedRows', [(string) $roleA->id, (string) $roleB->id])
            ->call('confirmBulkDelete')
            ->assertSet('showBulkDeleteModal', true)
            ->call('executeBulkDelete')
            ->assertSet('showBulkDeleteModal', false)
            ->assertSet('selectedRows', [])
            ->assertSet('selectAll', false)
            ->assertDispatched('toast');

        $this->assertDatabaseMissing('roles', ['id' => $roleA->id]);
        $this->assertDatabaseMissing('roles', ['id' => $roleB->id]);
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'security',
            'event' => 'deleted',
            'description' => 'Bulk deleted 2 role(s)',
        ]);
    }

    public function test_viewer_without_delete_permission_cannot_see_or_trigger_delete(): void
    {
        $viewer = User::factory()->create(['email_verified_at' => now()]);
        $viewer->givePermissionTo('role.view-any');

        $role = Role::create(['name' => 'protected-view', 'guard_name' => 'web']);

        Livewire::actingAs($viewer)
            ->test(RoleIndex::class)
            ->assertSee('protected-view')
            ->assertDontSee('type="checkbox"', escape: false)
            ->assertDontSee('title="Delete Role"', escape: false)
            ->call('confirmDelete', $role->id)
            ->assertForbidden();

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }
}
