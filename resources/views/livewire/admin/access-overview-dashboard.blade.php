<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Access Overview" subtitle="Users, roles, and effective permission audit">
        <x-slot:actions>
            <a href="{{ route('admin.users.index') }}"
                class="inline-flex items-center h-8 rounded-md bg-white px-3 text-xs font-medium text-slate-700 border border-slate-200 hover:bg-slate-50 hover:border-slate-300 transition-colors">
                Manage Users
            </a>
            <a href="{{ route('admin.roles.index') }}"
                class="inline-flex items-center h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors">
                Manage Roles
            </a>
        </x-slot:actions>
    </x-console.page-header>

    {{-- Compact KPI Strip --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <x-console.kpi
            label="Total Users"
            :value="number_format($stats['total_users'])"
            :meta="number_format($stats['active_users']) . ' active'"
            icon="bi-people"
            tone="neutral"
            :href="route('admin.users.index')"
        />
        <x-console.kpi
            label="System Roles"
            :value="number_format($stats['total_roles'])"
            icon="bi-key"
            :href="route('admin.roles.index')"
        />
        <x-console.kpi
            label="Permissions"
            :value="number_format($stats['total_permissions'])"
            icon="bi-shield-check"
        />
    </div>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        {{-- Role Distribution --}}
        <x-console.card title="Role Distribution" subtitle="User assignments by role">
            <div class="space-y-3">
                @foreach ($roleDistribution as $role)
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <span class="text-xs font-mono font-medium text-slate-700">
                                {{ $role->name }}
                            </span>
                            <span class="text-xs font-mono text-slate-500 tabular-nums">
                                {{ number_format($role->count) }}
                            </span>
                        </div>
                        <div class="overflow-hidden h-1.5 rounded-full bg-slate-100">
                            @php
                                $percentage = $stats['total_users'] > 0 ? ($role->count / $stats['total_users']) * 100 : 0;
                            @endphp
                            <div style="width:{{ $percentage }}%" class="h-full bg-indigo-600 rounded-full"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-console.card>

        {{-- Access Quick-Check (Effective Permissions Inspector) --}}
        <x-console.card title="Access Quick-Check" subtitle="Inspect a user's effective roles and permission count">
            <div class="relative mb-4">
                <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" wire:model.live.debounce.300ms="userSearch"
                    placeholder="Search user by name or email..."
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-slate-50 pl-8 pr-8 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors">
                @if ($userSearch)
                    <button type="button" wire:click="clearSearch"
                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700"
                        aria-label="Clear search">
                        <i class="bi bi-x text-sm"></i>
                    </button>
                @endif
            </div>

            @if ($selectedUser)
                <div class="rounded-md bg-slate-50 p-4 border border-slate-200 space-y-4">
                    <div class="flex items-center gap-3">
                        <div class="h-8 w-8 rounded-full bg-slate-200 flex items-center justify-center text-slate-700 text-xs font-semibold shrink-0">
                            {{ strtoupper(substr($selectedUser['name'], 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <h3 class="text-sm font-semibold text-slate-900 truncate">{{ $selectedUser['name'] }}</h3>
                            <p class="text-xs text-slate-500 font-mono truncate">{{ $selectedUser['email'] }}</p>
                        </div>
                        <x-console.status-badge :tone="$selectedUser['active'] ? 'success' : 'neutral'">
                            {{ $selectedUser['active'] ? 'Active' : 'Inactive' }}
                        </x-console.status-badge>
                    </div>

                    <div class="grid grid-cols-2 gap-4 pt-3 border-t border-slate-200">
                        <div>
                            <h4 class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1.5">Roles</h4>
                            <div class="flex flex-wrap gap-1">
                                @forelse ($userRoles as $role)
                                    <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[11px] font-mono text-slate-700">
                                        {{ $role }}
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">None</span>
                                @endforelse
                            </div>
                        </div>
                        <div>
                            <h4 class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider mb-1">Permissions</h4>
                            <p class="text-xl font-semibold text-slate-900 font-mono tabular-nums">{{ count($userPermissions) }}</p>
                        </div>
                    </div>
                </div>
            @elseif($userSearch && !$selectedUser)
                <p class="text-center py-6 text-xs text-slate-500">No user found.</p>
            @else
                <p class="text-center py-6 text-xs text-slate-400">Search a user to inspect access.</p>
            @endif
        </x-console.card>
    </div>
</div>
