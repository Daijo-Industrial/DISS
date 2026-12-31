@props([
    'roles' => [],
    'modules' => [],
    'originalRoles' => null,
    'model' => 'selectedRoles',
])

<div
    x-data="{
        selected: @entangle($model),
        original: @js($originalRoles),
        catalog: @js($roles),
        search: '',
        viewMode: 'all',
        activeModule: 'all',
        showPermissions: false,

        isSelected(name) {
            return Array.isArray(this.selected) && this.selected.includes(name);
        },

        toggle(name) {
            if (!Array.isArray(this.selected)) {
                this.selected = [];
            }
            const idx = this.selected.indexOf(name);
            if (idx === -1) {
                this.selected = [...this.selected, name];
            } else {
                this.selected = this.selected.filter((r) => r !== name);
            }
        },

        clearAll() {
            this.selected = [];
        },

        resetFilters() {
            this.search = '';
            this.viewMode = 'all';
            this.activeModule = 'all';
        },

        addedRoles() {
            if (this.original === null) return [];
            const current = Array.isArray(this.selected) ? this.selected : [];
            return current.filter((r) => !this.original.includes(r));
        },

        removedRoles() {
            if (this.original === null) return [];
            const current = Array.isArray(this.selected) ? this.selected : [];
            return this.original.filter((r) => !current.includes(r));
        },

        hasChanges() {
            return this.addedRoles().length > 0 || this.removedRoles().length > 0;
        },

        matches(role) {
            if (this.viewMode === 'selected' && !this.isSelected(role.name)) {
                return false;
            }
            if (this.activeModule !== 'all' && !role.modules.includes(this.activeModule)) {
                return false;
            }
            const q = this.search.trim().toLowerCase();
            if (!q) return true;

            return role.name.toLowerCase().includes(q)
                || role.label.toLowerCase().includes(q)
                || (role.description && role.description.toLowerCase().includes(q))
                || role.modules.some((m) => m.toLowerCase().includes(q));
        },

        visibleCount() {
            return this.catalog.filter((r) => this.matches(r)).length;
        },

        effectivePermissionsByModule() {
            const grouped = {};
            for (const role of this.catalog) {
                if (!this.isSelected(role.name)) continue;
                for (const [mod, perms] of Object.entries(role.permissions_by_module || {})) {
                    if (!grouped[mod]) grouped[mod] = new Set();
                    for (const p of perms) grouped[mod].add(p);
                }
            }
            return Object.keys(grouped)
                .sort()
                .map((mod) => ({
                    module: mod,
                    permissions: Array.from(grouped[mod]).sort(),
                }));
        },

        effectivePermissionCount() {
            const all = new Set();
            for (const role of this.catalog) {
                if (!this.isSelected(role.name)) continue;
                for (const p of role.permissions || []) {
                    all.add(p);
                }
            }
            return all.size;
        },
    }"
    class="space-y-4"
