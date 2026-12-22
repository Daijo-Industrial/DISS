<div class="space-y-5">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Assets</h1>
            <p class="text-sm text-slate-500 mt-0.5">Central inventory of company hardware and IT endpoints.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                onclick="window.openItamQrScanner && window.openItamQrScanner()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition cursor-pointer"
            >
                <i class="bi bi-qr-code-scan"></i>
                Scan QR
            </button>
            <button
                type="button"
                wire:click="printFilteredLabels"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition disabled:opacity-60 cursor-pointer"
            >
                <i class="bi bi-printer"></i>
                Print Labels
            </button>
            <button
                type="button"
                wire:click="openImportModal"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition cursor-pointer"
            >
                <i class="bi bi-upload"></i>
                Import
            </button>
            <button
                type="button"
                wire:click="export"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition cursor-pointer"
            >
                <i class="bi bi-download"></i>
                Export
            </button>
            <button
                type="button"
                wire:click="showAddForm"
                class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition cursor-pointer"
            >
                <i class="bi bi-plus-lg"></i>
                Add Asset
            </button>
        </div>
    </div>

    <!-- Flash Message -->
    @if (session()->has('message'))
        <div class="px-4 py-2.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-2">
            <i class="bi bi-check-circle text-emerald-600"></i>
            <span>{{ session('message') }}</span>
        </div>
    @endif

    <!-- Status Pill Tabs -->
    <div class="flex flex-wrap items-center gap-1.5">
        @php
            $statusTabs = [
                'all' => ['label' => 'All', 'count' => $statusCounts['all'] ?? 0, 'dot' => null],
                'in_stock' => ['label' => 'In Stock', 'count' => $statusCounts['in_stock'] ?? 0, 'dot' => 'bg-emerald-500'],
                'assigned' => ['label' => 'Assigned', 'count' => $statusCounts['assigned'] ?? 0, 'dot' => 'bg-blue-500'],
                'maintenance' => ['label' => 'Maintenance', 'count' => $statusCounts['maintenance'] ?? 0, 'dot' => 'bg-amber-500'],
                'retired' => ['label' => 'Retired', 'count' => $statusCounts['retired'] ?? 0, 'dot' => 'bg-slate-400'],
            ];
            $currentTab = $selectedStatus === '' ? 'all' : $selectedStatus;
        @endphp
        @foreach($statusTabs as $key => $tab)
            <button
                type="button"
                wire:click="setStatusFilter('{{ $key }}')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md text-xs font-medium border transition cursor-pointer {{ $currentTab === $key ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50 hover:text-slate-900' }}"
            >
                @if($tab['dot'])
                    <span class="w-1.5 h-1.5 rounded-full {{ $currentTab === $key ? 'bg-white' : $tab['dot'] }}"></span>
                @endif
                <span>{{ $tab['label'] }}</span>
                <span class="font-mono text-[11px] {{ $currentTab === $key ? 'text-slate-300' : 'text-slate-400' }}">{{ $tab['count'] }}</span>
            </button>
        @endforeach
    </div>

    <!-- Table Card -->
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <!-- Toolbar -->
        <div class="p-3 border-b border-slate-200 flex flex-wrap items-center gap-2 bg-slate-50/50">
            <div class="relative flex-1 min-w-[220px]">
                <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Search tag, name, serial, IP, username..."
                    class="w-full pl-8 pr-3 py-1.5 text-sm bg-white border border-slate-200 rounded-md text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"
                >
            </div>

            <select wire:model.live="selectedCategory" class="px-3 py-1.5 text-sm bg-white border border-slate-200 rounded-md text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                <option value="">All Categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>

            @php
                $activeAdvancedCount = collect([
                    $filterIpAddress,
                    $filterUsername,
                    $filterPurpose,
                    $filterOs,
                    $filterBrand,
                    $filterDepartmentId,
                ])->filter(fn ($v) => trim((string) $v) !== '')->count();
            @endphp
            <button
                type="button"
                wire:click="$toggle('showAdvancedFilters')"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium border rounded-md transition cursor-pointer {{ $showAdvancedFilters || $activeAdvancedCount > 0 ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'text-slate-700 bg-white border-slate-200 hover:bg-slate-50' }}"
            >
                <i class="bi bi-funnel"></i>
                Filters
                @if($activeAdvancedCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-indigo-600 text-white leading-none">{{ $activeAdvancedCount }}</span>
                @endif
            </button>

            <button
                type="button"
                wire:click="resetFilters"
                class="px-2.5 py-1.5 text-xs font-medium text-slate-500 hover:text-rose-600 transition cursor-pointer"
            >
                Reset
            </button>
        </div>

        <!-- Advanced Filters -->
        @if($showAdvancedFilters)
        <div id="advanced-filters" class="p-3 bg-slate-50 border-b border-slate-200 grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-2.5">
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">IP Address</label>
                <input type="text" wire:model.live.debounce.300ms="filterIpAddress" placeholder="192.168..." class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs font-mono bg-white">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Username</label>
                <input type="text" wire:model.live.debounce.300ms="filterUsername" placeholder="op-01" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Purpose</label>
                <input type="text" wire:model.live.debounce.300ms="filterPurpose" placeholder="Production" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">OS</label>
                <input type="text" wire:model.live.debounce.300ms="filterOs" placeholder="Windows 11" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Brand</label>
                <input type="text" wire:model.live.debounce.300ms="filterBrand" placeholder="Lenovo" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Department</label>
                <select wire:model.live="filterDepartmentId" class="w-full px-2.5 py-1.5 border border-slate-200 rounded-md text-xs bg-white">
                    <option value="">All...</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @endif

        <!-- Compact High-Density Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-4 py-2.5 w-10">
                            <input type="checkbox" wire:model.live="selectAll" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500" title="Select all on this page">
                        </th>
                        <th class="px-3 py-2.5">Asset</th>
                        <th class="px-3 py-2.5">Specs / Network</th>
                        <th class="px-3 py-2.5">Location &amp; Dept</th>
                        <th class="px-3 py-2.5">Assignee</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-4 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($assets as $asset)
                        @php
                            $pillMap = [
                                'in_stock' => ['label' => 'In Stock', 'dot' => 'bg-emerald-500', 'cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
                                'assigned' => ['label' => 'Assigned', 'dot' => 'bg-blue-500', 'cls' => 'bg-blue-50 text-blue-700 ring-blue-600/20'],
                                'maintenance' => ['label' => 'Maintenance', 'dot' => 'bg-amber-500', 'cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
                                'retired' => ['label' => 'Retired', 'dot' => 'bg-slate-400', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
                            ];
                            $p = $pillMap[$asset->status] ?? ['label' => ucfirst($asset->status), 'dot' => 'bg-slate-400', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition group">
                            <td class="px-4 py-2.5 align-middle">
                                <input type="checkbox" wire:model.live="selectedAssetIds" value="{{ $asset->id }}" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            </td>
                            <td class="px-3 py-2.5 align-middle">
                                <a href="{{ route('assets.show', $asset->id) }}" class="block">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-indigo-600 group-hover:underline">{{ $asset->asset_tag }}</span>
                                        <span class="text-[11px] text-slate-400">{{ $asset->category->name ?? '' }}</span>
                                    </div>
                                    <div class="font-medium text-slate-900 leading-snug">{{ $asset->name }}</div>
                                    @if($asset->serial_number)
                                        <div class="font-mono text-[11px] text-slate-400">SN: {{ $asset->serial_number }}</div>
                                    @endif
                                </a>
                            </td>
                            <td class="px-3 py-2.5 align-middle text-xs">
                                <div class="text-slate-700 font-medium">{{ $asset->brand ?? '-' }}</div>
                                @if($asset->ip_address || $asset->os)
                                    <div class="text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2">
                                        @if($asset->ip_address)
                                            <span class="font-mono text-[11px] text-slate-600">{{ $asset->ip_address }}</span>
                                        @endif
                                        @if($asset->os)
                                            <span class="text-[11px] text-slate-400">{{ $asset->os }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 align-middle text-xs">
                                <div class="text-slate-700 font-medium">{{ $asset->location->name ?? '-' }}</div>
                                <div class="text-slate-400 mt-0.5">{{ $asset->department->name ?? '-' }}</div>
                            </td>
                            <td class="px-3 py-2.5 align-middle text-xs">
                                <div class="text-slate-800 font-medium">{{ $asset->employee->name ?? $asset->assignedTo->name ?? 'Unassigned' }}</div>
                                @if($asset->username)
                                    <div class="font-mono text-[11px] text-slate-400">{{ $asset->username }}</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 align-middle">
                                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset {{ $p['cls'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $p['dot'] }}"></span>
                                    {{ $p['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-2.5 align-middle text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a href="{{ route('assets.show', $asset->id) }}" class="p-1.5 text-slate-400 hover:text-indigo-600 hover:bg-indigo-50 rounded transition" title="Open Asset Hub">
                                        <i class="bi bi-box-arrow-up-right text-xs"></i>
                                    </a>
                                    <button type="button" wire:click="edit({{ $asset->id }})" class="p-1.5 text-slate-400 hover:text-slate-900 hover:bg-slate-100 rounded transition cursor-pointer" title="Edit Asset">
                                        <i class="bi bi-pencil text-xs"></i>
                                    </button>
                                    <button type="button" wire:click="delete({{ $asset->id }})" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded transition cursor-pointer" title="Delete Asset" onclick="confirm('Delete this asset?') || event.stopImmediatePropagation()">
                                        <i class="bi bi-trash text-xs"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <i class="bi bi-inbox text-2xl text-slate-300"></i>
                                <div class="mt-2 text-sm font-medium text-slate-600">No assets match your filters</div>
                                <div class="text-xs text-slate-400 mt-0.5">Try clearing filters or adding a new asset.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/40">
            {{ $assets->links() }}
        </div>
    </div>

    <!-- Floating Bulk Action Bar -->
    @if(count($selectedAssetIds) > 0)
        <div class="fixed bottom-5 left-1/2 -translate-x-1/2 z-40">
            <div class="flex items-center gap-3 px-4 py-2.5 rounded-full bg-slate-900 text-white shadow-xl border border-slate-700 text-xs">
                <span class="font-medium">
                    <span class="font-mono font-semibold text-indigo-300">{{ count($selectedAssetIds) }}</span> selected
                </span>
                <span class="w-px h-4 bg-slate-700"></span>
                <button
                    type="button"
                    wire:click="printSelectedLabels"
                    wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-indigo-600 hover:bg-indigo-500 text-white font-semibold transition cursor-pointer"
                >
                    <i class="bi bi-printer"></i>
                    Print QR Labels
                </button>
                <button
                    type="button"
                    wire:click="clearSelection"
                    class="px-2 py-1 text-slate-300 hover:text-white transition cursor-pointer"
                >
                    Clear
                </button>
            </div>
        </div>
    @endif

    <!-- Slide-Over Drawer for Add / Edit Asset -->
    @if($showForm)
        <div class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-[1px]" wire:click="resetFields"></div>
            <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div class="w-screen max-w-xl bg-white border-l border-slate-200 shadow-2xl flex flex-col">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">
                                {{ $editingAssetId ? 'Edit Asset' : 'New Asset' }}
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">Leave Asset Tag blank on create to auto-generate one.</p>
                        </div>
                        <button type="button" wire:click="resetFields" class="p-1.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer" aria-label="Close">
                            <i class="bi bi-x-lg text-sm"></i>
                        </button>
                    </div>

                    <form wire:submit.prevent="store" class="flex-1 overflow-y-auto px-6 py-5 space-y-6">
                        <div class="space-y-3">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-1.5">Basic Information</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700">Name <span class="text-rose-500">*</span></label>
                                    <input type="text" wire:model="form.name" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                    @error('form.name') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Brand</label>
                                    <input type="text" wire:model="form.brand" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Category <span class="text-rose-500">*</span></label>
                                    <select wire:model="form.category_id" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                        <option value="">Select...</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}">{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('form.category_id') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Asset Tag</label>
                                    <input type="text" wire:model="form.asset_tag" placeholder="Auto-generated if blank" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                    @error('form.asset_tag') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Serial Number</label>
                                    <input type="text" wire:model="form.serial_number" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Status</label>
                                    <select wire:model="form.status" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                        <option value="in_stock">In Stock</option>
                                        <option value="assigned">Assigned</option>
                                        <option value="maintenance">Maintenance</option>
                                        <option value="retired">Retired</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-1.5">Assignment &amp; Location</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Location</label>
                                    <select wire:model="form.location_id" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                        <option value="">Select...</option>
                                        @foreach($locations as $location)
                                            <option value="{{ $location->id }}">{{ $location->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Department</label>
                                    <select wire:model="form.department_id" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                        <option value="">Select Department...</option>
                                        @foreach($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('form.department_id') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700">Assign To (Employee NIK)</label>
                                    <input list="employee-list" wire:model="form.assigned_to_nik" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500" placeholder="Type NIK or Name...">
                                    <datalist id="employee-list">
                                        @foreach($employees as $emp)
                                            <option value="{{ $emp->nik }}">{{ $emp->name }}</option>
                                        @endforeach
                                    </datalist>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-1.5">IT Specifications</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">IP Address</label>
                                    <input type="text" wire:model="form.ip_address" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm font-mono focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Username (Operator)</label>
                                    <input type="text" wire:model="form.username" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Purpose</label>
                                    <input type="text" wire:model="form.purpose" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Operating System</label>
                                    <input type="text" wire:model="form.os" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700">Position Image</label>
                                    <input type="file" wire:model="form.position_image" class="mt-1 block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border file:border-slate-200 file:text-xs file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100">
                                    @error('form.position_image') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                    @if ($form->position_image)
                                        @if (is_object($form->position_image))
                                            <img src="{{ $form->position_image->temporaryUrl() }}" class="mt-2 max-h-24 rounded-md border border-slate-200">
                                        @else
                                            <img src="{{ asset('storage/' . $form->position_image) }}" class="mt-2 max-h-24 rounded-md border border-slate-200">
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 border-b border-slate-100 pb-1.5">Purchase, Warranty &amp; Notes</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Purchase Date</label>
                                    <input type="date" wire:model="form.purchase_date" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Purchase Cost</label>
                                    <input type="number" step="0.01" wire:model="form.purchase_cost" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700">Warranty Expiry</label>
                                    <input type="date" wire:model="form.warranty_expiry" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-medium text-slate-700">Notes</label>
                                    <textarea wire:model="form.notes" rows="3" class="mt-1 block w-full px-3 py-2 border border-slate-300 rounded-md text-sm"></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-4 border-t border-slate-200 sticky bottom-0 bg-white pb-2">
                            <button type="button" wire:click="resetFields" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-2 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition cursor-pointer">
                                {{ $editingAssetId ? 'Save Changes' : 'Create Asset' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Import Excel Modal -->
    @if($showImportModal)
        <div class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]" wire:click="closeImportModal"></div>
            <div class="relative z-10 flex min-h-full items-center justify-center p-4">
                <div class="w-full max-w-2xl bg-white rounded-xl border border-slate-200 shadow-2xl overflow-hidden">
                    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900">Import Assets from Excel</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Bulk add assets via <span class="font-mono">.xlsx</span>, <span class="font-mono">.xls</span>, or <span class="font-mono">.csv</span>. Duplicate tags are skipped automatically.</p>
                        </div>
                        <button type="button" wire:click="closeImportModal" class="p-1.5 text-slate-400 hover:text-slate-700 rounded cursor-pointer" aria-label="Close">
                            <i class="bi bi-x-lg text-sm"></i>
                        </button>
                    </div>

                    <div class="p-6 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 p-3.5 rounded-lg bg-slate-50 border border-slate-200">
                            <div class="text-xs text-slate-600">
                                <div class="font-semibold text-slate-800">Start with the template</div>
                                <div class="mt-0.5">Required columns: <span class="font-mono font-semibold text-slate-800">name</span>, <span class="font-mono font-semibold text-slate-800">category</span>. Missing categories/locations are auto-created.</div>
                            </div>
                            <button
                                type="button"
                                wire:click="downloadImportTemplate"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-indigo-700 bg-white border border-indigo-200 rounded-md hover:bg-indigo-50 transition shrink-0 cursor-pointer"
                            >
                                <i class="bi bi-file-earmark-spreadsheet"></i>
                                Download Template
                            </button>
                        </div>

                        <form wire:submit.prevent="importAssets" class="space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-700 mb-1.5">Upload Spreadsheet</label>
                                <input
                                    type="file"
                                    wire:model="importFile"
                                    accept=".xlsx,.xls,.csv"
                                    class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-md file:border file:border-slate-200 file:text-xs file:font-semibold file:bg-slate-50 file:text-slate-700 hover:file:bg-slate-100 cursor-pointer"
                                >
                                <div wire:loading wire:target="importFile" class="mt-1.5 text-xs text-indigo-600">Uploading file...</div>
                                @error('importFile') <div class="mt-1.5 text-xs text-rose-600">{{ $message }}</div> @enderror
                            </div>

                            <div class="flex justify-end gap-2">
                                <button type="button" wire:click="closeImportModal" class="px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition cursor-pointer">
                                    Close
                                </button>
                                <button
                                    type="submit"
                                    wire:loading.attr="disabled"
                                    wire:target="importAssets,importFile"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition disabled:opacity-60 cursor-pointer"
                                >
                                    <i class="bi bi-upload" wire:loading.remove wire:target="importAssets"></i>
                                    <span wire:loading.remove wire:target="importAssets">Run Import</span>
                                    <span wire:loading wire:target="importAssets">Importing...</span>
                                </button>
                            </div>
                        </form>

                        @if($importReport)
                            <div class="border-t border-slate-200 pt-4 space-y-3">
                                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Import Summary</div>
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 text-center">
                                    <div class="p-2.5 rounded-lg bg-emerald-50 border border-emerald-200">
                                        <div class="text-lg font-semibold font-mono text-emerald-700">{{ $importReport['imported'] }}</div>
                                        <div class="text-[11px] font-medium text-emerald-700">Imported</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg {{ $importReport['skipped'] > 0 ? 'bg-amber-50 border border-amber-200' : 'bg-slate-50 border border-slate-200' }}">
                                        <div class="text-lg font-semibold font-mono {{ $importReport['skipped'] > 0 ? 'text-amber-700' : 'text-slate-600' }}">{{ $importReport['skipped'] }}</div>
                                        <div class="text-[11px] font-medium {{ $importReport['skipped'] > 0 ? 'text-amber-700' : 'text-slate-500' }}">Skipped</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-indigo-50 border border-indigo-200">
                                        <div class="text-lg font-semibold font-mono text-indigo-700">{{ $importReport['created_categories'] }}</div>
                                        <div class="text-[11px] font-medium text-indigo-700">New Categories</div>
                                    </div>
                                    <div class="p-2.5 rounded-lg bg-indigo-50 border border-indigo-200">
                                        <div class="text-lg font-semibold font-mono text-indigo-700">{{ $importReport['created_locations'] }}</div>
                                        <div class="text-[11px] font-medium text-indigo-700">New Locations</div>
                                    </div>
                                </div>

                                @if(!empty($importReport['skipped_rows']))
                                    <div class="border border-amber-200 rounded-lg overflow-hidden">
                                        <div class="px-3 py-2 bg-amber-50 text-[11px] font-semibold text-amber-800 border-b border-amber-200">
                                            Skipped Rows
                                        </div>
                                        <div class="max-h-40 overflow-y-auto">
                                            <table class="w-full text-left text-xs">
                                                <thead class="bg-slate-50 text-[10px] uppercase text-slate-500 border-b border-slate-100">
                                                    <tr>
                                                        <th class="px-3 py-1.5 w-16">Row</th>
                                                        <th class="px-3 py-1.5">Tag</th>
                                                        <th class="px-3 py-1.5">Reason</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @foreach($importReport['skipped_rows'] as $skipped)
                                                        <tr>
                                                            <td class="px-3 py-1.5 font-mono text-slate-500">#{{ $skipped['row'] }}</td>
                                                            <td class="px-3 py-1.5 font-mono text-slate-800">{{ $skipped['tag'] }}</td>
                                                            <td class="px-3 py-1.5 text-slate-600">{{ $skipped['reason'] }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                @if(!empty($importReport['warnings']))
                                    <div class="p-3 rounded-lg bg-slate-50 border border-slate-200 max-h-28 overflow-y-auto space-y-1">
                                        <div class="text-[11px] font-semibold text-slate-600">Notes</div>
                                        @foreach($importReport['warnings'] as $warning)
                                            <div class="text-[11px] text-slate-500">{{ $warning }}</div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    @include('livewire.assets.partials.qr-label-printer')
</div>
