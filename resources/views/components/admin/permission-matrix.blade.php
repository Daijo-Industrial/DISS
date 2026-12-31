@props([
    'groups' => [],
    'originalPermissions' => null,
    'model' => 'selectedPermissions',
])

<div
    x-data="{
        selected: @entangle($model),
        original: @js($originalPermissions),
        groups: @js($groups),
        query: '',

        normalizeSelected() {
            return Array.isArray(this.selected) ? this.selected : [];
        },

        isSelected(name) {
            return this.normalizeSelected().includes(name);
        },

        toggle(name) {
            const current = this.normalizeSelected();
            if (current.includes(name)) {
                this.selected = current.filter((p) => p !== name);
            } else {
                this.selected = [...current, name];
            }
        },

        totalCount() {
            return this.groups.reduce((sum, g) => sum + g.permissions.length, 0);
        },

        matches(groupLabel, perm) {
            const q = this.query.trim().toLowerCase();
            if (!q) return true;

            return groupLabel.toLowerCase().includes(q)
                || perm.name.toLowerCase().includes(q)
                || perm.actionLabel.toLowerCase().includes(q);
        },

        visibleGroups() {
            return this.groups
                .map((group) => ({
                    label: group.label,
                    permissions: group.permissions.filter((perm) => this.matches(group.label, perm)),
                }))
                .filter((group) => group.permissions.length > 0);
        },

        visiblePermissionNames() {
            return this.visibleGroups().flatMap((g) => g.permissions.map((p) => p.name));
        },

        allVisibleSelected() {
            const names = this.visiblePermissionNames();
            if (names.length === 0) return false;
            const current = this.normalizeSelected();
            return names.every((n) => current.includes(n));
        },

        selectVisible() {
            const names = this.visiblePermissionNames();
            if (names.length === 0) return;
            const current = this.normalizeSelected();
            this.selected = Array.from(new Set([...current, ...names]));
        },

        clearAll() {
            if (this.query.trim() === '') {
                this.selected = [];
                return;
            }
            const visible = new Set(this.visiblePermissionNames());
            this.selected = this.normalizeSelected().filter((n) => !visible.has(n));
        },

        groupSelectedCount(group) {
            const current = this.normalizeSelected();
            return group.permissions.filter((p) => current.includes(p.name)).length;
        },

        groupState(group) {
            if (group.permissions.length === 0) return 'none';
            const count = this.groupSelectedCount(group);
            if (count === 0) return 'none';
            return count === group.permissions.length ? 'all' : 'some';
        },

        toggleGroup(group) {
            const names = group.permissions.map((p) => p.name);
            if (names.length === 0) return;
            const current = this.normalizeSelected();
            const allChosen = names.every((n) => current.includes(n));

            if (allChosen) {
                const nameSet = new Set(names);
                this.selected = current.filter((n) => !nameSet.has(n));
            } else {
                this.selected = Array.from(new Set([...current, ...names]));
            }
        },

        addedPermissions() {
            if (this.original === null) return [];
            const current = this.normalizeSelected();
            return current.filter((p) => !this.original.includes(p)).sort();
        },

        removedPermissions() {
            if (this.original === null) return [];
            const current = this.normalizeSelected();
            return this.original.filter((p) => !current.includes(p)).sort();
        },

        hasChanges() {
            return this.addedPermissions().length > 0 || this.removedPermissions().length > 0;
        },

        revert() {
            if (this.original === null) return;
            this.selected = [...this.original];
        },
    }"
    class="space-y-3"
