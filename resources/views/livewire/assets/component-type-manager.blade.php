<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
            <h2 class="text-sm font-semibold text-slate-900">Component Types <span class="font-mono text-xs font-normal text-slate-400">({{ $types->total() ?? $types->count() }})</span></h2>
            <p class="text-xs text-slate-500">Standardized hardware and software component types for asset specs.</p>
        </div>
        <button wire:click="showAddForm" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition text-xs font-semibold cursor-pointer">
            <i class="bi bi-plus-lg"></i>
            Add Type
        </button>
    </div>

    @if (session()->has('message'))
        <div class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-xs font-medium">{{ session('message') }}</div>
    @endif

    <div class="grid grid-cols-1 {{ $showForm ? 'lg:grid-cols-3' : '' }} gap-4">
        <div class="{{ $showForm ? 'lg:col-span-2' : '' }} border border-slate-200 rounded-lg overflow-hidden">
            <div class="p-3 border-b border-slate-200 bg-slate-50/50">
                <input type="text" wire:model.debounce.300ms="search" placeholder="Search component type..." class="w-full sm:w-64 px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-md focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Category</th>
                            <th class="px-4 py-2.5">Name</th>
                            <th class="px-4 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($types as $type)
                            <tr class="hover:bg-slate-50 transition">
                                <td class="px-4 py-2.5">
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset {{ $type->category === 'hardware' ? 'bg-amber-50 text-amber-700 ring-amber-600/20' : 'bg-indigo-50 text-indigo-700 ring-indigo-600/20' }}">
                                        {{ ucfirst($type->category) }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 font-medium text-slate-900">{{ $type->name }}</td>
                                <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                    <button wire:click="edit({{ $type->id }})" class="text-indigo-600 hover:text-indigo-900 mr-2 font-medium cursor-pointer">Edit</button>
                                    <button wire:click="delete({{ $type->id }})" class="text-rose-600 hover:text-rose-900 font-medium cursor-pointer" onclick="confirm('Delete this component type?') || event.stopImmediatePropagation()">Delete</button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-6 text-center text-slate-400">No component types found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="px-4 py-2.5 border-t border-slate-200 bg-slate-50/40">{{ $types->links() }}</div>
        </div>

        @if($showForm)
        <div class="border border-slate-200 rounded-lg p-4 bg-slate-50 h-fit">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-3">{{ $editingComponentTypeId ? 'Edit Type' : 'Add Type' }}</h3>
            <form wire:submit.prevent="store" class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-slate-700">Category</label>
                    <select wire:model="category" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="hardware">Hardware</option>
                        <option value="software">Software</option>
                    </select>
                    @error('category') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-700">Name</label>
                    <input type="text" wire:model="name" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @error('name') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button" wire:click="resetFields" class="px-3 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-md hover:bg-slate-50 text-xs font-semibold cursor-pointer">Cancel</button>
                    <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-xs font-semibold cursor-pointer">Save</button>
                </div>
            </form>
        </div>
        @endif
    </div>
</div>
