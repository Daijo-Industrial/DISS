<?php

namespace App\Livewire\Admin\Roles;

use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Permission\Models\Role;

class RoleIndex extends Component
{
    use WithPagination;

    #[Url(history: true)]
    public string $search = '';

    public int $perPage = 10;

    // Delete Guardrail
    public ?int $roleToDeleteId = null;
    public bool $showDeleteModal = false;

    // Bulk selection
    public array $selectedRows = [];
    public bool $selectAll = false;
    public bool $showBulkDeleteModal = false;

    public function updatedSearch(): void
    {
        $this->resetPage();
        $this->clearSelection();
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
        $this->clearSelection();
    }

    public function updatedPage(): void
    {
        $this->clearSelection();
    }

    private function clearSelection(): void
    {
        $this->selectedRows = [];
        $this->selectAll = false;
    }

    public function confirmDelete(int $roleId): void
    {
        $this->authorize('role.delete');

        $this->roleToDeleteId = Role::findOrFail($roleId)->id;
        $this->showDeleteModal = true;
    }

    public function executeDelete(): void
    {
        if (! $this->roleToDeleteId) {
            return;
        }

        $this->authorize('role.delete');

        $role = Role::find($this->roleToDeleteId);

        if ($role) {
            $roleName = $role->name;
            $role->delete();

            activity('security')
                ->event('deleted')
                ->causedBy(auth()->user())
                ->withProperties(['role_id' => $this->roleToDeleteId, 'role_name' => $roleName])
                ->log("Deleted role {$roleName}");

            $this->dispatch('toast', type: 'success', message: 'Role deleted successfully.');
        }

        $this->selectedRows = array_values(array_diff($this->selectedRows, [(string) $this->roleToDeleteId]));
        $this->showDeleteModal = false;
        $this->roleToDeleteId = null;
    }

    #[Computed]
    public function roleToDelete(): ?Role
    {
        if (! $this->showDeleteModal || ! $this->roleToDeleteId) {
            return null;
        }

        return Role::withCount('users')->find($this->roleToDeleteId);
    }

    #[Computed]
    public function rolesToDelete()
    {
        if (! $this->showBulkDeleteModal || empty($this->selectedRows)) {
            return collect();
        }

        return Role::withCount('users')->whereIn('id', $this->selectedRows)->get();
    }

    #[Computed]
    public function roles()
    {
        return Role::query()
            ->withCount('users', 'permissions')
            ->when($this->search, function ($q) {
                $q->where(function ($sub) {
                    $sub->where('name', 'like', '%' . $this->search . '%')
                        ->orWhere('description', 'like', '%' . $this->search . '%');
                });
            })
            ->orderBy('name')
            ->paginate($this->perPage);
    }

    public function updatedSelectAll($value)
    {
        if ($value) {
            $this->selectedRows = collect($this->roles->items())->pluck('id')->map(fn($id) => (string) $id)->toArray();
        } else {
            $this->selectedRows = [];
        }
    }

    public function confirmBulkDelete(): void
    {
        $this->authorize('role.delete');
        if (empty($this->selectedRows)) return;
        
        $this->showBulkDeleteModal = true;
    }

    public function executeBulkDelete(): void
    {
        $this->authorize('role.delete');
        if (empty($this->selectedRows)) return;

        $roles = Role::whereIn('id', $this->selectedRows)->get();
        
        $deletedCount = 0;
        $deletedIds = [];
        $deletedNames = [];
        foreach ($roles as $role) {
            $deletedIds[] = $role->id;
            $deletedNames[] = $role->name;
            $role->delete();
            $deletedCount++;
        }

        if ($deletedCount > 0) {
            activity('security')
                ->event('deleted')
                ->causedBy(auth()->user())
                ->withProperties(['role_ids' => $deletedIds, 'role_names' => $deletedNames, 'count' => $deletedCount])
                ->log("Bulk deleted {$deletedCount} role(s)");
        }

        $this->showBulkDeleteModal = false;
        $this->clearSelection();

        $this->dispatch('toast', type: 'success', message: "{$deletedCount} roles deleted successfully.");
    }

    public function render()
    {
        return view('livewire.admin.roles.role-index', [
            'roles' => $this->roles,
        ]);
    }
}
