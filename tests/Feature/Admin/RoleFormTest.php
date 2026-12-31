<?php

namespace Tests\Feature\Admin;

use App\Infrastructure\Persistence\Eloquent\Models\User;
use App\Livewire\Admin\Roles\RoleCreate;
use App\Livewire\Admin\Roles\RoleEdit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleFormTest extends TestCase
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

    public function test_role_create_requires_permission_on_mount(): void
    {
        $viewer = User::factory()->create(['email_verified_at' => now()]);
        $viewer->givePermissionTo('role.view-any');

        Livewire::actingAs($viewer)
            ->test(RoleCreate::class)
            ->assertForbidden();
    }

    public function test_role_edit_requires_permission_on_mount(): void
    {
        $viewer = User::factory()->create(['email_verified_at' => now()]);
        $viewer->givePermissionTo('role.view-any');

        $role = Role::findOrCreate('edit-guarded-role', 'web');

        Livewire::actingAs($viewer)
            ->test(RoleEdit::class, ['roleId' => $role->id])
            ->assertForbidden();
    }

    public function test_role_create_validates_description_max_255_and_permission_existence(): void
    {
        Livewire::actingAs($this->superAdmin)
            ->test(RoleCreate::class)
            ->set('name', 'validation-role')
            ->set('description', str_repeat('a', 256))
            ->set('selectedPermissions', ['non-existent.permission'])
            ->call('save')
            ->assertHasErrors(['description', 'selectedPermissions.0']);

        $this->assertDatabaseMissing('roles', ['name' => 'validation-role']);
    }

    public function test_role_create_allows_255_char_description_and_zero_permissions(): void
    {
        $desc = str_repeat('b', 255);

        Livewire::actingAs($this->superAdmin)
            ->test(RoleCreate::class)
            ->set('name', 'empty-perms-role')
            ->set('description', $desc)
            ->set('selectedPermissions', [])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.roles.index'));

        $this->assertDatabaseHas('roles', [
            'name' => 'empty-perms-role',
            'description' => $desc,
        ]);

        $this->assertCount(0, Role::findByName('empty-perms-role', 'web')->permissions);
    }

    public function test_role_edit_validates_description_max_255_and_invalid_permissions(): void
    {
        $role = Role::findOrCreate('edit-validate-role', 'web');

        Livewire::actingAs($this->superAdmin)
            ->test(RoleEdit::class, ['roleId' => $role->id])
            ->set('description', str_repeat('x', 256))
            ->set('selectedPermissions', ['fake.perm'])
            ->call('save')
            ->assertHasErrors(['description', 'selectedPermissions.0']);
    }

    public function test_role_edit_updates_role_and_logs_permission_diff(): void
    {
        $permKeep = Permission::findOrCreate('role.view-any', 'web');
        $permRemove = Permission::findOrCreate('role.delete', 'web');
        $permAdd = Permission::findOrCreate('role.create', 'web');

        $role = Role::findOrCreate('diff-role', 'web');
        $role->description = 'Old description';
        $role->save();
        $role->syncPermissions([$permKeep->name, $permRemove->name]);

        Livewire::actingAs($this->superAdmin)
            ->test(RoleEdit::class, ['roleId' => $role->id])
            ->assertSet('originalPermissions', [$permKeep->name, $permRemove->name])
            ->set('name', 'diff-role-updated')
            ->set('description', 'New description')
            ->set('selectedPermissions', [$permKeep->name, $permAdd->name])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.roles.index'));

        $role->refresh();
        $this->assertSame('diff-role-updated', $role->name);
        $this->assertSame('New description', $role->description);
        $this->assertEqualsCanonicalizing(
            [$permKeep->name, $permAdd->name],
            $role->permissions->pluck('name')->all()
        );

        $log = Activity::query()
            ->where('log_name', 'security')
            ->where('event', 'updated')
            ->where('description', 'Updated role diff-role-updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($log);
        $this->assertSame([$permAdd->name], $log->properties['permissions_added']);
        $this->assertSame([$permRemove->name], $log->properties['permissions_removed']);
    }

    public function test_admin_role_is_editable_and_views_use_shared_matrix(): void
    {
        $adminRole = Role::findOrCreate('admin', 'web');

        $editHtml = Livewire::actingAs($this->superAdmin)
            ->test(RoleEdit::class, ['roleId' => $adminRole->id])
            ->assertSee('Filter permissions...')
            ->assertSee('Select all')
            ->assertDontSee('System Role')
            ->html();

        $this->assertDoesNotMatchRegularExpression('/<input[^>]*id="name"[^>]*\sdisabled(\s|>|=)/', $editHtml);
        $this->assertStringNotContainsString('wire:model.defer', $editHtml);

        $createHtml = Livewire::actingAs($this->superAdmin)
            ->test(RoleCreate::class)
            ->assertSee('Create Role')
            ->assertSee('Filter permissions...')
            ->assertSee('Select all')
            ->html();

        $this->assertStringNotContainsString('wire:model.defer', $createHtml);
    }
}
