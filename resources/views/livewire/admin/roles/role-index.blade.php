<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Roles" :subtitle="number_format($roles->total()) . ' roles defined'">
        <x-slot:actions>
            @can('role.create')
                <a href="{{ route('admin.roles.create') }}"
                    class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors">
                    <i class="bi bi-plus-lg text-xs"></i>
                    New Role
                </a>
            @endcan
        </x-slot:actions>
    </x-console.page-header>

    {{-- Integrated Data Table Card --}}
    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden">
        {{-- Toolbar --}}
        <div class="p-3 border-b border-slate-200 bg-slate-50/70 flex flex-col sm:flex-row gap-3 justify-between items-center">
            <div class="relative w-full sm:w-80">
                <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" wire:model.live.debounce.500ms="search"
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                    placeholder="Search roles...">
            </div>
            <select wire:model.live="perPage"
                class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                <option value="10">10 / page</option>
                <option value="25">25 / page</option>
                <option value="50">50 / page</option>
                <option value="100">100 / page</option>
            </select>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-[13px] whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2.5 w-10 text-center">
                            <input type="checkbox" wire:model.live="selectAll" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="px-3 py-2.5">Role</th>
                        <th class="px-3 py-2.5">Description</th>
                        <th class="px-3 py-2.5 text-right">Users</th>
                        <th class="px-3 py-2.5 text-right">Permissions</th>
                        <th class="px-3 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($roles as $role)
                        <tr class="hover:bg-slate-50/80 transition-colors" wire:key="role-row-{{ $role->id }}">
                            <td class="px-3 py-2.5 text-center">
                                @if($role->name !== 'super-admin')
                                    <input type="checkbox" wire:model.live="selectedRows" value="{{ $role->id }}" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                @else
                                    <input type="checkbox" disabled class="h-3.5 w-3.5 rounded border-slate-300 text-slate-300" title="System roles cannot be bulk modified">
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-medium text-slate-900">{{ $role->name }}</span>
                                    @if (in_array($role->name, ['super-admin', 'admin']))
                                        <span class="inline-flex items-center rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-medium text-indigo-700 border border-indigo-200">
                                            System
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="max-w-[320px] truncate text-xs text-slate-500" title="{{ $role->description }}">
                                    {{ $role->description ?? '—' }}
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-right font-mono text-xs text-slate-700 tabular-nums">
                                {{ number_format($role->users_count) }}
                            </td>
                            <td class="px-3 py-2.5 text-right font-mono text-xs tabular-nums">
                                @if($role->name === 'super-admin')
                                    <span class="text-indigo-700 font-medium">All</span>
                                @else
                                    <span class="text-slate-700">{{ number_format($role->permissions_count) }}</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right space-x-0.5">
                                @can('role.update')
                                    <a href="{{ route('admin.roles.edit', $role->id) }}" class="p-1.5 rounded-md text-slate-400 hover:bg-slate-100 hover:text-indigo-600 transition-colors inline-block" title="Edit Role">
                                        <i class="bi bi-pencil text-xs"></i>
                                    </a>
                                @endcan
                                @if (!in_array($role->name, ['super-admin', 'admin']))
                                    @can('role.delete')
                                        <button type="button" wire:click="confirmDelete({{ $role->id }})" class="p-1.5 rounded-md text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors" title="Delete Role">
                                            <i class="bi bi-trash text-xs"></i>
                                        </button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-xs text-slate-500">
                                No roles found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bulk Actions Footer --}}
        @if(count($selectedRows) > 0)
            <div class="bg-rose-50 border-t border-rose-200 px-3.5 py-2.5 flex items-center justify-between">
                <span class="text-xs font-medium text-rose-800 tabular-nums">{{ count($selectedRows) }} selected</span>
                <button type="button" wire:click="confirmBulkDelete" class="h-7 text-xs font-medium text-rose-700 bg-white border border-rose-200 rounded-md px-2.5 hover:bg-rose-50 transition-colors">
                    Delete Selected
                </button>
            </div>
        @endif
    </div>

    {{-- Pagination --}}
    @if ($roles->hasPages())
        <div>{{ $roles->links() }}</div>
    @endif

    {{-- Delete Confirmation Modal --}}
    <x-modal wire:model="showDeleteModal" maxWidth="sm">
        <div class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-1.5">Delete Role</h2>
            @php
                $roleToDelete = \Spatie\Permission\Models\Role::withCount('users')->find($this->roleToDeleteId);
            @endphp
            @if($roleToDelete && $roleToDelete->users_count > 0)
                <div class="mb-3 rounded-md bg-amber-50 p-2.5 border border-amber-200 text-xs text-amber-800">
                    Assigned to <strong>{{ $roleToDelete->users_count }} user(s)</strong>. They will lose these permissions immediately.
                </div>
            @endif
            <p class="text-xs text-slate-500 mb-4">This action cannot be undone.</p>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showDeleteModal', false)"
                    class="h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                    Cancel
                </button>
                <button type="button" wire:click="executeDelete" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 h-8 rounded-md bg-rose-600 px-3 text-xs font-medium text-white hover:bg-rose-700 transition-colors disabled:opacity-50">
                    <span wire:loading.remove wire:target="executeDelete">Delete Role</span>
                    <span wire:loading wire:target="executeDelete">Deleting...</span>
                </button>
            </div>
        </div>
    </x-modal>

    {{-- Bulk Delete Confirmation Modal --}}
    <x-modal wire:model="showBulkDeleteModal" maxWidth="sm">
        <div class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-1.5">Delete {{ count($selectedRows) }} Roles</h2>
            @php
                $rolesToDelete = \Spatie\Permission\Models\Role::withCount('users')->whereIn('id', $this->selectedRows)->get();
                $totalUsersAffected = $rolesToDelete->sum('users_count');
            @endphp
            @if($totalUsersAffected > 0)
                <div class="mb-3 rounded-md bg-amber-50 p-2.5 border border-amber-200 text-xs text-amber-800">
                    Affects <strong>{{ $totalUsersAffected }} user(s)</strong> immediately.
                </div>
            @endif
            <p class="text-xs text-slate-500 mb-4">This action cannot be undone.</p>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showBulkDeleteModal', false)"
                    class="h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                    Cancel
                </button>
                <button type="button" wire:click="executeBulkDelete" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 h-8 rounded-md bg-rose-600 px-3 text-xs font-medium text-white hover:bg-rose-700 transition-colors disabled:opacity-50">
                    <span wire:loading.remove wire:target="executeBulkDelete">Delete All</span>
                    <span wire:loading wire:target="executeBulkDelete">Deleting...</span>
                </button>
            </div>
        </div>
    </x-modal>
</div>
