<div class="w-full space-y-5" x-data="{ permQuery: '' }">
    {{-- Page Header --}}
    <x-console.page-header :title="'Edit Role: ' . $name">
        <x-slot:actions>
            @if(in_array($name, ['super-admin', 'admin']))
                <span class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-2 py-1 text-[11px] font-medium text-indigo-700 border border-indigo-200">
                    System Role
                </span>
            @endif
            <a href="{{ route('admin.roles.index') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                <i class="bi bi-arrow-left text-xs"></i>
                Roles
            </a>
        </x-slot:actions>
    </x-console.page-header>

    <form wire:submit.prevent="save" class="space-y-5 max-w-5xl bg-white p-5 rounded-lg border border-slate-200">
        {{-- Role Details (top-aligned labels) --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-medium text-slate-700 mb-1">
                    Role Name <span class="text-rose-500">*</span>
                </label>
                <input type="text" wire:model.defer="name" id="name"
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs font-mono text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 disabled:bg-slate-50 disabled:text-slate-500"
                    @if(in_array($name, ['super-admin', 'admin'])) disabled @endif>
                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="description" class="block text-xs font-medium text-slate-700 mb-1">
                    Description
                </label>
                <input type="text" wire:model.defer="description" id="description"
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                    placeholder="Optional short description">
                @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Permission Matrix --}}
        <div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 mb-3 pb-2.5 border-b border-slate-200">
                <h3 class="text-sm font-semibold text-slate-900">Permissions</h3>
                <div class="flex items-center gap-3">
                    <div class="relative w-56">
                        <i class="bi bi-search text-[11px] text-slate-400 absolute left-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input type="text" x-model="permQuery"
                            placeholder="Filter permissions..."
                            class="flex h-7 w-full rounded-md border border-slate-200 bg-slate-50 pl-7 pr-2.5 text-xs placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    </div>
                    <button type="button" wire:click="$set('selectedPermissions', [])"
                        class="text-xs font-medium text-slate-500 hover:text-rose-600 transition-colors disabled:opacity-40"
                        @if($name === 'super-admin') disabled @endif>
                        Clear
                    </button>
                    <button type="button"
                        wire:click="$set('selectedPermissions', {{ \Spatie\Permission\Models\Permission::pluck('name') }})"
                        class="text-xs font-medium text-indigo-600 hover:text-indigo-800 transition-colors disabled:opacity-40"
                        @if($name === 'super-admin') disabled @endif>
                        Select all
                    </button>
                </div>
            </div>

            @if($name === 'super-admin')
                <div class="rounded-md border border-indigo-200 bg-indigo-50 px-3.5 py-2.5 mb-4 flex items-start gap-2.5 text-xs text-indigo-800">
                    <i class="bi bi-info-circle text-indigo-600 mt-0.5"></i>
                    <span><code>super-admin</code> bypasses all permission checks automatically. Checkboxes below are read-only.</span>
                </div>
            @endif

            <div class="space-y-3">
                @foreach ($this->groupedPermissions as $groupLabel => $groupPerms)
                    @php
                        $groupNames = collect($groupPerms)->pluck('name')->toArray();
                        $allInGroup = collect($groupNames)->every(fn($n) => in_array($n, $selectedPermissions));
                        $someInGroup = collect($groupNames)->contains(fn($n) => in_array($n, $selectedPermissions));
                        $groupSearchText = strtolower($groupLabel . ' ' . implode(' ', $groupNames));
                    @endphp
                    <div class="rounded-lg border border-slate-200 bg-white overflow-hidden"
                        x-show="permQuery.trim() === '' || {{ json_encode($groupSearchText) }}.includes(permQuery.trim().toLowerCase())">
                        {{-- Group Header --}}
                        <button type="button" wire:click="toggleGroup('{{ $groupLabel }}')"
                            @if($name === 'super-admin') disabled @endif
                            class="w-full flex items-center justify-between px-3.5 py-2 text-left hover:bg-slate-50 transition-colors border-b border-slate-100 bg-slate-50/70 disabled:opacity-75 disabled:cursor-not-allowed">
                            <div class="flex items-center gap-2.5">
                                <span class="h-3.5 w-3.5 rounded border flex items-center justify-center flex-shrink-0 transition-colors
                                    {{ $allInGroup ? 'bg-indigo-600 border-indigo-600 text-white' : ($someInGroup ? 'bg-indigo-100 border-indigo-300' : 'bg-white border-slate-300') }}">
                                    @if ($allInGroup)
                                        <svg class="h-2.5 w-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                        </svg>
                                    @elseif($someInGroup)
                                        <span class="h-1.5 w-1.5 rounded-sm bg-indigo-600 block"></span>
                                    @endif
                                </span>
                                <span class="text-xs font-semibold text-slate-800">{{ $groupLabel }}</span>
                                <span class="font-mono text-[11px] text-slate-500 tabular-nums">
                                    {{ collect($groupNames)->intersect($selectedPermissions)->count() }}/{{ count($groupNames) }}
                                </span>
                            </div>
                        </button>

                        {{-- Permission checkboxes --}}
                        <div class="p-3 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 bg-white">
                            @foreach ($groupPerms as $perm)
                                @php
                                    $parts = explode('.', $perm->name, 2);
                                    $action = $parts[1] ?? $perm->name;
                                    $actionLabel = ucwords(str_replace('-', ' ', $action));
                                    $permSearch = strtolower($groupLabel . ' ' . $perm->name . ' ' . $actionLabel);
                                @endphp
                                <label
                                    x-show="permQuery.trim() === '' || {{ json_encode($permSearch) }}.includes(permQuery.trim().toLowerCase())"
                                    class="flex items-start gap-2 cursor-pointer p-1.5 rounded-md hover:bg-slate-50 transition-colors @if($name === 'super-admin') opacity-75 @endif">
                                    <input type="checkbox" value="{{ $perm->name }}" wire:model.defer="selectedPermissions"
                                        @if($name === 'super-admin') disabled @endif
                                        class="mt-0.5 h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 disabled:cursor-not-allowed">
                                    <div class="min-w-0">
                                        <div class="text-xs font-medium text-slate-800">{{ $actionLabel }}</div>
                                        <div class="text-[11px] text-slate-400 font-mono truncate">{{ $perm->name }}</div>
                                    </div>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            @error('selectedPermissions')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
            <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Save Changes</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>
</div>
