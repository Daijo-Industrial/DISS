<div class="space-y-5">
    @php
        $pillMap = [
            'in_stock' => ['label' => 'In Stock', 'dot' => 'bg-emerald-500', 'cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
            'assigned' => ['label' => 'Assigned', 'dot' => 'bg-blue-500', 'cls' => 'bg-blue-50 text-blue-700 ring-blue-600/20'],
            'maintenance' => ['label' => 'Maintenance', 'dot' => 'bg-amber-500', 'cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
            'retired' => ['label' => 'Retired', 'dot' => 'bg-slate-400', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
        ];
        $statusInfo = $pillMap[$asset->status] ?? ['label' => ucfirst($asset->status), 'dot' => 'bg-slate-400', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];

        $componentsCount = $asset->components->count();
        $pendingServicesCount = $asset->serviceRecords->whereNull('action_date')->count();
        $servicesCount = $asset->serviceRecords->count();
        $reportsCount = $asset->maintenanceReports->count();
    @endphp

    <!-- Breadcrumb -->
    <nav class="text-xs text-slate-500 flex items-center gap-1.5">
        <a href="{{ route('assets.dashboard') }}" class="hover:text-indigo-600 transition">Dashboard</a>
        <i class="bi bi-chevron-right text-[10px] text-slate-400"></i>
        <a href="{{ route('assets.manage') }}" class="hover:text-indigo-600 transition">Assets</a>
        <i class="bi bi-chevron-right text-[10px] text-slate-400"></i>
        <span class="font-mono font-medium text-slate-800">{{ $asset->asset_tag }}</span>
    </nav>

    <!-- Header -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-semibold tracking-tight text-slate-900">{{ $asset->name }}</h1>
                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 text-xs font-medium rounded-full ring-1 ring-inset {{ $statusInfo['cls'] }}">
                    <span class="w-1.5 h-1.5 rounded-full {{ $statusInfo['dot'] }}"></span>
                    {{ $statusInfo['label'] }}
                </span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                <span class="font-mono font-semibold text-slate-700">{{ $asset->asset_tag }}</span>
                @if($asset->category)
                    <span><i class="bi bi-tag mr-1 text-slate-400"></i>{{ $asset->category->name }}</span>
                @endif
                @if($asset->location)
                    <span><i class="bi bi-geo-alt mr-1 text-slate-400"></i>{{ $asset->location->name }}</span>
                @endif
                @if($asset->department)
                    <span><i class="bi bi-building mr-1 text-slate-400"></i>{{ $asset->department->name }}</span>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                wire:click="showAddServiceForm"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition cursor-pointer"
            >
                <i class="bi bi-wrench-adjustable"></i>
                Log Service
            </button>
            <a
                href="{{ route('assets.maintenance-reports', ['create' => 1, 'asset_id' => $asset->id]) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition"
            >
                <i class="bi bi-clipboard2-plus"></i>
                New Maintenance Report
            </a>
            <a
                href="{{ route('assets.manage') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-slate-600 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition"
            >
                <i class="bi bi-arrow-left"></i>
                Back
            </a>
        </div>
    </div>

    <!-- Underlined Tabs -->
    <div class="border-b border-slate-200">
        <nav class="-mb-px flex flex-wrap gap-1" aria-label="Asset detail tabs">
            <button
                type="button"
                wire:click="setTab('overview')"
                class="px-3.5 py-2.5 text-sm font-medium border-b-2 transition cursor-pointer {{ $activeTab === 'overview' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}"
            >
                Overview
            </button>
            <button
                type="button"
                wire:click="setTab('components')"
                class="px-3.5 py-2.5 text-sm font-medium border-b-2 transition cursor-pointer inline-flex items-center gap-1.5 {{ $activeTab === 'components' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}"
            >
                Components
                <span class="px-1.5 py-0.5 text-[11px] font-mono rounded-full {{ $activeTab === 'components' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">{{ $componentsCount }}</span>
            </button>
            <button
                type="button"
                wire:click="setTab('services')"
                class="px-3.5 py-2.5 text-sm font-medium border-b-2 transition cursor-pointer inline-flex items-center gap-1.5 {{ $activeTab === 'services' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}"
            >
                Service Records
                <span class="px-1.5 py-0.5 text-[11px] font-mono rounded-full {{ $activeTab === 'services' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">{{ $servicesCount }}</span>
                @if($pendingServicesCount > 0)
                    <span class="px-1.5 py-0.5 text-[10px] font-semibold rounded-full bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/20">
                        {{ $pendingServicesCount }} pending
                    </span>
                @endif
            </button>
            <button
                type="button"
                wire:click="setTab('maintenance')"
                class="px-3.5 py-2.5 text-sm font-medium border-b-2 transition cursor-pointer inline-flex items-center gap-1.5 {{ $activeTab === 'maintenance' ? 'border-indigo-600 text-indigo-600' : 'border-transparent text-slate-500 hover:text-slate-800 hover:border-slate-300' }}"
            >
                Maintenance Reports
                <span class="px-1.5 py-0.5 text-[11px] font-mono rounded-full {{ $activeTab === 'maintenance' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">{{ $reportsCount }}</span>
            </button>
        </nav>
    </div>

    <!-- TAB: OVERVIEW -->
    @if($activeTab === 'overview')
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- QR & Quick Summary Card -->
        <div class="bg-white rounded-lg border border-slate-200 p-5 flex flex-col items-center h-fit">
            <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                @php
                    try {
                        $qrCodeObj = new \Endroid\QrCode\QrCode(
                            data: $asset->asset_tag,
                            errorCorrectionLevel: \Endroid\QrCode\ErrorCorrectionLevel::High,
                            size: 150,
                            margin: 5
                        );
                        $writer = new \Endroid\QrCode\Writer\PngWriter();
                        $qrCodeResult = $writer->write($qrCodeObj);
                        $qrCodeBase64 = base64_encode($qrCodeResult->getString());
                    } catch (\Exception $e) {
                        $qrCodeBase64 = null;
                    }
                @endphp

                @if(!$qrCodeBase64)
                    <div class="text-rose-500 text-xs p-4">Error generating QR Code.</div>
                @else
                    <img src="data:image/png;base64,{{ $qrCodeBase64 }}" alt="QR Code" class="w-36 h-36">
                @endif
            </div>

            <div class="mt-3 text-center">
                <div class="text-sm font-semibold text-slate-900 font-mono">{{ $asset->asset_tag }}</div>
                <p class="text-xs text-slate-500 mt-0.5">30×20mm physical asset sticker</p>
                @if($qrCodeBase64)
                    <button
                        type="button"
                        onclick="printAssetQrLabel(this.dataset.qr, this.dataset.tag, this.dataset.name)"
                        data-qr="{{ $qrCodeBase64 }}"
                        data-tag="{{ $asset->asset_tag }}"
                        data-name="{{ $asset->name }}"
                        class="mt-3 inline-flex items-center gap-1.5 px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-md hover:bg-slate-800 transition cursor-pointer"
                    >
                        <i class="bi bi-printer"></i>
                        Print Label
                    </button>
                @endif
            </div>

            <dl class="mt-5 w-full border-t border-slate-200 pt-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Serial Number</dt>
                    <dd class="font-mono font-medium text-slate-900">{{ $asset->serial_number ?? '-' }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Purchase Date</dt>
                    <dd class="font-mono text-slate-700">{{ optional($asset->purchase_date)->format('Y-m-d') ?? '-' }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Purchase Cost</dt>
                    <dd class="font-mono text-slate-700">{{ $asset->purchase_cost ? '$' . number_format($asset->purchase_cost, 2) : '-' }}</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-slate-500">Warranty Expiry</dt>
                    <dd class="font-mono font-medium text-slate-900">{{ optional($asset->warranty_expiry)->format('Y-m-d') ?? '-' }}</dd>
                </div>
            </dl>
        </div>

        <!-- Specifications & Metadata -->
        <div class="lg:col-span-2 space-y-5">
            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-slate-200 bg-slate-50/50">
                    <h2 class="text-sm font-semibold text-slate-900">Asset &amp; IT Specifications</h2>
                </div>
                <dl class="grid grid-cols-1 sm:grid-cols-2 divide-y sm:divide-y-0 sm:gap-x-0 text-sm">
                    @php
                        $fields = [
                            ['label' => 'Asset Name', 'value' => $asset->name, 'mono' => false],
                            ['label' => 'Brand', 'value' => $asset->brand ?? '-', 'mono' => false],
                            ['label' => 'Category', 'value' => $asset->category->name ?? '-', 'mono' => false],
                            ['label' => 'Location', 'value' => $asset->location->name ?? '-', 'mono' => false],
                            ['label' => 'Assigned To', 'value' => $asset->employee->name ?? $asset->assignedTo->name ?? $asset->assigned_to_nik ?? 'Unassigned', 'mono' => false],
                            ['label' => 'Department', 'value' => $asset->department->name ?? '-', 'mono' => false],
                            ['label' => 'IP Address', 'value' => $asset->ip_address ?? '-', 'mono' => true],
                            ['label' => 'Username / Operator', 'value' => $asset->username ?? '-', 'mono' => true],
                            ['label' => 'Operating System', 'value' => $asset->os ?? '-', 'mono' => false],
                            ['label' => 'Purpose', 'value' => $asset->purpose ?? '-', 'mono' => false],
                        ];
                    @endphp
                    @foreach($fields as $field)
                        <div class="px-5 py-3 border-b border-slate-100">
                            <dt class="text-[11px] font-medium uppercase tracking-wider text-slate-400">{{ $field['label'] }}</dt>
                            <dd class="mt-0.5 text-slate-900 font-medium {{ $field['mono'] ? 'font-mono text-xs' : '' }}">{{ $field['value'] }}</dd>
                        </div>
                    @endforeach
                </dl>
                <div class="px-5 py-4 bg-slate-50/40">
                    <div class="text-[11px] font-medium uppercase tracking-wider text-slate-400 mb-1">Notes</div>
                    <div class="text-sm text-slate-700 whitespace-pre-line">{{ $asset->notes ?: 'No notes recorded.' }}</div>
                </div>
            </div>

            @if($asset->position_image)
                <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                    <div class="px-5 py-3 border-b border-slate-200 bg-slate-50/50">
                        <h2 class="text-sm font-semibold text-slate-900">Position Photo</h2>
                    </div>
                    <div class="p-5">
                        <img src="{{ asset('storage/' . $asset->position_image) }}" alt="Position Image" class="max-w-md rounded-lg border border-slate-200">
                    </div>
                </div>
            @endif
        </div>
    </div>
    @endif

    <!-- TAB: COMPONENTS -->
    @if($activeTab === 'components')
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/50">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Hardware &amp; Software Inventory</h2>
                <p class="text-xs text-slate-500">Installed parts and software licenses attached to this asset.</p>
            </div>
            <button wire:click="showAddComponentForm" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition text-xs font-semibold cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                Add Component
            </button>
        </div>

        <div class="p-5 space-y-5">
            @if(session()->has('component_message'))
                <div class="px-3.5 py-2.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-xs font-medium">
                    {{ session('component_message') }}
                </div>
            @endif

            @if($showComponentForm)
                <div class="p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-3">
                        {{ $editingComponentId ? 'Edit Component' : 'Add Component' }}
                    </h3>
                    <form wire:submit.prevent="saveComponent" class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Type</label>
                                <select wire:model="componentType" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                    <option value="hardware">Hardware</option>
                                    <option value="software">Software</option>
                                </select>
                                @error('componentType') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Type Name</label>
                                <select wire:model="componentTypeName" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                    <option value="">Select type...</option>
                                    @if($componentType === 'hardware')
                                        @foreach($hardwareTypes as $ht)
                                            <option value="{{ $ht->name }}">{{ $ht->name }}</option>
                                        @endforeach
                                    @else
                                        @foreach($softwareTypes as $st)
                                            <option value="{{ $st->name }}">{{ $st->name }}</option>
                                        @endforeach
                                    @endif
                                </select>
                                @error('componentTypeName') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Name / Spec</label>
                                <input type="text" wire:model="componentName" placeholder="e.g. 16GB DDR4" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                @error('componentName') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Brand</label>
                                <input type="text" wire:model="componentBrand" placeholder="e.g. Corsair" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                            </div>
                            @if($componentType === 'hardware')
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Serial Number</label>
                                    <input type="text" wire:model="componentSerialNumber" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm font-mono bg-white">
                                </div>
                            @else
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">License Key</label>
                                    <input type="text" wire:model="componentLicense" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm font-mono bg-white">
                                </div>
                            @endif
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Remark</label>
                                <input type="text" wire:model="componentRemark" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="resetComponentFields" class="px-3 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-md hover:bg-slate-50 text-xs font-semibold cursor-pointer">Cancel</button>
                            <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-xs font-semibold cursor-pointer">Save Component</button>
                        </div>
                    </form>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- Hardware -->
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <i class="bi bi-cpu text-slate-400"></i>
                        Hardware Components
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-100 text-slate-500">
                            <tr>
                                <th class="px-4 py-2 font-medium">Type</th>
                                <th class="px-3 py-2 font-medium">Spec</th>
                                <th class="px-3 py-2 font-medium">Serial</th>
                                <th class="px-4 py-2 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($asset->components->where('component_type', 'hardware') as $comp)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $comp->type_name }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ $comp->name }} @if($comp->brand)<span class="text-slate-400">· {{ $comp->brand }}</span>@endif</td>
                                    <td class="px-3 py-2.5 font-mono text-slate-500">{{ $comp->serial_number ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                        <button wire:click="editComponent({{ $comp->id }})" class="text-indigo-600 hover:text-indigo-900 mr-2 cursor-pointer">Edit</button>
                                        <button wire:click="deleteComponent({{ $comp->id }})" class="text-rose-600 hover:text-rose-900 cursor-pointer" onclick="confirm('Delete component?') || event.stopImmediatePropagation()">Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No hardware components recorded.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Software -->
                <div class="border border-slate-200 rounded-lg overflow-hidden">
                    <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-slate-600">
                        <i class="bi bi-window-stack text-slate-400"></i>
                        Installed Software
                    </div>
                    <table class="w-full text-left text-xs">
                        <thead class="border-b border-slate-100 text-slate-500">
                            <tr>
                                <th class="px-4 py-2 font-medium">Type</th>
                                <th class="px-3 py-2 font-medium">Software</th>
                                <th class="px-3 py-2 font-medium">License</th>
                                <th class="px-4 py-2 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($asset->components->where('component_type', 'software') as $comp)
                                <tr class="hover:bg-slate-50 transition">
                                    <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $comp->type_name }}</td>
                                    <td class="px-3 py-2.5 text-slate-600">{{ $comp->name }} @if($comp->brand)<span class="text-slate-400">· {{ $comp->brand }}</span>@endif</td>
                                    <td class="px-3 py-2.5 font-mono text-slate-500">{{ $comp->license ?? 'Not License' }}</td>
                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                        <button wire:click="editComponent({{ $comp->id }})" class="text-indigo-600 hover:text-indigo-900 mr-2 cursor-pointer">Edit</button>
                                        <button wire:click="deleteComponent({{ $comp->id }})" class="text-rose-600 hover:text-rose-900 cursor-pointer" onclick="confirm('Delete component?') || event.stopImmediatePropagation()">Delete</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No software tracked.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    @endif

    <!-- TAB: SERVICE RECORDS -->
    @if($activeTab === 'services')
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/50">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Service &amp; Repair History</h2>
                <p class="text-xs text-slate-500">Part replacements, software installations, and repairs.</p>
            </div>
            <button wire:click="showAddServiceForm" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition text-xs font-semibold cursor-pointer">
                <i class="bi bi-plus-lg"></i>
                Log Service Record
            </button>
        </div>

        <div class="p-5 space-y-4">
            @if(session()->has('service_message'))
                <div class="px-3.5 py-2.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md text-xs font-medium">{{ session('service_message') }}</div>
            @endif
            @if(session()->has('service_error'))
                <div class="px-3.5 py-2.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-md text-xs font-medium">{{ session('service_error') }}</div>
            @endif

            @if($showServiceForm)
                <div class="p-4 bg-slate-50 rounded-lg border border-slate-200">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-3">
                        {{ $editingServiceId ? 'Edit Service Record' : 'Log Service Record' }}
                    </h3>
                    <form wire:submit.prevent="saveService" class="space-y-3">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Requested By</label>
                                <input type="text" wire:model="serviceRequestedBy" placeholder="Employee name" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                @error('serviceRequestedBy') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Action Type</label>
                                <select wire:model="serviceAction" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                    <option value="repair">General Repair</option>
                                    <option value="replacement">Replace Existing Component</option>
                                    <option value="installation">Install New Component</option>
                                </select>
                            </div>
                            @if($serviceAction !== 'repair')
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">Component Type</label>
                                    <select wire:model="serviceComponentType" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                        <option value="hardware">Hardware</option>
                                        <option value="software">Software</option>
                                    </select>
                                </div>
                            @endif
                        </div>

                        @if($serviceAction === 'replacement')
                            <div>
                                <label class="block text-xs font-medium text-slate-700">Old Part to Replace <span class="text-rose-500">*</span></label>
                                <select wire:model="serviceOldPart" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                    <option value="">Select current part...</option>
                                    @foreach($asset->components->where('component_type', $serviceComponentType) as $c)
                                        <option value="{{ $c->name }}">{{ $c->type_name }} ({{ $c->name }})</option>
                                    @endforeach
                                </select>
                                @error('serviceOldPart') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                            </div>
                        @endif

                        @if($serviceAction !== 'repair')
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 border-t border-slate-200 pt-3">
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">New Type Name</label>
                                    <select wire:model="serviceNewTypeName" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                        <option value="">Select type...</option>
                                        @if($serviceComponentType === 'hardware')
                                            @foreach($hardwareTypes as $ht)
                                                <option value="{{ $ht->name }}">{{ $ht->name }}</option>
                                            @endforeach
                                        @else
                                            @foreach($softwareTypes as $st)
                                                <option value="{{ $st->name }}">{{ $st->name }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    @error('serviceNewTypeName') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">New Name / Spec</label>
                                    <input type="text" wire:model="serviceNewName" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                    @error('serviceNewName') <span class="text-rose-600 text-xs">{{ $message }}</span> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-medium text-slate-700">New Brand</label>
                                    <input type="text" wire:model="serviceNewBrand" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @if($serviceComponentType === 'hardware')
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700">New Serial Number</label>
                                        <input type="text" wire:model="serviceNewSerialNumber" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm font-mono bg-white">
                                    </div>
                                @else
                                    <div>
                                        <label class="block text-xs font-medium text-slate-700">New License Key</label>
                                        <input type="text" wire:model="serviceNewLicense" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm font-mono bg-white">
                                    </div>
                                @endif
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-medium text-slate-700">Remark / Notes</label>
                            <input type="text" wire:model="serviceRemark" class="mt-1 block w-full px-3 py-1.5 border border-slate-300 rounded-md text-sm bg-white">
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" wire:click="resetServiceFields" class="px-3 py-1.5 bg-white border border-slate-200 text-slate-700 rounded-md hover:bg-slate-50 text-xs font-semibold cursor-pointer">Cancel</button>
                            <button type="submit" class="px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-xs font-semibold cursor-pointer">Save Record</button>
                        </div>
                    </form>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto border-t border-slate-100">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Logged</th>
                        <th class="px-3 py-2.5">Requested By</th>
                        <th class="px-3 py-2.5">Action</th>
                        <th class="px-3 py-2.5">Target</th>
                        <th class="px-3 py-2.5">New Spec / Note</th>
                        <th class="px-3 py-2.5">Status</th>
                        <th class="px-5 py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($asset->serviceRecords as $record)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-2.5 font-mono text-slate-500">{{ $record->created_at->format('Y-m-d') }}</td>
                            <td class="px-3 py-2.5 font-medium text-slate-900">{{ $record->requested_by }}</td>
                            <td class="px-3 py-2.5">
                                @php
                                    $actionCls = [
                                        'repair' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                                        'replacement' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
                                        'installation' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                                    ];
                                @endphp
                                <span class="px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset {{ $actionCls[$record->action] ?? 'bg-slate-100 text-slate-600' }}">
                                    {{ ucfirst($record->action) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-slate-600">
                                @if($record->action === 'replacement')
                                    <span class="line-through text-rose-500">{{ $record->old_part }}</span>
                                @elseif($record->action === 'installation')
                                    <span class="text-emerald-600">New ({{ $record->new_type_name }})</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-slate-600">
                                @if($record->action !== 'repair')
                                    {{ $record->new_name }} @if($record->new_brand) ({{ $record->new_brand }}) @endif
                                @else
                                    {{ $record->remark ?? '-' }}
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                @if($record->action_date)
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-emerald-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Applied {{ \Carbon\Carbon::parse($record->action_date)->format('Y-m-d') }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-medium text-amber-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Pending
                                    </span>
                                @endif
                            </td>
                            <td class="px-5 py-2.5 text-right whitespace-nowrap">
                                @if(!$record->action_date)
                                    <button wire:click="applyService({{ $record->id }})" class="text-emerald-600 hover:text-emerald-800 mr-2 font-semibold cursor-pointer">Apply</button>
                                    <button wire:click="editService({{ $record->id }})" class="text-indigo-600 hover:text-indigo-800 mr-2 cursor-pointer">Edit</button>
                                @endif
                                <button wire:click="deleteService({{ $record->id }})" class="text-rose-600 hover:text-rose-800 cursor-pointer" onclick="confirm('Delete service record?') || event.stopImmediatePropagation()">Delete</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No service or repair history logged.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- TAB: MAINTENANCE REPORTS -->
    @if($activeTab === 'maintenance')
    <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 bg-slate-50/50">
            <div>
                <h2 class="text-sm font-semibold text-slate-900">Maintenance Reports (Caturwulan)</h2>
                <p class="text-xs text-slate-500">Periodic inspection history for this asset.</p>
            </div>
            <a
                href="{{ route('assets.maintenance-reports', ['create' => 1, 'asset_id' => $asset->id]) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 transition text-xs font-semibold"
            >
                <i class="bi bi-plus-lg"></i>
                New Maintenance Report
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5">Document #</th>
                        <th class="px-3 py-2.5">Period</th>
                        <th class="px-3 py-2.5">Year</th>
                        <th class="px-3 py-2.5">Items Checked</th>
                        <th class="px-3 py-2.5">Result</th>
                        <th class="px-3 py-2.5">Created</th>
                        <th class="px-5 py-2.5 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($asset->maintenanceReports as $report)
                        @php
                            $goodCount = $report->details->where('condition', 'good')->count();
                            $badCount = $report->details->where('condition', 'bad')->count();
                            $periodLabels = [1 => 'P1 (Jan–Apr)', 2 => 'P2 (May–Aug)', 3 => 'P3 (Sep–Dec)'];
                        @endphp
                        <tr class="hover:bg-slate-50 transition">
                            <td class="px-5 py-2.5 font-mono font-semibold text-slate-900">{{ $report->document_number }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $periodLabels[$report->period] ?? 'P' . $report->period }}</td>
                            <td class="px-3 py-2.5 font-mono text-slate-700">{{ $report->year }}</td>
                            <td class="px-3 py-2.5 font-mono text-slate-600">{{ $report->details->count() }}</td>
                            <td class="px-3 py-2.5">
                                <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 mr-1">{{ $goodCount }} good</span>
                                @if($badCount > 0)
                                    <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-rose-50 text-rose-700 ring-1 ring-inset ring-rose-600/20">{{ $badCount }} bad</span>
                                @endif
                            </td>
                            <td class="px-3 py-2.5 font-mono text-slate-500">{{ optional($report->created_at)->format('Y-m-d') ?? '-' }}</td>
                            <td class="px-5 py-2.5 text-right">
                                <a href="{{ route('assets.maintenance-reports', ['search' => $asset->asset_tag]) }}" class="text-indigo-600 hover:text-indigo-800 font-semibold">
                                    Open &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-8 text-center text-slate-400">No maintenance reports recorded for this asset yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif

    @include('livewire.assets.partials.qr-label-printer')
</div>
