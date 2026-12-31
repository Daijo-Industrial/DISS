<?php

namespace App\Livewire\Admin\Roles\Concerns;

use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Spatie\Permission\Models\Permission;

trait HasPermissionMatrix
{
    /**
     * Group all web-guard permissions according to config('permission_groups.groups')
     * into a JSON-serializable structure for the Alpine permission matrix component.
     *
     * @return array<int, array{label: string, permissions: array<int, array{name: string, actionLabel: string}>}>
     */
    #[Computed]
    public function permissionGroups(): array
    {
        $all = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get();

        $groups = [];
        $used = [];

        foreach (config('permission_groups.groups', []) as $label => $prefixes) {
            $prefixes = (array) $prefixes;
            $matched = $all->filter(
                fn (Permission $permission) => collect($prefixes)->contains(
                    fn (string $prefix) => str_starts_with($permission->name, $prefix)
                )
            );

            if ($matched->isNotEmpty()) {
                $groups[] = [
                    'label' => $label,
                    'permissions' => $this->formatPermissions($matched->values()->all()),
                ];
                $used = array_merge($used, $matched->pluck('name')->all());
            }
        }

        $other = $all->whereNotIn('name', $used);
        if ($other->isNotEmpty()) {
            $groups[] = [
                'label' => 'Other',
                'permissions' => $this->formatPermissions($other->values()->all()),
            ];
        }

        return $groups;
    }

    /**
     * @param  array<int, Permission>  $permissions
     * @return array<int, array{name: string, actionLabel: string}>
     */
    private function formatPermissions(array $permissions): array
    {
        return array_map(function (Permission $permission) {
            $parts = explode('.', $permission->name, 2);
            $action = $parts[1] ?? $permission->name;

            return [
                'name' => $permission->name,
                'actionLabel' => ucwords(str_replace('-', ' ', $action)),
            ];
        }, $permissions);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function sharedRoleRules(?int $ignoreRoleId = null): array
    {
        $uniqueNameRule = Rule::unique('roles', 'name')->where('guard_name', 'web');
        if ($ignoreRoleId !== null) {
            $uniqueNameRule->ignore($ignoreRoleId);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueNameRule],
            'description' => ['nullable', 'string', 'max:255'],
            'selectedPermissions' => ['array'],
            'selectedPermissions.*' => [
                'string',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ];
    }
}
