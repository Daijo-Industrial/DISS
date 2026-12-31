<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Create Role">
        <x-slot:actions>
            <a href="{{ route('admin.roles.index') }}"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                <i class="bi bi-arrow-left text-xs"></i>
                Roles
            </a>
        </x-slot:actions>
    </x-console.page-header>

    <form wire:submit.prevent="save" class="space-y-5 max-w-5xl bg-white p-5 rounded-lg border border-slate-200">
        {{-- Role Details --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="name" class="block text-xs font-medium text-slate-700 mb-1">
                    Role Name <span class="text-rose-500">*</span>
                </label>
                <input type="text" wire:model="name" id="name" autofocus
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs font-mono text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                    placeholder="e.g. finance-manager">
                @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="description" class="block text-xs font-medium text-slate-700 mb-1">
                    Description
                </label>
                <input type="text" wire:model="description" id="description" maxlength="255"
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-900 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                    placeholder="Optional short description">
                @error('description')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>

        {{-- Permission Matrix --}}
        <div>
            <x-admin.permission-matrix
                :groups="$this->permissionGroups"
            />
            @error('selectedPermissions')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
            @error('selectedPermissions.*')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-end gap-2 border-t border-slate-200 pt-4">
            <a href="{{ route('admin.roles.index') }}" class="inline-flex items-center h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                Cancel
            </a>
            <button type="submit" wire:loading.attr="disabled" wire:target="save" class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                <span wire:loading.remove wire:target="save">Create Role</span>
                <span wire:loading wire:target="save">Saving...</span>
            </button>
        </div>
    </form>
</div>
