<div class="max-w-7xl mx-auto sm:px-4 lg:px-0 space-y-6" @reset-selections.window="selectedIds = []" x-data="{
    activeDrawer: 'insights',
    deleteOpen: false,
    filtersOpen: false,
    selectedIds: @entangle('selectedIds'),
    batchProcessing: @entangle('batchProcessing'),
    processingIds: @entangle('processingIds').live,

    // ── Alpine-managed filter state (instant UI, no server round-trip until value committed) ──
    fStatus: @js($status),
    fDept: @js($department),
    fFromDept: @js($fromDepartment),
    fBranch: @js($branch),
    fDateRange: @js($dateRange),

    init() {
        this.$watch('$wire.fromDepartment', v => this.fFromDept = v || '');
        this.$watch('$wire.department', v => this.fDept = v || '');
        this.$watch('$wire.status', v => this.fStatus = v || '');
        this.$watch('$wire.branch', v => this.fBranch = v || '');
        this.$watch('$wire.dateRange', v => this.fDateRange = v || '');
    },

    get activeFilterCount() {
        return [this.fStatus, this.fDept, this.fFromDept, this.fBranch, this.fDateRange].filter(Boolean).length;
    },

    applyFilter(prop, livewireProp, value) {
        this[prop] = value;
        $wire.set(livewireProp, value);
    },

    resetAllFilters() {
        this.fStatus = '';
        this.fDept = '';
        this.fFromDept = '';
        this.fBranch = '';
        this.fDateRange = '';
        $wire.clearFilters();
        $wire.resetPage();
        this.selectedIds = [];
    },

    // ── Snappy selection handling ──
    get isAllSelected() {
        const checkboxes = document.querySelectorAll('.row-checkbox');
        if (checkboxes.length === 0) return false;
        return checkboxes.length === this.selectedIds.length;
    },

    toggleAll() {
        if (this.isAllSelected) {
            this.selectedIds = [];
        } else {
            this.selectedIds = Array.from(document.querySelectorAll('.row-checkbox')).map(cb => parseInt(cb.value));
        }
    },
}">

    {{-- MODULE IDENTITY HEADER --}}
    <div class="mb-6 flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-4">
            <div class="h-12 w-12 rounded-2xl bg-slate-900 flex items-center justify-center text-white shadow-lg">
                <x-bx-receipt class="w-6 h-6" />
            </div>
            <div>
                <h1 class="text-2xl font-black tracking-tight text-slate-800">
                    Purchase Requisitions
                </h1>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-widest flex items-center gap-2">
                    Management Hub
                    @if ($preset !== 'all')
                        <span class="h-1 w-1 rounded-full bg-indigo-400"></span>
                        <span class="text-indigo-500">{{ str_replace('_', ' ', strtoupper($preset)) }}</span>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex-1 w-full max-w-2xl relative group">
            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                <x-bx-search class="text-slate-400 group-focus-within:text-indigo-500 transition-colors w-5 h-5" />
            </div>

            <input type="text" wire:model.live.debounce.400ms="search"
                placeholder="Find PRs, items, makers, or departments..."
                class="w-full bg-white border border-slate-200 rounded-2xl pl-12 pr-24 py-3 text-sm font-medium text-slate-800 focus:ring-4 focus:ring-indigo-50 focus:border-indigo-200 transition-all shadow-sm placeholder-slate-400">

            <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                <button type="button" @click="activeDrawer = (activeDrawer === 'filters' ? null : 'filters')"
                    class="h-9 px-3 rounded-xl flex items-center gap-1.5 transition-all text-[10px] font-bold uppercase tracking-tight"
                    :class="activeFilterCount > 0 ? 'bg-indigo-600 text-white shadow-md' :
                        'text-slate-400 hover:bg-slate-100 hover:text-slate-600'">
                    <x-bx-filter-alt class="w-4 h-4" />
                    <span x-show="activeFilterCount > 0" x-text="activeFilterCount"></span>
                </button>
                <button type="button" @click="activeDrawer = (activeDrawer === 'insights' ? null : 'insights')"
                    class="h-9 w-9 rounded-xl flex items-center justify-center transition-all"
                    :class="activeDrawer === 'insights' ? 'bg-amber-50 text-amber-700 border border-amber-100' :
                        'text-slate-400 hover:bg-slate-100 hover:text-slate-600'">
                    <x-bx-bar-chart-alt-2 class="w-5 h-5" />
                </button>
                <select
                    class="h-9 rounded-xl border border-slate-200 bg-white px-2.5 text-[10px] font-black text-slate-700 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-300"
                    wire:model.live="perPage">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                </select>
            </div>
        </div>

        <div class="flex items-center gap-2">
            @if (auth()->user()?->isSuperAdmin())
                <button type="button" wire:click="exportCsv" wire:loading.attr="disabled"
                    title="Export filtered records to CSV"
                    class="h-12 px-5 rounded-2xl bg-emerald-600 flex items-center justify-center gap-2 text-white shadow-lg shadow-emerald-100 hover:bg-emerald-700 hover:-translate-y-0.5 transition-all font-bold text-xs uppercase tracking-widest whitespace-nowrap disabled:opacity-50 cursor-pointer">
                    <x-bx-download class="w-4 h-4" wire:loading.remove wire:target="exportCsv" />
                    <x-bx-loader-alt class="w-4 h-4 animate-spin" wire:loading wire:target="exportCsv" />
                    <span>Export CSV</span>
                </button>
            @endif

            @can('pr.create')
                <a href="{{ route('purchase-requests.create') }}"
                    class="h-12 px-6 rounded-2xl bg-indigo-600 flex items-center justify-center gap-2 text-white shadow-lg shadow-indigo-100 hover:bg-indigo-700 hover:-translate-y-0.5 transition-all font-bold text-sm uppercase tracking-widest whitespace-nowrap">
                    <x-bx-plus class="text-lg" />
                    New Request
                </a>
            @endcan
        </div>
    </div>

    {{-- STATS DASHBOARD --}}
    <div x-show="activeDrawer === 'insights'" x-collapse x-cloak>
        <div class="mb-6">
            @include('partials.pr-stats-cards', ['stats' => $stats, 'isLivewire' => true])
        </div>
    </div>

    {{-- ADVANCED FILTERS (Alpine-managed for instant snappy UI) --}}
    <div x-show="activeDrawer === 'filters'" x-collapse x-cloak>
        <div class="mb-6 bg-slate-50 border border-slate-200 rounded-2xl p-4 flex flex-wrap items-center gap-4">

            {{-- Status Filter --}}
            <div class="w-full sm:w-44">
                <label
                    class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Status</label>
                <div class="relative">
                    <select x-model="fStatus" @change="applyFilter('fStatus', 'status', fStatus)"
                        class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 shadow-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-300 uppercase transition-all cursor-pointer"
                        :class="fStatus ? 'border-indigo-300 text-indigo-700 bg-indigo-50' : ''">
                        <option value="">All Statuses</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}">{{ str_replace('_', ' ', strtoupper($status)) }}
                            </option>
                        @endforeach
                    </select>
                    <span x-show="fStatus" @click="applyFilter('fStatus', 'status', '')"
                        class="absolute right-7 top-1/2 -translate-y-1/2 cursor-pointer text-indigo-400 hover:text-rose-500 transition-colors text-[10px]">✕</span>
                </div>
            </div>

            {{-- Department Filter --}}
            <div class="w-full sm:w-52">
                <label class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">To
                    Department</label>
                <div class="relative">
                    <select x-model="fDept" @change="applyFilter('fDept', 'department', fDept)"
                        class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 shadow-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-300 uppercase transition-all cursor-pointer"
                        :class="fDept ? 'border-indigo-300 text-indigo-700 bg-indigo-50' : ''">
                        <option value="">All To Departments</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept }}">{{ $dept }}</option>
                        @endforeach
                    </select>
                    <span x-show="fDept" @click="applyFilter('fDept', 'department', '')"
                        class="absolute right-7 top-1/2 -translate-y-1/2 cursor-pointer text-indigo-400 hover:text-rose-500 transition-colors text-[10px]">✕</span>
                </div>
            </div>

            {{-- Branch Filter --}}
            <div class="w-full sm:w-44">
                <label
                    class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Branch</label>
                <div class="relative">
                    <select x-model="fBranch" @change="applyFilter('fBranch', 'branch', fBranch)"
                        class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 shadow-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-300 uppercase transition-all cursor-pointer"
                        :class="fBranch ? 'border-indigo-300 text-indigo-700 bg-indigo-50' : ''">
                        <option value="">All Branches</option>
                        @foreach ($branches as $b)
                            <option value="{{ $b }}">{{ $b }}</option>
                        @endforeach
                    </select>
                    <span x-show="fBranch" @click="applyFilter('fBranch', 'branch', '')"
                        class="absolute right-7 top-1/2 -translate-y-1/2 cursor-pointer text-indigo-400 hover:text-rose-500 transition-colors text-[10px]">✕</span>
                </div>
            </div>

            {{-- From Department Filter --}}
            <div class="w-full sm:w-52">
                <label
                    class="block text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">From Department</label>
                <div class="relative">
                    <select x-model="fFromDept" @change="applyFilter('fFromDept', 'fromDepartment', fFromDept)"
                        class="w-full text-xs font-bold bg-white border border-slate-200 rounded-xl px-3 py-2 shadow-sm focus:ring-2 focus:ring-indigo-400 focus:border-indigo-300 uppercase transition-all cursor-pointer"
                        :class="fFromDept ? 'border-indigo-300 text-indigo-700 bg-indigo-50' : ''">
                        <option value="">All From Departments</option>
                        @foreach ($fromDepartments as $fDeptName)
                            <option value="{{ $fDeptName }}">{{ $fDeptName }}</option>
                        @endforeach
                    </select>
                    <span x-show="fFromDept" @click="applyFilter('fFromDept', 'fromDepartment', '')"
                        class="absolute right-7 top-1/2 -translate-y-1/2 cursor-pointer text-indigo-400 hover:text-rose-500 transition-colors text-[10px]">✕</span>
                </div>
            </div>

            {{-- Active filter pills --}}
            <div class="flex flex-wrap gap-1.5 flex-1">
                <template x-if="fStatus">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-tighter">
                        <x-bx-check-circle class="w-3 h-3" />
                        <span x-text="fStatus"></span>
                        <button @click="applyFilter('fStatus', 'status', '')"
                            class="ml-0.5 hover:text-rose-600">✕</button>
                    </span>
                </template>
                <template x-if="fDept">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-tighter">
                        <x-bx-building class="w-3 h-3" />
                        <span x-text="'To: ' + fDept"></span>
                        <button @click="applyFilter('fDept', 'department', '')"
                            class="ml-0.5 hover:text-rose-600">✕</button>
                    </span>
                </template>
                <template x-if="fFromDept">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-tighter">
                        <x-bx-building class="w-3 h-3" />
                        <span x-text="'From: ' + fFromDept"></span>
                        <button @click="applyFilter('fFromDept', 'fromDepartment', '')"
                            class="ml-0.5 hover:text-rose-600">✕</button>
                    </span>
                </template>
                <template x-if="fBranch">
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-tighter">
                        <x-bx-map-pin class="w-3 h-3" />
                        <span x-text="fBranch"></span>
                        <button @click="applyFilter('fBranch', 'branch', '')"
                            class="ml-0.5 hover:text-rose-600">✕</button>
                    </span>
                </template>
                @if ($this->currentPage > 1)
                    <span
                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-indigo-100 text-indigo-700 text-[10px] font-black uppercase tracking-tighter">
                        <x-bx-list-ul class="w-3 h-3" />
                        Page: {{ $this->currentPage }}
                        <button @click="$wire.resetPage()" class="ml-0.5 hover:text-rose-600">✕</button>
                    </span>
                @endif
            </div>

            <button @click="resetAllFilters()"
                class="ml-auto flex items-center gap-1.5 text-[10px] font-bold text-slate-400 hover:text-rose-500 uppercase tracking-widest transition-colors"
                :class="activeFilterCount > 0 ? 'text-rose-400' : ''">
                <x-bx-reset class="" /> Reset All
            </button>
        </div>
    </div>

    {{-- BATCH PROCESSING NOTIFICATION --}}
    <div x-show="batchProcessing" x-transition
        class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-center gap-3">
        <div class="h-8 w-8 rounded-full bg-amber-500 flex items-center justify-center">
            <x-bx-loader-alt class="animate-spin text-white" />
        </div>
        <div>
            <p class="text-sm font-bold text-amber-900">Processing Batch Operation</p>
            <p class="text-xs text-amber-700"
                x-text="`Processing ${processingIds.length} purchase request(s). Please wait...`"></p>
        </div>
    </div>

    {{-- THE TABLE --}}
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden relative">
        {{-- Scoped loading dim --}}
        <div wire:loading
            class="absolute inset-0 z-20 bg-white/60 backdrop-blur-[2px] flex items-center justify-center rounded-2xl">
            <div class="flex items-center gap-3 bg-white rounded-2xl px-5 py-3 shadow-xl border border-slate-100">
                <div class="h-5 w-5 border-2 border-indigo-600 border-t-transparent rounded-full animate-spin"></div>
                <span class="text-xs font-bold text-slate-600 uppercase tracking-widest">Loading...</span>
            </div>
        </div>

        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-left border-separate border-spacing-0">
                <thead class="sticky top-0 z-10">
                    <tr class="bg-white shadow-sm ring-1 ring-slate-100">
                        <th class="w-12 px-4 py-4 border-b border-slate-100 text-center">
                            <input type="checkbox" :checked="isAllSelected" @change="toggleAll()"
                                class="h-4 w-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500 cursor-pointer transition-all">
                        </th>
                        <th class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest cursor-pointer hover:text-indigo-600 transition-colors"
                            wire:click="sortBy('doc_num')">
                            Document & Maker
                            @if ($sortField === 'doc_num')
                                <i
                                    class="bx bx-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} ml-1 text-indigo-500"></i>
                            @endif
                        </th>
                        <th class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest cursor-pointer hover:text-indigo-600 transition-colors"
                            wire:click="sortBy('created_at')">
                            Requested
                            @if ($sortField === 'created_at')
                                <i
                                    class="bx bx-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} ml-1 text-indigo-500"></i>
                            @endif
                        </th>
                        <th class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest cursor-pointer hover:text-indigo-600 transition-colors"
                            wire:click="sortBy('from_department')">
                            Items & Routing
                            @if ($sortField === 'from_department')
                                <i
                                    class="bx bx-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} ml-1 text-indigo-500"></i>
                            @endif
                        </th>
                        <th class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest cursor-pointer hover:text-indigo-600 transition-colors"
                            wire:click="sortBy('supplier')">
                            Supplier
                            @if ($sortField === 'supplier')
                                <i
                                    class="bx bx-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} ml-1 text-indigo-500"></i>
                            @endif
                        </th>
                        <th class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest cursor-pointer hover:text-indigo-600 transition-colors"
                            wire:click="sortBy('po_number')">
                            PO Number
                            @if ($sortField === 'po_number')
                                <i
                                    class="bx bx-sort-{{ $sortDirection === 'asc' ? 'up' : 'down' }} ml-1 text-indigo-500"></i>
                            @endif
                        </th>
                        <th
                            class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">
                            Status</th>
                        <th
                            class="px-4 py-4 border-b border-slate-100 text-[10px] font-black text-slate-400 uppercase tracking-widest text-center">
                            Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse($rows as $row)
                        <tr wire:key="row-{{ $row->id }}" class="hover:bg-slate-50/50 transition-colors group"
                            x-show="!processingIds.includes({{ $row->id }})">
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" value="{{ $row->id }}"
                                    :checked="selectedIds.includes({{ $row->id }})"
                                    @change="
                                           if ($event.target.checked) {
                                               selectedIds.push({{ $row->id }});
                                           } else {
                                               const idx = selectedIds.indexOf({{ $row->id }});
                                               if (idx > -1) selectedIds.splice(idx, 1);
                                           }
                                       "
                                    class="row-checkbox h-4 w-4 text-indigo-600 rounded border-slate-200 focus:ring-indigo-500 cursor-pointer transition-all">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            class="font-bold text-slate-900 tracking-tight">{{ $row->pr_no ?: 'No PR Num' }}</span>
                                        <span
                                            class="text-[10px] px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-bold border border-slate-200 uppercase">{{ $row->branch->value ?? ($row->branch ?? 'HQ') }}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 font-medium flex items-center gap-1">
                                        <x-bx-user class="w-3 h-3" />
                                        <span>{{ $row->createdBy->name ?? 'System' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-700 text-xs">
                                    {{ $row->created_at ? \Carbon\Carbon::parse($row->created_at)->timezone('Asia/Jakarta')->diffForHumans() : ($row->date_pr ? \Carbon\Carbon::parse($row->date_pr)->timezone('Asia/Jakarta')->diffForHumans() : '—') }}</div>
                                <div class="text-[9px] text-slate-400">
                                    {{ $row->created_at ? \Carbon\Carbon::parse($row->created_at)->timezone('Asia/Jakarta')->format('d-m-Y H:i') : ($row->date_pr ? \Carbon\Carbon::parse($row->date_pr)->timezone('Asia/Jakarta')->format('d-m-Y') : '—') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col gap-1">
                                    <span
                                        class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 ring-1 ring-inset ring-indigo-700/10 w-fit">
                                        {{ $row->items_count }} Items
                                    </span>
                                    <div class="text-[10px] text-slate-400 font-medium whitespace-nowrap inline-flex">
                                        <span class="text-slate-500">{{ $row->from_department }}</span>
                                        <x-bx-right-arrow-alt class="mx-0.5" />
                                        <span
                                            class="text-indigo-600 font-semibold">{{ $row->to_department->value ?? $row->to_department }}</span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-700 line-clamp-1" title="{{ $row->supplier }}">
                                    {{ $row->supplier ?: 'Not Specified' }}
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="text-xs text-slate-700 line-clamp-1" title="{{ $row->po_number }}">
                                    {{ $row->po_number ?: '—' }}
                                </div>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @include('partials.workflow-status-badge', ['pr' => $row])
                            </td>
                            <td class="px-4 py-3">
                                @include('partials.pr-action-buttons', [
                                    'pr' => $row,
                                    'user' => auth()->user(),
                                ])
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-20 text-center">
                                <div class="flex flex-col items-center justify-center max-w-sm mx-auto">
                                    <div
                                        class="h-16 w-16 rounded-full bg-slate-50 flex items-center justify-center text-slate-200 mb-4 border-2 border-dashed border-slate-100">
                                        <x-bx-search-alt class="w-8 h-8 opacity-50" />
                                    </div>
                                    <h5 class="text-sm font-black text-slate-800 uppercase tracking-tight">No matching
                                        requests found</h5>
                                    <p class="text-[11px] text-slate-400 mt-1 font-medium leading-relaxed">
                                        We couldn't find any purchase requests for the current filters or your
                                        visibility scope.
                                    </p>

                                    @if ($search || $status || $department || $fromDepartment || $dateRange || $branch || $preset !== 'all')
                                        <button @click="resetAllFilters()"
                                            class="mt-6 px-5 py-2 rounded-xl bg-indigo-50 text-indigo-600 text-[10px] font-black uppercase tracking-widest hover:bg-indigo-100 transition-all hover:scale-105 active:scale-95 shadow-sm">
                                            Clear all filters
                                        </button>
                                    @elseif(auth()->user()->isSuperAdmin())
                                        <div
                                            class="mt-8 p-3 bg-amber-50 rounded-xl border border-amber-100 text-[10px] text-amber-700 font-bold flex items-start gap-2 text-left">
                                            <x-bx-info-circle class="w-4 h-4" />
                                            <div>
                                                SYSTEM NOTE: Total records exist in DB
                                                ({{ \App\Models\PurchaseRequest::count() }}), but your current scope or
                                                filters returned zero.
                                                Ensure records have a valid creator or approval workflow.
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($rows->hasPages())
            <div class="px-6 py-4 bg-slate-50/50 border-t border-slate-100">
                {{ $rows->links(data: ['scrollTo' => false]) }}
            </div>
        @elseif ($rows->total() > 0)
            <div class="px-6 py-4 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-slate-400 uppercase tracking-widest">
                <span>Showing {{ $rows->firstItem() }} to {{ $rows->lastItem() }} of {{ $rows->total() }} total</span>
            </div>
        @endif
    </div>

    {{-- FLOATING DECISION DOCK (BATCH ACTIONS) --}}
    @if ($canBatchApprove)
        <template x-teleport="body">
            <div x-show="selectedIds.length > 0" x-cloak
                x-transition:enter="transition cubic-bezier(0.34, 1.56, 0.64, 1) duration-500"
                x-transition:enter-start="opacity-0 translate-y-32 scale-90"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-300"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-32 scale-90"
                class="fixed bottom-10 left-1/2 -translate-x-1/2 z-50 px-4">

                <div
                    class="bg-slate-900 border border-slate-700/50 rounded-2xl px-6 py-4 shadow-2xl flex items-center gap-4">
                    {{-- Selection count badge --}}
                    <div class="flex items-center gap-2 pr-4 border-r border-slate-700">
                        <div class="h-7 w-7 rounded-lg bg-indigo-600 flex items-center justify-center">
                            <x-bx-check class="text-white w-4 h-4" />
                        </div>
                        <span class="text-sm font-black text-white" x-text="selectedIds.length + ' selected'"></span>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button"
                            @click="
                            Swal.fire({
                                title: 'Batch Approval',
                                text: `Are you sure you want to approve ${selectedIds.length} purchase requests?`,
                                icon: 'question',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Approve All',
                                customClass: { popup: 'rounded-2xl', confirmButton: 'bg-emerald-600' }
                            }).then((result) => {
                                if (result.isConfirmed) $wire.batchApprove(selectedIds)
                            })
                        "
                            class="h-10 px-6 rounded-xl bg-emerald-600 text-white text-[10px] font-black uppercase tracking-widest hover:bg-emerald-700 hover:-translate-y-0.5 transition-all shadow-lg shadow-emerald-500/20">
                            Approve Selected
                        </button>

                        <button type="button"
                            @click="
                            Swal.fire({
                                title: 'Batch Rejection',
                                text: `Are you sure you want to reject ${selectedIds.length} purchase requests?`,
                                input: 'textarea',
                                inputPlaceholder: 'Provide rejection reason...',
                                inputValidator: (value) => {
                                    if (!value) return 'Rejection reason is required!';
                                },
                                icon: 'warning',
                                showCancelButton: true,
                                confirmButtonText: 'Yes, Reject All',
                                customClass: { popup: 'rounded-2xl', confirmButton: 'bg-rose-600' }
                            }).then((result) => {
                                if (result.isConfirmed) {
                                    $wire.set('rejectionReason', result.value).then(() => {
                                        $wire.batchReject(selectedIds);
                                    });
                                }
                            })
                        "
                            class="h-10 px-6 rounded-xl bg-rose-600 text-white text-[10px] font-black uppercase tracking-widest hover:bg-rose-700 hover:-translate-y-0.5 transition-all shadow-lg shadow-rose-500/20">
                            Reject Selected
                        </button>

                        <button type="button" @click="selectedIds = []"
                            class="text-[10px] font-black text-slate-400 hover:text-white uppercase tracking-widest transition-colors">
                            Dismiss
                        </button>
                    </div>
                </div>
            </div>
        </template>
    @endif

    <div class="h-20"></div> {{-- Spacer for floating bar --}}

    {{-- QUICK VIEW DRAWER --}}
    <div x-data="{ open: false }"
        x-init="$watch('open', value => { if (!value && $wire.quickViewPrId !== null) { $wire.closeQuickView(); } })"
        @open-pr-quick-view.window="open = true"
        @close-approval-drawer.window="open = false"
        @close-quick-view-modal.window="open = false">
        <x-console.drawer
            show="open"
            title="Quick Preview"
            :subtitle="$quickViewPrId ? 'Ref #' . $quickViewPrId : null"
            width="max-w-3xl">
            <div class="relative min-h-[320px]">
                <div wire:loading wire:target="openQuickView"
                    class="absolute inset-0 z-10 bg-white/80 flex items-center justify-center">
                    <div class="h-7 w-7 rounded-full border-2 border-slate-300 border-t-slate-900 animate-spin"></div>
                </div>

                @if ($quickViewPrId)
                    @livewire('purchase-request.quick-view', ['prId' => $quickViewPrId, 'embedded' => true], key('pr-qv-' . $quickViewPrId))
                @else
                    <div class="flex items-center justify-center py-24">
                        <div class="h-7 w-7 rounded-full border-2 border-slate-300 border-t-slate-900 animate-spin"></div>
                    </div>
                @endif
            </div>

            <x-slot:footer>
                <button type="button" @click="open = false"
                    class="h-8 px-3 rounded-md bg-white border border-slate-200 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-slate-900 transition-colors">
                    Close
                </button>
                @if ($quickViewPrId)
                    <a href="{{ route('purchase-requests.show', $quickViewPrId) }}"
                        class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors">
                        Open Full Detail
                        <i class="bi bi-box-arrow-up-right text-[11px]"></i>
                    </a>
                @endif
            </x-slot:footer>
        </x-console.drawer>
    </div>

    @include('partials.edit-purchase-request-po-number-modal')
    @include('partials.cancel-pr-confirmation-modal')
    @include('partials.delete-pr-modal')
    @include('partials.delete-forever-pr-modal')
</div>
