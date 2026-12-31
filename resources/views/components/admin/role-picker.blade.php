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
        expandedRole: null,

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

        toggleDetails(name) {
            this.expandedRole = this.expandedRole === name ? null : name;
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
    class="space-y-3"
>
    {{-- Staged Changes Diff Strip (Edit mode only) --}}
    <div
        x-show="original !== null && hasChanges()"
        x-cloak
        class="rounded-md border border-indigo-200 bg-indigo-50/70 px-3 py-2 text-xs flex flex-wrap items-center justify-between gap-2"
    >
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
            <span class="font-medium text-indigo-900 mr-1">Unsaved:</span>
            <template x-for="r in addedRoles()" :key="'add-' + r">
                <span class="inline-flex items-center gap-0.5 rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[11px] font-mono text-emerald-700">
                    +<span x-text="r"></span>
                </span>
            </template>
            <template x-for="r in removedRoles()" :key="'rem-' + r">
                <span class="inline-flex items-center gap-0.5 rounded bg-rose-50 border border-rose-200 px-1.5 py-0.5 text-[11px] font-mono text-rose-700 line-through">
                    −<span x-text="r"></span>
                </span>
            </template>
        </div>
        <button
            type="button"
            @click="selected = [...original]"
            class="text-[11px] font-medium text-indigo-700 hover:text-indigo-900 underline"
        >
            Revert
        </button>
    </div>

    {{-- Compact Toolbar: Search + Module Select + All/Selected Toggle --}}
    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
        <div class="relative flex-1">
            <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="text"
                x-model="search"
                placeholder="Search roles..."
                class="flex h-8 w-full rounded-md border border-slate-200 bg-white pl-8 pr-7 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
            >
            <button
                type="button"
                x-show="search"
                @click="search = ''"
                class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs"
                aria-label="Clear search"
            >
                <i class="bi bi-x"></i>
            </button>
        </div>

        @if (!empty($modules))
            <select
                x-model="activeModule"
                class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 sm:w-48"
            >
                <option value="all">All modules</option>
                @foreach ($modules as $module)
                    <option value="{{ $module }}">{{ $module }}</option>
                @endforeach
            </select>
        @endif

        <div class="inline-flex items-center p-0.5 bg-slate-100 rounded-md border border-slate-200 self-start sm:self-auto shrink-0">
            <button
                type="button"
                @click="viewMode = 'all'"
                class="h-7 px-2.5 rounded text-xs font-medium transition-colors tabular-nums"
                :class="viewMode === 'all' ? 'bg-white text-slate-900 border border-slate-200/80' : 'text-slate-500 hover:text-slate-900'"
            >
                All <span class="text-slate-400" x-text="catalog.length"></span>
            </button>
            <button
                type="button"
                @click="viewMode = 'selected'"
                class="h-7 px-2.5 rounded text-xs font-medium transition-colors tabular-nums"
                :class="viewMode === 'selected' ? 'bg-white text-slate-900 border border-slate-200/80' : 'text-slate-500 hover:text-slate-900'"
            >
                Selected <span x-text="Array.isArray(selected) ? selected.length : 0"></span>
            </button>
        </div>
    </div>

    {{-- Compact Assigned Summary Bar --}}
    <div
        x-show="Array.isArray(selected) && selected.length > 0"
        x-cloak
        class="rounded-md border border-slate-200 bg-slate-50/70 px-3 py-2 space-y-2"
    >
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <template x-for="roleName in (Array.isArray(selected) ? selected : [])" :key="'chip-' + roleName">
                    <span class="inline-flex items-center gap-1 pl-2 pr-1 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-mono">
                        <span x-text="roleName"></span>
                        <button
                            type="button"
                            @click="toggle(roleName)"
                            :aria-label="'Remove role ' + roleName"
                            class="rounded p-0.5 text-indigo-400 hover:text-indigo-800 hover:bg-indigo-100 transition-colors"
                        >
                            <i class="bi bi-x text-xs leading-none"></i>
                        </button>
                    </span>
                </template>
            </div>

            <div class="flex items-center gap-3 text-[11px] shrink-0">
                <button
                    type="button"
                    @click="showPermissions = !showPermissions"
                    class="inline-flex items-center gap-1 font-medium text-indigo-600 hover:text-indigo-800 tabular-nums"
                >
                    <span x-text="effectivePermissionCount() + ' perms'"></span>
                    <i class="bi bi-chevron-down text-[10px] transition-transform" :class="showPermissions ? 'rotate-180' : ''"></i>
                </button>
                <button
                    type="button"
                    @click="clearAll()"
                    class="font-medium text-slate-500 hover:text-rose-600 transition-colors"
                >
                    Clear
                </button>
            </div>
        </div>

        {{-- Expandable Effective Permissions Preview --}}
        <div
            x-show="showPermissions"
            x-cloak
            class="pt-2 border-t border-slate-200 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2"
        >
            <template x-for="group in effectivePermissionsByModule()" :key="'perm-mod-' + group.module">
                <div class="rounded border border-slate-200 bg-white p-2 space-y-1">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500 truncate" x-text="group.module"></span>
                        <span class="text-[10px] font-medium text-slate-400 tabular-nums" x-text="group.permissions.length"></span>
                    </div>
                    <div class="flex flex-wrap gap-1">
                        <template x-for="perm in group.permissions" :key="perm">
                            <span class="font-mono text-[10px] px-1 py-0.5 rounded bg-slate-50 border border-slate-200 text-slate-600" x-text="perm"></span>
                        </template>
                    </div>
                </div>
            </template>
            <div x-show="effectivePermissionsByModule().length === 0" class="text-[11px] text-slate-400">
                No permissions attached to selected roles.
            </div>
        </div>
    </div>

    {{-- Compact Role Grid (details hidden behind info toggle) --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
        @foreach ($roles as $role)
            <div
                x-show="matches(@js($role))"
                class="rounded-md border transition-colors"
                :class="isSelected(@js($role['name']))
                    ? 'border-indigo-500 bg-indigo-50/40'
                    : 'border-slate-200 bg-white hover:bg-slate-50/80'"
                @if ($role['description'] !== '') title="{{ $role['description'] }}" @endif
            >
                <div
                    @click="toggle(@js($role['name']))"
                    @keydown.enter.prevent="toggle(@js($role['name']))"
                    @keydown.space.prevent="toggle(@js($role['name']))"
                    role="checkbox"
                    :aria-checked="isSelected(@js($role['name'])).toString()"
                    tabindex="0"
                    class="cursor-pointer flex items-center gap-2.5 px-2.5 py-2 select-none focus:outline-none focus:ring-2 focus:ring-indigo-500/20 rounded-md"
                >
                    <div
                        class="flex h-4 w-4 shrink-0 items-center justify-center rounded border transition-colors"
                        :class="isSelected(@js($role['name']))
                            ? 'border-indigo-600 bg-indigo-600 text-white'
                            : 'border-slate-300 bg-white text-transparent'"
                    >
                        <i class="bi bi-check text-xs leading-none"></i>
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="text-xs font-medium text-slate-900 truncate">{{ $role['label'] }}</div>
                        <div class="flex items-center gap-1.5 text-[10px] text-slate-500 truncate tabular-nums">
                            @if ($role['is_cross_module'])
                                <span class="text-amber-700 font-medium">{{ count($role['modules']) }} modules</span>
                            @elseif (!empty($role['modules']))
                                <span class="truncate">{{ $role['modules'][0] }}</span>
                            @else
                                <span class="text-slate-400">No module</span>
                            @endif
                            <span class="text-slate-300">·</span>
                            <span>{{ $role['permission_count'] }}p</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click.stop="toggleDetails(@js($role['name']))"
                        :aria-label="'Details for ' + @js($role['name'])"
                        class="h-6 w-6 shrink-0 inline-flex items-center justify-center rounded text-slate-400 hover:text-slate-700 hover:bg-slate-200/60 transition-colors"
                        :class="expandedRole === @js($role['name']) ? 'text-indigo-600 bg-indigo-100/70' : ''"
                    >
                        <i class="bi bi-info-circle text-xs"></i>
                    </button>
                </div>

                {{-- Progressive Disclosure Details --}}
                <div
                    x-show="expandedRole === @js($role['name'])"
                    x-cloak
                    class="px-2.5 pb-2.5 pt-2 border-t border-slate-200/80 space-y-1.5 text-[11px]"
                >
                    <div class="font-mono text-[10px] text-slate-500">{{ $role['name'] }}</div>
                    @if ($role['description'] !== '')
                        <p class="text-slate-600 leading-snug">{{ $role['description'] }}</p>
                    @endif
                    @if (!empty($role['modules']))
                        <div class="flex flex-wrap gap-1 pt-0.5">
                            @foreach ($role['modules'] as $mod)
                                <span class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-[10px] text-slate-600">{{ $mod }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    {{-- Empty Filter State --}}
    <div
        x-show="visibleCount() === 0"
        x-cloak
        class="rounded-md border border-dashed border-slate-200 bg-slate-50/70 p-4 text-center space-y-1"
    >
        <p class="text-xs text-slate-500">No roles match the current filters.</p>
        <button
            type="button"
            @click="resetFilters()"
            class="text-xs font-medium text-indigo-600 hover:text-indigo-800 underline"
        >
            Reset filters
        </button>
    </div>
</div>
