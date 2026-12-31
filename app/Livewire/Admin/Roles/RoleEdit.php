<?php

namespace App\Livewire\Admin\Roles;

use App\Livewire\Admin\Roles\Concerns\HasPermissionMatrix;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RoleEdit extends Component
{
    use HasPermissionMatrix;

    public int $editingRoleId;
    public string $name = '';
    public ?string $description = null;
    public array $selectedPermissions = [];
    public array $originalPermissions = [];

    public function mount(int $roleId): void
    {
        $this->authorize('role.update');

        $role = Role::with('permissions')->findOrFail($roleId);
        $this->editingRoleId = $role->id;
        $this->name = $role->name;
        $this->description = $role->description ?? null;
        $this->selectedPermissions = $role->permissions->pluck('name')->values()->toArray();
        $this->originalPermissions = $this->selectedPermissions;
    }

    protected function rules(): array
    {
        return $this->sharedRoleRules($this->editingRoleId);
    }

    public function save(): void
    {
        $this->authorize('role.update');
        $this->validate();

        $role = Role::with('permissions')->findOrFail($this->editingRoleId);
        $oldName = $role->name;
        $oldDescription = $role->description;
        $oldPermissions = $role->permissions->pluck('name')->values()->toArray();

        $newPermissions = array_values(array_unique($this->selectedPermissions));

        $role->name = $this->name;
        $role->description = $this->description;
        $role->save();

        $role->syncPermissions($newPermissions);

        $addedPermissions = array_values(array_diff($newPermissions, $oldPermissions));
        $removedPermissions = array_values(array_diff($oldPermissions, $newPermissions));

        if ($oldName !== $role->name || $oldDescription !== $role->description || ! empty($addedPermissions) || ! empty($removedPermissions)) {
            activity('security')
                ->event('updated')
                ->causedBy(auth()->user())
                ->performedOn($role)
                ->withProperties([
                    'old' => [
                        'name' => $oldName,
                        'description' => $oldDescription,
                    ],
                    'attributes' => [
                        'name' => $role->name,
                        'description' => $role->description,
                    ],
                    'permissions_added' => $addedPermissions,
                    'permissions_removed' => $removedPermissions,
                ])
                ->log("Updated role {$role->name}");
        }

        session()->flash('success', 'Role updated successfully.');
        $this->redirectRoute('admin.roles.index');
    }

    public function render()
    {
        return view('livewire.admin.roles.role-edit');
    }
}