>
    {{-- Staged Changes Diff Strip (Edit mode only) --}}
    <div
        x-show="original !== null && hasChanges()"
        x-cloak
        class="rounded-xl border border-indigo-200/80 bg-indigo-50/70 px-4 py-3 text-xs space-y-2"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2 font-semibold text-indigo-950">
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                <span>Unsaved role changes</span>
                <span class="text-indigo-700 font-normal">
                    (<span x-show="addedRoles().length > 0" x-text="'+' + addedRoles().length + ' adding'"></span><span x-show="addedRoles().length > 0 && removedRoles().length > 0">, </span><span x-show="removedRoles().length > 0" x-text="'-' + removedRoles().length + ' removing'"></span>)
                </span>
            </div>
            <button
                type="button"
                @click="selected = [...original]"
                class="text-[11px] font-semibold text-indigo-700 hover:text-indigo-900 underline transition-colors"
            >
                Revert changes
            </button>
        </div>
        <div class="flex flex-wrap gap-1.5">
            <template x-for="r in addedRoles()" :key="'add-' + r">
                <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-100/90 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-800">
                    <span>+</span>
                    <span class="font-mono" x-text="r"></span>
                </span>
            </template>
            <template x-for="r in removedRoles()" :key="'rem-' + r">
                <span class="inline-flex items-center gap-1 rounded-lg bg-rose-100/90 border border-rose-200 px-2 py-0.5 text-[11px] font-semibold text-rose-800 line-through">
                    <span>−</span>
                    <span class="font-mono" x-text="r"></span>
                </span>
            </template>
        </div>
    </div>

    {{-- Assigned Roles Summary Strip --}}
    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 px-4 py-3 space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="font-bold uppercase tracking-wider text-slate-500 text-[10px]">Assigned Roles</span>
                <span
                    class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-900 text-white"
                    x-text="Array.isArray(selected) ? selected.length : 0"
                ></span>
                <span class="text-slate-400">·</span>
                <span class="text-slate-600">
                    <span class="font-semibold text-slate-900" x-text="effectivePermissionCount()"></span> effective permissions
                </span>
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="button"
                    x-show="Array.isArray(selected) && selected.length > 0"
                    @click="showPermissions = !showPermissions"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-indigo-700 hover:text-indigo-900 transition-colors"
                >
                    <svg class="w-3.5 h-3.5 transition-transform" :class="showPermissions ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                    <span x-text="showPermissions ? 'Hide effective permissions' : 'View effective permissions'"></span>
                </button>
                <button
                    type="button"
                    x-show="Array.isArray(selected) && selected.length > 0"
                    @click="clearAll()"
                    class="text-xs font-semibold text-rose-600 hover:text-rose-800 transition-colors"
                >
                    Clear all
                </button>
            </div>
        </div>

        <div x-show="!Array.isArray(selected) || selected.length === 0" class="text-xs text-slate-400 italic">
            No roles assigned yet. Select one or more roles below.
        </div>

        <div x-show="Array.isArray(selected) && selected.length > 0" class="flex flex-wrap gap-1.5">
            <template x-for="roleName in (Array.isArray(selected) ? selected : [])" :key="'chip-' + roleName">
                <span class="inline-flex items-center gap-1.5 pl-2.5 pr-1.5 py-1 rounded-lg bg-slate-900 text-white text-xs font-medium shadow-2xs">
                    <span class="font-mono text-[11px]" x-text="roleName"></span>
                    <button
                        type="button"
                        @click="toggle(roleName)"
                        :aria-label="'Remove role ' + roleName"
                        class="rounded p-0.5 text-slate-300 hover:text-white hover:bg-white/15 transition-colors"
                    >
                        <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </span>
            </template>
        </div>

        {{-- Expandable Effective Permissions Preview --}}
        <div
            x-show="showPermissions && Array.isArray(selected) && selected.length > 0"
            x-cloak
            class="mt-3 pt-3 border-t border-slate-200/80 space-y-3"
        >
            <div class="text-[11px] text-slate-500">
                Merged permissions from the selected roles (live database definitions):
            </div>
            <div x-show="effectivePermissionsByModule().length === 0" class="text-xs text-slate-400 italic">
                The selected roles currently have no permissions attached.
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <template x-for="group in effectivePermissionsByModule()" :key="'perm-mod-' + group.module">
                    <div class="rounded-xl border border-slate-200/80 bg-white p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-600" x-text="group.module"></span>
                            <span class="text-[10px] font-semibold px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-600" x-text="group.permissions.length"></span>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <template x-for="perm in group.permissions" :key="perm">
                                <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-slate-50 border border-slate-200/70 text-slate-700" x-text="perm"></span>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- Search & Filter Toolbar --}}
    <div class="space-y-2.5">
        <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
            <div class="relative flex-1">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M17 11a6 6 0 1 1-12 0 6 6 0 0 1 12 0Z" />
                </svg>
                <input
                    type="text"
                    x-model="search"
                    placeholder="Search roles by name, description, or module..."
                    class="w-full rounded-xl border border-slate-200 bg-white pl-9 pr-8 py-2 text-xs text-slate-900 placeholder:text-slate-400 focus:border-slate-900 focus:outline-none focus:ring-1 focus:ring-slate-900 transition-colors"
                >
                <button
                    type="button"
                    x-show="search"
                    @click="search = ''"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs"
                    aria-label="Clear search"
                >
                    ✕
                </button>
            </div>

            <div class="inline-flex items-center p-1 bg-slate-100 rounded-xl border border-slate-200/70 self-start sm:self-auto flex-shrink-0">
                <button
                    type="button"
                    @click="viewMode = 'all'"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all"
                    :class="viewMode === 'all' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-900'"
                >
                    All (<span x-text="catalog.length"></span>)
                </button>
                <button
                    type="button"
                    @click="viewMode = 'selected'"
                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all"
                    :class="viewMode === 'selected' ? 'bg-white text-slate-900 shadow-2xs' : 'text-slate-500 hover:text-slate-900'"
                >
                    Selected (<span x-text="Array.isArray(selected) ? selected.length : 0"></span>)
                </button>
            </div>
        </div>

        {{-- Module Filter Chips --}}
        @if (!empty($modules))
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 mr-1">Filter module:</span>
                <button
                    type="button"
                    @click="activeModule = 'all'"
                    class="px-2.5 py-1 rounded-lg text-[11px] font-semibold border transition-colors"
                    :class="activeModule === 'all' ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300 hover:bg-slate-50'"
                >
                    All modules
                </button>
                @foreach ($modules as $module)
                    <button
                        type="button"
                        @click="activeModule = activeModule === @js($module) ? 'all' : @js($module)"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-medium border transition-colors"
                        :class="activeModule === @js($module) ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-300 hover:bg-slate-50'"
                    >
                        {{ $module }}
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Role-First Card Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
        @foreach ($roles as $role)
            <div
                x-show="matches(@js($role))"
                @click="toggle(@js($role['name']))"
                @keydown.enter.prevent="toggle(@js($role['name']))"
                @keydown.space.prevent="toggle(@js($role['name']))"
                role="checkbox"
                :aria-checked="isSelected(@js($role['name'])).toString()"
                tabindex="0"
                class="cursor-pointer rounded-xl border p-3.5 transition-all select-none focus:outline-none focus:ring-2 focus:ring-slate-900/20"
                :class="isSelected(@js($role['name']))
                    ? 'border-slate-900 bg-slate-900/[0.03] shadow-2xs'
                    : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/70'"
            >
                <div class="flex items-start gap-3">
                    {{-- Checkmark Box (driven directly by Alpine state) --}}
                    <div
                        class="mt-0.5 flex h-4 w-4 flex-shrink-0 items-center justify-center rounded-md border transition-colors"
                        :class="isSelected(@js($role['name']))
                            ? 'border-slate-900 bg-slate-900 text-white'
                            : 'border-slate-300 bg-white text-transparent'"
                    >
                        <svg class="h-3 w-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                        </svg>
                    </div>

                    <div class="min-w-0 flex-1 space-y-1.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                <span class="text-xs font-bold text-slate-900 truncate">{{ $role['label'] }}</span>
                                <span class="font-mono text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded">{{ $role['name'] }}</span>
                            </div>
                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                @if ($role['is_cross_module'])
                                    <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200/80" title="Grants access across multiple modules">
                                        Cross-module · {{ count($role['modules']) }}
                                    </span>
                                @endif
                                <span class="text-[10px] font-medium text-slate-400">
                                    {{ $role['permission_count'] }} {{ $role['permission_count'] === 1 ? 'perm' : 'perms' }}
                                </span>
                            </div>
                        </div>

                        @if ($role['description'] !== '')
                            <p class="text-[11px] text-slate-500 leading-snug line-clamp-2">{{ $role['description'] }}</p>
                        @endif

                        @if (!empty($role['modules']))
                            <div class="flex flex-wrap gap-1 pt-0.5">
                                @foreach ($role['modules'] as $mod)
                                    <span
                                        class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium border"
                                        :class="activeModule === @js($mod)
                                            ? 'bg-indigo-50 text-indigo-800 border-indigo-200'
                                            : 'bg-slate-50 text-slate-600 border-slate-200/70'"
                                    >
                                        {{ $mod }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div class="text-[10px] text-slate-400 italic pt-0.5">No permissions assigned to this role</div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty Filter State --}}
    <div
        x-show="visibleCount() === 0"
        x-cloak
        class="rounded-xl border border-dashed border-slate-200 bg-slate-50/50 p-6 text-center space-y-2"
    >
        <p class="text-xs font-medium text-slate-600">No roles match the current filters.</p>
        <button
            type="button"
            @click="resetFilters()"
            class="text-xs font-semibold text-indigo-700 hover:text-indigo-900 underline"
        >
            Reset filters
        </button>
    </div>
</div>
