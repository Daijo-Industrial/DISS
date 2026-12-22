<div class="p-6 bg-gray-50 min-h-screen">
    <!-- Breadcrumb -->
    <nav class="text-sm text-gray-500 mb-3 flex items-center gap-2">
        <a href="{{ route('assets.dashboard') }}" class="hover:text-indigo-600 transition">Dashboard</a>
        <span>/</span>
        <span class="text-gray-800 font-medium">Assets</span>
    </nav>

    <div class="mb-6 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
        <div>
            <h1 class="text-3xl font-bold text-gray-800">Assets</h1>
            <p class="text-gray-600">Manage your company assets. Click a tag or name to open its full hub.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if(count($selectedAssetIds) > 0)
                <button wire:click="printSelectedLabels" wire:loading.attr="disabled" class="px-4 py-2 bg-slate-800 text-white rounded-lg hover:bg-slate-900 transition flex items-center text-sm font-semibold disabled:opacity-60 cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                    </svg>
                    Print Selected ({{ count($selectedAssetIds) }})
                </button>
            @endif
            <button wire:click="printFilteredLabels" wire:loading.attr="disabled" class="px-4 py-2 bg-white text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-100 transition flex items-center text-sm font-semibold disabled:opacity-60 cursor-pointer">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V2h12v7M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v8H6v-8z" />
                </svg>
                Print All Filtered
            </button>
            <button wire:click="export" class="px-4 py-2 bg-emerald-600 text-white rounded-lg hover:bg-emerald-700 transition flex items-center text-sm font-semibold cursor-pointer">
                Export Excel
            </button>
            <button wire:click="showAddForm" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-semibold cursor-pointer">
                + Add Asset
            </button>
        </div>
    </div>

    <!-- Message -->
    @if (session()->has('message'))
        <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-lg">
            {{ session('message') }}
        </div>
    @endif

    <!-- Full-Width Table Section -->
    <div class="bg-white rounded-2xl shadow-md overflow-hidden">
        <!-- Search & Filter -->
        <div class="p-4 border-b border-gray-100 flex flex-wrap gap-3">
            <input type="text" wire:model.debounce.300ms="search" placeholder="Search name, tag, serial, IP, username..." class="flex-1 min-w-48 px-4 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500">

            <select wire:model="selectedCategory" class="px-4 py-2 border rounded-lg">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>

            <select wire:model="selectedStatus" class="px-4 py-2 border rounded-lg">
                <option value="">All Status</option>
                <option value="in_stock">In Stock</option>
                <option value="assigned">Assigned</option>
                <option value="maintenance">Maintenance</option>
                <option value="retired">Retired</option>
            </select>

            <button type="button" onclick="document.getElementById('advanced-filters').classList.toggle('hidden')" class="px-4 py-2 bg-gray-100 text-gray-700 hover:bg-gray-200 transition rounded-lg text-sm font-semibold border border-gray-200 flex items-center cursor-pointer">
                More Filters
            </button>
            <button type="button" wire:click="resetFilters" class="px-4 py-2 bg-gray-50 text-red-600 hover:bg-red-50 transition rounded-lg text-sm font-semibold border border-gray-200 cursor-pointer">
                Reset
            </button>
        </div>

        <!-- Advanced Filters Collapsible -->
        <div id="advanced-filters" class="hidden p-4 bg-gray-50 border-b border-gray-100 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3">
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase">IP Address</label>
                <input type="text" wire:model.debounce.300ms="filterIpAddress" placeholder="e.g. 192.168..." class="mt-1 w-full px-3 py-1.5 border rounded-lg text-sm bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase">Username</label>
                <input type="text" wire:model.debounce.300ms="filterUsername" placeholder="e.g. op-01" class="mt-1 w-full px-3 py-1.5 border rounded-lg text-sm bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase">Purpose</label>
                <input type="text" wire:model.debounce.300ms="filterPurpose" placeholder="e.g. Production" class="mt-1 w-full px-3 py-1.5 border rounded-lg text-sm bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase">OS</label>
                <input type="text" wire:model.debounce.300ms="filterOs" placeholder="e.g. Windows 10" class="mt-1 w-full px-3 py-1.5 border rounded-lg text-sm bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase">Brand</label>
                <input type="text" wire:model.debounce.300ms="filterBrand" placeholder="e.g. Lenovo" class="mt-1 w-full px-3 py-1.5 border rounded-lg text-sm bg-white">
            </div>
            <div>
                <label class="block text-xs font-bold text-gray-500 uppercase">Department</label>
                <select wire:model="filterDepartmentId" class="mt-1 w-full px-3 py-1.5 border rounded-lg text-sm bg-white">
                    <option value="">All...</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-50 text-gray-600 uppercase text-sm">
                    <tr>
                        <th class="px-4 py-3 w-10">
                            <input type="checkbox" wire:model.live="selectAll" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" title="Select all on this page">
                        </th>
                        <th class="px-4 py-3">Tag</th>
                        <th class="px-4 py-3">Name</th>
                        <th class="px-4 py-3">Brand</th>
                        <th class="px-4 py-3">Category</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Location</th>
                        <th class="px-4 py-3">Assigned To</th>
                        <th class="px-4 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($assets as $asset)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <input type="checkbox" wire:model.live="selectedAssetIds" value="{{ $asset->id }}" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            </td>
                            <td class="px-4 py-3 font-mono text-sm">
                                <a href="{{ route('assets.show', $asset->id) }}" class="text-indigo-600 hover:text-indigo-900 hover:underline font-semibold">
                                    {{ $asset->asset_tag }}
                                </a>
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('assets.show', $asset->id) }}" class="text-gray-800 hover:text-indigo-600 font-medium">
                                    {{ $asset->name }}
                                </a>
                                @if($asset->serial_number)
                                    <div class="text-xs text-gray-400 font-mono">{{ $asset->serial_number }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600 text-sm">{{ $asset->brand ?? '-' }}</td>
                            <td class="px-4 py-3 text-gray-600 text-sm">{{ $asset->category->name ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $statusMap = [
                                        'in_stock'    => ['label' => 'In Stock',    'class' => 'bg-green-100 text-green-700'],
                                        'assigned'    => ['label' => 'Assigned',    'class' => 'bg-blue-100 text-blue-700'],
                                        'maintenance' => ['label' => 'Maintenance', 'class' => 'bg-yellow-100 text-yellow-700'],
                                        'retired'     => ['label' => 'Retired',     'class' => 'bg-gray-100 text-gray-600'],
                                    ];
                                    $s = $statusMap[$asset->status] ?? ['label' => $asset->status, 'class' => 'bg-gray-100 text-gray-600'];
                                @endphp
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $s['class'] }}">
                                    {{ $s['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $asset->location->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $asset->employee->name ?? $asset->assignedTo->name ?? '-' }}</td>
                            <td class="px-4 py-3 text-sm font-medium whitespace-nowrap">
                                <a href="{{ route('assets.show', $asset->id) }}" class="text-green-600 hover:text-green-900 mr-3">View</a>
                                <button wire:click="edit({{ $asset->id }})" class="text-indigo-600 hover:text-indigo-900 mr-3 cursor-pointer">Edit</button>
                                <button wire:click="delete({{ $asset->id }})" class="text-red-600 hover:text-red-900 cursor-pointer" onclick="confirm('Are you sure?') || event.stopImmediatePropagation()">Delete</button>
                            </td>
                        </tr>
                    @endforeach

                    @if($assets->isEmpty())
                        <tr>
                            <td colspan="9" class="px-4 py-8 text-center text-gray-400">No assets found.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
        <div class="p-4">
            {{ $assets->links() }}
        </div>
    </div>

    <!-- Slide-Over Drawer for Add / Edit Asset -->
    @if($showForm)
        <div class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-gray-900/50 transition-opacity" wire:click="resetFields"></div>
            <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div class="w-screen max-w-xl bg-white shadow-2xl flex flex-col">
                    <!-- Drawer Header -->
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-gray-50">
                        <div>
                            <h2 class="text-xl font-bold text-gray-800">
                                {{ $editingAssetId ? 'Edit Asset' : 'Add Asset' }}
                            </h2>
                            <p class="text-xs text-gray-500 mt-0.5">Leave Asset Tag blank on create to auto-generate one.</p>
                        </div>
                        <button type="button" wire:click="resetFields" class="text-gray-400 hover:text-gray-700 text-2xl leading-none px-2 cursor-pointer" aria-label="Close">
                            &times;
                        </button>
                    </div>

                    <!-- Drawer Body -->
                    <form wire:submit.prevent="store" class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
                        <!-- Section 1: Basic Info -->
                        <div class="space-y-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-600 border-b border-gray-100 pb-1">Basic Information</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Name <span class="text-red-500">*</span></label>
                                    <input type="text" wire:model="form.name" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    @error('form.name') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Brand</label>
                                    <input type="text" wire:model="form.brand" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    @error('form.brand') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Category <span class="text-red-500">*</span></label>
                                    <select wire:model="form.category_id" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                                        <option value="">Select...</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('form.category_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Asset Tag</label>
                                    <input type="text" wire:model="form.asset_tag" placeholder="Auto-generated if blank" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm font-mono">
                                    @error('form.asset_tag') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Serial Number</label>
                                    <input type="text" wire:model="form.serial_number" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm font-mono">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Status</label>
                                    <select wire:model="form.status" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                                        <option value="in_stock">In Stock</option>
                                        <option value="assigned">Assigned</option>
                                        <option value="maintenance">Maintenance</option>
                                        <option value="retired">Retired</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section 2: Assignment & Location -->
                        <div class="space-y-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-600 border-b border-gray-100 pb-1">Assignment &amp; Location</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Location</label>
                                    <select wire:model="form.location_id" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                                        <option value="">Select...</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Department</label>
                                    <select wire:model="form.department_id" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm bg-white">
                                        <option value="">Select Department...</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('form.department_id') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Assign To (Employee NIK)</label>
                                    <input list="employee-list" wire:model="form.assigned_to_nik" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm" placeholder="Type NIK or Name...">
                                    <datalist id="employee-list">
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->nik }}">{{ $emp->name }}</option>
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>
                        </div>

                        <!-- Section 3: IT Specs -->
                        <div class="space-y-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-600 border-b border-gray-100 pb-1">IT Specifications</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">IP Address</label>
                                    <input type="text" wire:model="form.ip_address" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm font-mono">
                                    @error('form.ip_address') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Username (Operator)</label>
                                    <input type="text" wire:model="form.username" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    @error('form.username') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Purpose</label>
                                    <input type="text" wire:model="form.purpose" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    @error('form.purpose') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Operating System</label>
                                    <input type="text" wire:model="form.os" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                    @error('form.os') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Position Image</label>
                                    <input type="file" wire:model="form.position_image" class="mt-1 block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    @error('form.position_image') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                                    @if ($form->position_image)
                                        @if (is_object($form->position_image))
                                            <div class="mt-2 text-xs text-gray-500">Preview: <img src="{{ $form->position_image->temporaryUrl() }}" class="mt-1 max-h-24 rounded shadow"></div>
                                        @else
                                            <div class="mt-2 text-xs text-gray-500">Current Image: <img src="{{ asset('storage/' . $form->position_image) }}" class="mt-1 max-h-24 rounded shadow"></div>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Section 4: Purchase & Warranty -->
                        <div class="space-y-4">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-indigo-600 border-b border-gray-100 pb-1">Purchase, Warranty &amp; Notes</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Purchase Date</label>
                                    <input type="date" wire:model="form.purchase_date" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700">Purchase Cost</label>
                                    <input type="number" step="0.01" wire:model="form.purchase_cost" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Warranty Expiry</label>
                                    <input type="date" wire:model="form.warranty_expiry" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-sm font-medium text-gray-700">Notes</label>
                                    <textarea wire:model="form.notes" rows="3" class="mt-1 block w-full px-3 py-2 border rounded-lg focus:ring-indigo-500 focus:border-indigo-500 text-sm"></textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Sticky Footer inside form -->
                        <div class="flex justify-end space-x-2 pt-4 border-t border-gray-200 sticky bottom-0 bg-white pb-2">
                            <button type="button" wire:click="resetFields" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition text-sm font-medium cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm font-semibold cursor-pointer">
                                {{ $editingAssetId ? 'Save Changes' : 'Create Asset' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.assets.partials.qr-label-printer')
</div>
