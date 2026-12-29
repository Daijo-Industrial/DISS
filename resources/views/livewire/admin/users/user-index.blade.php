<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Users" :subtitle="number_format($users->total()) . ' total' . ($dormantCount > 0 ? ' · ' . $dormantCount . ' dormant (>30d)' : '')">
        <x-slot:actions>
            @can('user.create')
                <a href="{{ route('admin.users.create') }}"
                    class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors">
                    <i class="bi bi-plus-lg text-xs"></i>
                    New User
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
                    placeholder="Search name, email, or role...">
            </div>
            <div class="flex items-center gap-2.5 w-full sm:w-auto flex-wrap justify-end">
                @if ($dormantCount > 0)
                    <button type="button" wire:click="$toggle('onlyDormant')"
                        class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-md text-xs font-medium border transition-colors cursor-pointer {{ $onlyDormant ? 'bg-slate-900 text-white border-slate-900' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100/80' }}">
                        <span class="w-1.5 h-1.5 rounded-full {{ $onlyDormant ? 'bg-amber-400' : 'bg-amber-500' }}"></span>
                        <span class="tabular-nums">{{ $dormantCount }} dormant</span>
                        @if ($onlyDormant)
                            <i class="bi bi-x text-xs"></i>
                        @endif
                    </button>
                @endif

                <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium text-slate-700">
                    <input type="checkbox" wire:model.live="onlyActive" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Active only
                </label>

                <select wire:model.live="perPage"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="10">10 / page</option>
                    <option value="25">25 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left text-[13px] whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2.5 w-10 text-center">
                            <input type="checkbox" wire:model.live="selectAll" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        </th>
                        <th class="px-3 py-2.5">User</th>
                        <th class="px-3 py-2.5">Employee</th>
                        <th class="px-3 py-2.5">Roles</th>
                        <th class="px-3 py-2.5">Last Active</th>
                        <th class="px-3 py-2.5 text-center">Status</th>
                        <th class="px-3 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $isDormant = $user->active && (
                                ($user->lastVisitedAt && $user->lastVisitedAt < now()->subDays(30)) ||
                                (!$user->lastVisitedAt && $user->createdAt && $user->createdAt <= now()->subDays(30))
                            );
                            $rolesList = collect($user->roles)->values();
                            $visibleRoles = $rolesList->take(2);
                            $extraRolesCount = max(0, $rolesList->count() - 2);
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors" wire:key="user-row-{{ $user->id }}">
                            <td class="px-3 py-2.5 text-center">
                                <input type="checkbox" wire:model.live="selectedRows" value="{{ $user->id }}" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-2.5">
                                    <div class="h-7 w-7 flex-shrink-0 rounded-full bg-slate-200 flex items-center justify-center text-slate-700 font-semibold text-[11px]">
                                        {{ strtoupper(substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-medium text-slate-900">{{ $user->name }}</span>
                                            {{-- Exception-based badging: only flag unverified accounts --}}
                                            @if (!$user->emailVerifiedAt)
                                                <x-console.status-badge tone="warning" :dot="false">Unverified</x-console.status-badge>
                                            @endif
                                        </div>
                                        <div class="text-xs text-slate-500 font-mono">{{ $user->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5">
                                @if ($user->employeeNik)
                                    <div class="font-mono text-xs text-slate-900">{{ $user->employeeNik }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $user->employeeDeptCode ?? 'No Dept' }} · {{ $user->employeeBranch ?? '-' }}</div>
                                @else
                                    <span class="text-slate-400 text-xs">Unlinked</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <div class="flex items-center gap-1">
                                    @forelse ($visibleRoles as $role)
                                        <span class="inline-flex items-center rounded bg-slate-100 px-1.5 py-0.5 text-[11px] font-mono text-slate-700 border border-slate-200">
                                            {{ $role }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-slate-400">None</span>
                                    @endforelse
                                    @if ($extraRolesCount > 0)
                                        <span class="inline-flex items-center rounded bg-slate-50 px-1.5 py-0.5 text-[11px] font-mono text-slate-500 border border-slate-200 tabular-nums"
                                            title="{{ $rolesList->implode(', ') }}">
                                            +{{ $extraRolesCount }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-xs tabular-nums">
                                @if ($user->lastVisitedAt)
                                    <span class="{{ $isDormant ? 'text-amber-600 font-medium' : 'text-slate-600' }}" title="{{ $user->lastVisitedAt->format('Y-m-d H:i:s') }}">
                                        {{ \Illuminate\Support\Carbon::parse($user->lastVisitedAt)->diffForHumans() }}
                                    </span>
                                @else
                                    <span class="{{ $isDormant ? 'text-amber-600 font-medium' : 'text-slate-400' }}">
                                        Never
                                    </span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                @if (!$user->active)
                                    <x-console.status-badge tone="neutral">Inactive</x-console.status-badge>
                                @elseif ($isDormant)
                                    <x-console.status-badge tone="warning">Dormant</x-console.status-badge>
                                @else
                                    <x-console.status-badge tone="success">Active</x-console.status-badge>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-right space-x-0.5">
                                @can('user.update')
                                    <button type="button" wire:click="openPasswordModal({{ $user->id }})" class="p-1.5 rounded-md text-slate-400 hover:bg-slate-100 hover:text-slate-700 transition-colors" title="Reset Password">
                                        <i class="bi bi-key text-sm"></i>
                                    </button>
                                    <a href="{{ route('admin.users.edit', $user->id) }}" class="p-1.5 rounded-md text-slate-400 hover:bg-slate-100 hover:text-indigo-600 transition-colors inline-block" title="Edit User">
                                        <i class="bi bi-pencil text-xs"></i>
                                    </a>
                                    @if($user->active)
                                        <button type="button" wire:click="confirmSuspend({{ $user->id }})" class="p-1.5 rounded-md text-slate-400 hover:bg-rose-50 hover:text-rose-600 transition-colors" title="Suspend User">
                                            <i class="bi bi-slash-circle text-xs"></i>
                                        </button>
                                    @else
                                        <button type="button" wire:click="toggleStatus({{ $user->id }})" class="p-1.5 rounded-md text-slate-400 hover:bg-emerald-50 hover:text-emerald-600 transition-colors" title="Restore User">
                                            <i class="bi bi-check-circle text-xs"></i>
                                        </button>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-xs text-slate-500">
                                No users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Bulk Actions Footer --}}
        @if(count($selectedRows) > 0)
            <div class="bg-indigo-50 border-t border-indigo-200 px-3.5 py-2.5 flex items-center justify-between">
                <span class="text-xs font-medium text-indigo-800 tabular-nums">{{ count($selectedRows) }} selected</span>
                <div class="flex gap-2">
                    <button type="button" wire:click="bulkSuspend" wire:loading.attr="disabled" class="h-7 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-md px-2.5 hover:bg-slate-50 transition-colors">
                        <span wire:loading.remove wire:target="bulkSuspend">Toggle Status</span>
                        <span wire:loading wire:target="bulkSuspend">Working...</span>
                    </button>
                    <button type="button" wire:click="openBulkRoleModal" wire:loading.attr="disabled" class="h-7 text-xs font-medium text-white bg-indigo-600 rounded-md px-2.5 hover:bg-indigo-700 transition-colors">
                        Assign Role
                    </button>
                </div>
            </div>
        @endif
    </div>

    {{-- Pagination --}}
    @if ($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif

    {{-- Password Modal --}}
    <x-modal wire:model="showPasswordModal" maxWidth="md">
        <div class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-4">Reset Password</h2>
            <form wire:submit.prevent="savePassword" class="space-y-4">
                <div>
                    <label for="newPassword" class="block text-xs font-medium text-slate-700 mb-1">
                        New Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" wire:model.defer="newPassword" id="newPassword" autofocus
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @error('newPassword')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="newPassword_confirmation" class="block text-xs font-medium text-slate-700 mb-1">
                        Confirm Password <span class="text-rose-500">*</span>
                    </label>
                    <input type="password" wire:model.defer="newPassword_confirmation" id="newPassword_confirmation"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                </div>
                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" wire:click="$set('showPasswordModal', false)" class="h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="savePassword" class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                        <span wire:loading.remove wire:target="savePassword">Update Password</span>
                        <span wire:loading wire:target="savePassword">Updating...</span>
                    </button>
                </div>
            </form>
        </div>
    </x-modal>

    {{-- Suspend Confirmation Modal --}}
    <x-modal wire:model="showSuspendModal" maxWidth="sm">
        <div class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-1.5">Suspend Access</h2>
            <p class="text-xs text-slate-500 mb-4">This user will immediately lose system access.</p>
            <div class="flex justify-end gap-2">
                <button type="button" wire:click="$set('showSuspendModal', false)" class="h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                    Cancel
                </button>
                <button type="button" wire:click="executeSuspend" wire:loading.attr="disabled" class="inline-flex items-center gap-1.5 h-8 rounded-md bg-rose-600 px-3 text-xs font-medium text-white hover:bg-rose-700 transition-colors disabled:opacity-50">
                    <span wire:loading.remove wire:target="executeSuspend">Suspend User</span>
                    <span wire:loading wire:target="executeSuspend">Suspending...</span>
                </button>
            </div>
        </div>
    </x-modal>

    {{-- Bulk Assign Role Modal --}}
    <x-modal wire:model="showBulkRoleModal" maxWidth="md">
        <div class="p-5">
            <h2 class="text-sm font-semibold text-slate-900 mb-1.5">Bulk Assign Role</h2>
            <p class="text-xs text-slate-500 mb-4">Adds the selected role to {{ count($selectedRows) }} user(s).</p>

            <form wire:submit.prevent="executeBulkRole" class="space-y-4">
                <div>
                    <label for="bulkRoleToAssign" class="block text-xs font-medium text-slate-700 mb-1">
                        Role <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model.defer="bulkRoleToAssign" id="bulkRoleToAssign"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="">Select a role...</option>
                        @foreach(\Spatie\Permission\Models\Role::orderBy('name')->pluck('name') as $roleName)
                            <option value="{{ $roleName }}">{{ $roleName }}</option>
                        @endforeach
                    </select>
                    @error('bulkRoleToAssign')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-200">
                    <button type="button" wire:click="$set('showBulkRoleModal', false)" class="h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                        Cancel
                    </button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="executeBulkRole" class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                        <span wire:loading.remove wire:target="executeBulkRole">Assign Role</span>
                        <span wire:loading wire:target="executeBulkRole">Assigning...</span>
                    </button>
                </div>
            </form>
        </div>
    </x-modal>
</div>
