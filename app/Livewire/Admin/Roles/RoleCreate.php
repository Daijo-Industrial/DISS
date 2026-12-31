<?php

namespace App\Livewire\Admin\Roles;

use App\Livewire\Admin\Roles\Concerns\HasPermissionMatrix;
use Livewire\Component;
use Spatie\Permission\Models\Role;

class RoleCreate extends Component
{
    use HasPermissionMatrix;

    public string $name = '';
    public ?string $description = null;
    public array $selectedPermissions = [];

    public function mount(): void
    {
        $this->authorize('role.create');
    }

    protected function rules(): array
    {
        return $this->sharedRoleRules();
    }

    public function save(): void
    {
        $this->authorize('role.create');
        $this->validate();

        $selectedPermissions = array_values(array_unique($this->selectedPermissions));

        $role = new Role();
        $role->name = $this->name;
        $role->description = $this->description;
        $role->guard_name = 'web';
        $role->save();

        $role->syncPermissions($selectedPermissions);

        activity('security')
            ->event('created')
            ->causedBy(auth()->user())
            ->performedOn($role)
            ->withProperties([
                'name' => $role->name,
                'description' => $role->description,
                'permissions' => $selectedPermissions,
            ])
            ->log("Created role {$role->name}");

        session()->flash('success', 'Role created successfully.');
        $this->redirectRoute('admin.roles.index');
    }

    public function render()
    {
        return view('livewire.admin.roles.role-create');
    }
}