>
    {{-- Header & Controls --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2.5 border-b border-slate-200">
        <div class="flex items-center gap-2">
            <h3 class="text-sm font-semibold text-slate-900">Permissions</h3>
            <span class="inline-flex items-center rounded bg-slate-100 border border-slate-200 px-1.5 py-0.5 font-mono text-[11px] font-medium text-slate-600 tabular-nums">
                <span x-text="normalizeSelected().length"></span>/<span x-text="totalCount()"></span> selected
            </span>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <div class="relative w-56">
                <i class="bi bi-search text-[11px] text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="text"
                    x-model="query"
                    placeholder="Filter permissions..."
                    class="flex h-7 w-full rounded-md border border-slate-200 bg-slate-50 pl-7 pr-7 text-xs placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                >
                <button
                    type="button"
                    x-show="query"
                    x-cloak
                    @click="query = ''"
                    aria-label="Clear filter"
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs"
                >
                    <i class="bi bi-x"></i>
                </button>
            </div>
            <button
                type="button"
                @click="clearAll()"
                class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors"
                x-text="query.trim() === '' ? 'Clear' : 'Clear visible'"
            ></button>
            <button
                type="button"
                @click="selectVisible()"
                class="text-xs font-medium text-indigo-600 hover:text-indigo-800 transition-colors"
                x-text="query.trim() === '' ? 'Select all' : 'Select visible'"
            ></button>
        </div>
    </div>

    {{-- Staged Changes Diff Strip (Edit mode only) --}}
    <div
        x-show="original !== null && hasChanges()"
        x-cloak
        class="rounded-md border border-indigo-200 bg-indigo-50/70 px-3 py-2 text-xs flex flex-wrap items-center justify-between gap-2"
    >
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 shrink-0"></span>
            <span class="font-medium text-indigo-900 mr-1">Unsaved:</span>
            <template x-for="p in addedPermissions()" :key="'add-' + p">
                <span class="inline-flex items-center gap-0.5 rounded bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 text-[11px] font-mono text-emerald-700">
                    +<span x-text="p"></span>
                </span>
            </template>
            <template x-for="p in removedPermissions()" :key="'rem-' + p">
                <span class="inline-flex items-center gap-0.5 rounded bg-rose-50 border border-rose-200 px-1.5 py-0.5 text-[11px] font-mono text-rose-700 line-through">
                    −<span x-text="p"></span>
                </span>
            </template>
        </div>
        <button
            type="button"
            @click="revert()"
            class="text-[11px] font-medium text-indigo-700 hover:text-indigo-900 underline shrink-0"
        >
            Revert
        </button>
    </div>

    {{-- Permission Groups --}}
    <div class="space-y-3">
        <template x-for="group in visibleGroups()" :key="group.label">
            <div class="rounded-lg border border-slate-200 bg-white overflow-hidden">
                {{-- Group Header --}}
                <button
                    type="button"
                    @click="toggleGroup(group)"
                    class="w-full flex items-center justify-between px-3.5 py-2 text-left hover:bg-slate-50 transition-colors border-b border-slate-100 bg-slate-50/70"
                >
                    <div class="flex items-center gap-2.5">
                        <span
                            class="h-3.5 w-3.5 rounded border flex items-center justify-center flex-shrink-0 transition-colors"
                            :class="{
                                'bg-indigo-600 border-indigo-600 text-white': groupState(group) === 'all',
                                'bg-indigo-100 border-indigo-300': groupState(group) === 'some',
                                'bg-white border-slate-300': groupState(group) === 'none',
                            }"
                        >
                            <template x-if="groupState(group) === 'all'">
                                <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </template>
                            <template x-if="groupState(group) === 'some'">
                                <span class="h-1.5 w-1.5 rounded-sm bg-indigo-600 block"></span>
                            </template>
                        </span>
                        <span class="text-xs font-semibold text-slate-800" x-text="group.label"></span>
                        <span class="font-mono text-[11px] text-slate-500 tabular-nums">
                            <span x-text="groupSelectedCount(group)"></span>/<span x-text="group.permissions.length"></span>
                        </span>
                    </div>
                </button>

                {{-- Permission Checkboxes --}}
                <div class="p-3 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 bg-white">
                    <template x-for="perm in group.permissions" :key="perm.name">
                        <label
                            class="flex items-start gap-2 cursor-pointer p-1.5 rounded-md hover:bg-slate-50 transition-colors"
                        >
                            <input
                                type="checkbox"
                                :value="perm.name"
                                :checked="isSelected(perm.name)"
                                @change="toggle(perm.name)"
                                class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                            >
                            <div class="min-w-0">
                                <div class="text-xs font-medium text-slate-800" x-text="perm.actionLabel"></div>
                                <div class="text-[11px] text-slate-400 font-mono truncate" x-text="perm.name"></div>
                            </div>
                        </label>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Empty Filter State --}}
    <div
        x-show="visibleGroups().length === 0"
        x-cloak
        class="rounded-md border border-dashed border-slate-200 bg-slate-50/70 p-4 text-center space-y-1"
    >
        <p class="text-xs text-slate-500">No permissions match the current filter.</p>
        <button
            type="button"
            @click="query = ''"
            x-show="query.trim() !== ''"
            class="text-xs font-medium text-indigo-600 hover:text-indigo-800 underline"
        >
            Clear filter
        </button>
    </div>
</div>
