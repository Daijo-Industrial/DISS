<?php

namespace App\Livewire\Admin\Users\Concerns;

use App\Infrastructure\Common\PermissionRegistry;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

trait HasRoleCatalog
{
    /**
     * Build a deduplicated catalog of Spatie roles enriched with their live DB permissions,
     * human-readable descriptions, and affected module names.
     *
     * @return array<int, array{
     *     name: string,
     *     label: string,
     *     description: string,
     *     modules: string[],
     *     permissions: string[],
     *     permissions_by_module: array<string, string[]>,
     *     permission_count: int,
     *     is_cross_module: bool,
     * }>
     */
    public function getRoleCatalogProperty(): array
    {
        $permissionToModule = $this->buildPermissionToModuleMap();

        $roles = Role::query()
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get();

        return $roles->map(function (Role $role) use ($permissionToModule): array {
            $permissions = $role->permissions
                ->pluck('name')
                ->sort()
                ->values()
                ->all();

            $permissionsByModule = [];
            foreach ($permissions as $permission) {
                $module = $permissionToModule[$permission] ?? $this->resolveModuleByPrefix($permission);
                $permissionsByModule[$module][] = $permission;
            }
            ksort($permissionsByModule);

            $modules = array_keys($permissionsByModule);
            $description = trim((string) ($role->description ?? ''));

            return [
                'name' => $role->name,
                'label' => $this->formatRoleLabel($role->name),
                'description' => $description,
                'modules' => $modules,
                'permissions' => $permissions,
                'permissions_by_module' => $permissionsByModule,
                'permission_count' => count($permissions),
                'is_cross_module' => count($modules) > 1,
            ];
        })->values()->all();
    }

    /**
     * Ordered list of unique module names present across the role catalog, for filter chips.
     *
     * @return string[]
     */
    public function getModuleFilterOptionsProperty(): array
    {
        $modules = [];
        foreach ($this->roleCatalog as $role) {
            foreach ($role['modules'] as $module) {
                $modules[$module] = true;
            }
        }

        $names = array_keys($modules);
        sort($names);

        return $names;
    }

    public function getRoleDescription(string $role): string
    {
        $description = Role::query()
            ->where('name', $role)
            ->value('description');

        $description = trim((string) ($description ?? ''));

        return $description !== '' ? $description : $this->formatRoleLabel($role);
    }

    /**
     * Map exact permission names from PermissionRegistry to their module name.
     *
     * @return array<string, string>
     */
    protected function buildPermissionToModuleMap(): array
    {
        $map = [];
        foreach (PermissionRegistry::getModules() as $moduleName => $data) {
            foreach ($data['permissions'] ?? [] as $permission) {
                if (! isset($map[$permission])) {
                    $map[$permission] = $moduleName;
                }
            }
        }

        return $map;
    }

    protected function resolveModuleByPrefix(string $permission): string
    {
        foreach (config('permission_groups.groups', []) as $groupName => $prefixes) {
            foreach ($prefixes as $prefix) {
                if (str_starts_with($permission, $prefix)) {
                    return $groupName;
                }
            }
        }

        return 'Other';
    }

    protected function formatRoleLabel(string $role): string
    {
        return Str::of($role)
            ->replace(['-', '_', '.'], ' ')
            ->title()
            ->toString();
    }
}
