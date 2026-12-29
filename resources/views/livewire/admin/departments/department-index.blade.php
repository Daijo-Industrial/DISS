<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Departments" :subtitle="number_format($departments->total()) . ' departments configured'">
        <x-slot:actions>
            @can('department.create')
                <button type="button" wire:click="openCreateModal" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                    <i class="bi bi-plus-lg text-xs" wire:loading.remove wire:target="openCreateModal"></i>
                    <i class="bi bi-arrow-repeat text-xs animate-spin hidden" wire:loading.class.remove="hidden" wire:target="openCreateModal"></i>
                    New Department
                </button>
            @endcan
        </x-slot:actions>
    </x-console.page-header>

    {{-- Integrated Data Table Card --}}
    <div class="overflow-hidden rounded-lg border border-slate-200 bg-white">
        {{-- Toolbar --}}
        <div class="p-3 border-b border-slate-200 bg-slate-50/70 flex flex-col lg:flex-row gap-3 justify-between items-center">
            <div class="relative w-full lg:w-80">
                <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" wire:model.live.debounce.400ms="search"
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-white pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                    placeholder="Search code or name...">
            </div>

            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto justify-end">
                <select wire:model.live="branchFilter"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">All branches</option>
                    <option value="JAKARTA">Jakarta</option>
                    <option value="KARAWANG">Karawang</option>
                </select>

                <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium text-slate-700">
                    <input type="checkbox" wire:model.live="onlyActive" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Active only
                </label>

                <select wire:model.live="perPage"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="10">10 / page</option>
                    <option value="25">25 / page</option>
                    <option value="50">50 / page</option>
                </select>
            </div>
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto custom-scrollbar">
            <table class="min-w-full text-left text-[13px] whitespace-nowrap">
                <thead class="bg-slate-50 text-slate-500 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-3 py-2.5">Code</th>
                        <th class="px-3 py-2.5">Department Name</th>
                        <th class="px-3 py-2.5">Branch</th>
                        <th class="px-3 py-2.5">Dept No</th>
                        <th class="px-3 py-2.5 text-center">Status</th>
                        <th class="px-3 py-2.5 text-right"><span class="sr-only">Actions</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($departments as $dept)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-3 py-2.5 font-mono text-xs font-medium text-slate-900">
                                {{ $dept->code }}
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="font-medium text-slate-900">{{ $dept->name }}</span>
                                @if ($dept->is_office)
                                    <span class="ml-1.5 text-[11px] text-slate-400">· HO</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="inline-flex items-center rounded px-1.5 py-0.5 text-[11px] font-medium bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ $dept->branch }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-xs text-slate-600 font-mono tabular-nums">
                                {{ $dept->dept_no }}
                            </td>
                            <td class="px-3 py-2.5 text-center">
                                <x-console.status-badge :tone="$dept->is_active ? 'success' : 'neutral'">
                                    {{ $dept->is_active ? 'Active' : 'Inactive' }}
                                </x-console.status-badge>
                            </td>
                            <td class="px-3 py-2.5 text-right space-x-0.5">
                                @can('department.update')
                                    <div class="inline-flex items-center justify-end gap-0.5">
                                        <div x-data="{ open: false }">
                                            <button type="button" @click="open = true"
                                                class="p-1.5 text-slate-400 hover:text-slate-700 hover:bg-slate-100 rounded-md transition-colors"
                                                title="{{ $dept->is_active ? 'Deactivate' : 'Activate' }}">
                                                <i class="bi {{ $dept->is_active ? 'bi-slash-circle' : 'bi-check-circle' }} text-xs"></i>
                                            </button>
                                            <template x-teleport="body">
                                                <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40" x-transition.opacity>
                                                    <div @click.away="open = false" class="bg-white rounded-lg border border-slate-200 shadow-lg w-full max-w-sm p-5 space-y-3">
                                                        <div>
                                                            <h3 class="text-sm font-semibold text-slate-900">{{ $dept->is_active ? 'Deactivate Department?' : 'Activate Department?' }}</h3>
                                                            <p class="text-xs text-slate-500 mt-1">{{ $dept->is_active ? 'Prevents use in new records.' : 'Allows use in new records again.' }}</p>
                                                        </div>
                                                        <div class="flex items-center justify-end gap-2 pt-2">
                                                            <button type="button" @click="open = false" class="h-8 px-3 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition-colors">Cancel</button>
                                                            <button type="button" @click="open = false; $wire.toggleStatus({{ $dept->id }})"
                                                                class="h-8 px-3 text-xs font-medium text-white {{ $dept->is_active ? 'bg-rose-600 hover:bg-rose-700' : 'bg-indigo-600 hover:bg-indigo-700' }} rounded-md transition-colors">
                                                                {{ $dept->is_active ? 'Deactivate' : 'Activate' }}
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                        <button type="button" wire:click="openEditModal({{ $dept->id }})"
                                            class="p-1.5 text-slate-400 hover:text-indigo-600 hover:bg-slate-100 rounded-md transition-colors"
                                            title="Edit Department">
                                            <i class="bi bi-pencil text-xs"></i>
                                        </button>
                                    </div>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center">
                                <p class="text-xs text-slate-500 mb-3">No departments found.</p>
                                @can('department.create')
                                    <button type="button" wire:click="openCreateModal"
                                        class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors">
                                        Add Department
                                    </button>
                                @endcan
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($departments->hasPages())
            <div class="border-t border-slate-200 bg-slate-50 px-3.5 py-2.5">
                {{ $departments->links() }}
            </div>
        @endif
    </div>

    {{-- Modal --}}
    <x-modal wire:model="showModal" maxWidth="md">
        <div class="p-5">
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-sm font-semibold text-slate-900">
                    {{ $editingId ? 'Edit Department' : 'New Department' }}
                </h2>
                <button type="button" wire:click="$set('showModal', false)"
                    class="text-slate-400 hover:text-slate-700 p-1 rounded-md hover:bg-slate-100 transition-colors">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <form wire:submit.prevent="save" class="space-y-4">
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="code" class="block text-xs font-medium text-slate-700 mb-1">
                            Dept Code <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model.defer="code" id="code" autofocus
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        @error('code')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="dept_no" class="block text-xs font-medium text-slate-700 mb-1">
                            Dept No <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" wire:model.defer="dept_no" id="dept_no"
                            class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        @error('dept_no')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="name" class="block text-xs font-medium text-slate-700 mb-1">
                        Department Name <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" wire:model.defer="name" id="name"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @error('name')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="branch" class="block text-xs font-medium text-slate-700 mb-1">
                        Branch <span class="text-rose-500">*</span>
                    </label>
                    <select wire:model.defer="branch" id="branch"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="JAKARTA">Jakarta</option>
                        <option value="KARAWANG">Karawang</option>
                    </select>
                    @error('branch')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-slate-200">
                    <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium text-slate-700">
                        <input type="checkbox" wire:model.defer="is_active" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        Active
                    </label>

                    <div class="flex gap-2">
                        <button type="button" wire:click="$set('showModal', false)"
                            class="h-8 px-3 rounded-md border border-slate-200 bg-white text-slate-700 text-xs font-medium hover:bg-slate-50 transition-colors">
                            Cancel
                        </button>
                        <button type="submit" wire:loading.attr="disabled" wire:target="save"
                            class="inline-flex items-center gap-1.5 h-8 rounded-md bg-indigo-600 px-3 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                            <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save Changes' : 'Create' }}</span>
                            <span wire:loading wire:target="save">Saving...</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </x-modal>
</div>
