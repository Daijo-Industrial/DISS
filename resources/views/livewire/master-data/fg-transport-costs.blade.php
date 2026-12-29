<div class="w-full px-4 py-6 sm:px-6 lg:px-8">
    {{-- Header --}}
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">FG Transport Costs</h1>
            <p class="mt-0.5 text-sm text-slate-500">
                Manage effective-dated transport costs linked to
                <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-700">sap_inventory_fg</code>
                item codes.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                wire:click="exportExcel"
                class="inline-flex items-center gap-1.5 rounded-lg border border-emerald-300 bg-white px-3 py-1.5 text-sm font-medium text-emerald-700 shadow-sm transition hover:bg-emerald-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M7.5 12L12 16.5m0 0L16.5 12M12 16.5V3" />
                </svg>
                Export Excel
            </button>
            @if ($canManage)
                <button
                    type="button"
                    wire:click="openImportModal"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-1"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                    </svg>
                    Import Excel
                </button>
            @endif
        </div>
    </div>

    {{-- KPI Summary Cards --}}
    <div class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <button
            type="button"
            wire:click="setStatus('all')"
            class="rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:border-slate-300"
        >
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Total FGs</div>
            <div class="mt-1 text-2xl font-semibold tabular-nums text-slate-900">{{ number_format($kpis['total']) }}</div>
        </button>

        <button
            type="button"
            wire:click="setStatus('configured')"
            class="rounded-xl border border-slate-200 bg-white p-4 text-left shadow-sm transition hover:border-emerald-300"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wide text-slate-500">Configured</span>
                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold tabular-nums text-emerald-700">
                    {{ number_format($kpis['coverage'], 1) }}%
                </span>
            </div>
            <div class="mt-1 text-2xl font-semibold tabular-nums text-emerald-700">{{ number_format($kpis['configured']) }}</div>
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ min(100, $kpis['coverage']) }}%"></div>
            </div>
        </button>

        <button
            type="button"
            wire:click="setStatus('missing')"
            class="rounded-xl border p-4 text-left shadow-sm transition {{ $kpis['missing'] > 0 ? 'border-amber-200 bg-amber-50/40 hover:border-amber-300' : 'border-slate-200 bg-white hover:border-slate-300' }}"
        >
            <div class="flex items-center justify-between">
                <span class="text-xs font-medium uppercase tracking-wide text-slate-600">Missing Cost</span>
                @if ($kpis['missing'] > 0)
                    <span class="text-[11px] font-medium text-amber-700">Filter &rarr;</span>
                @endif
            </div>
            <div class="mt-1 text-2xl font-semibold tabular-nums {{ $kpis['missing'] > 0 ? 'text-amber-700' : 'text-slate-900' }}">
                {{ number_format($kpis['missing']) }}
            </div>
        </button>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm" title="{{ $kpis['last_updated_abs'] }}">
            <div class="text-xs font-medium uppercase tracking-wide text-slate-500">Last Updated</div>
            <div class="mt-1 truncate text-lg font-semibold text-slate-900">{{ $kpis['last_updated'] }}</div>
            @if ($kpis['last_updated_abs'] !== '')
                <div class="mt-0.5 text-xs tabular-nums text-slate-400">{{ $kpis['last_updated_abs'] }}</div>
            @endif
        </div>
    </div>

    {{-- Flash message --}}
    @if (session('success'))
        <div
            role="alert"
            class="mb-4 flex items-center justify-between rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-800"
        >
            <span>{{ session('success') }}</span>
        </div>
    @endif

    {{-- Filter & Toolbar --}}
    <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
            <div class="grid flex-1 grid-cols-1 gap-3 sm:grid-cols-12">
                <div class="sm:col-span-8">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Search</label>
                    <input
                        type="text"
                        placeholder="Search by item code or item name..."
                        wire:model.live.debounce.300ms="search"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                </div>
                <div class="sm:col-span-4">
                    <label class="mb-1 block text-xs font-medium text-slate-600">Item Group</label>
                    <select
                        wire:model.live="itemGroup"
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    >
                        <option value="">All Groups</option>
                        @foreach ($itemGroups as $group)
                            <option value="{{ $group }}">{{ $group }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Status Pill Tabs --}}
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-medium">
                    <button
                        type="button"
                        wire:click="setStatus('all')"
                        class="rounded-md px-2.5 py-1 transition {{ $status === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        All <span class="ml-1 tabular-nums text-slate-400">{{ $kpis['total'] }}</span>
                    </button>
                    <button
                        type="button"
                        wire:click="setStatus('missing')"
                        class="rounded-md px-2.5 py-1 transition {{ $status === 'missing' ? 'bg-white text-amber-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        Missing <span class="ml-1 tabular-nums {{ $status === 'missing' ? 'text-amber-600' : 'text-slate-400' }}">{{ $kpis['missing'] }}</span>
                    </button>
                    <button
                        type="button"
                        wire:click="setStatus('configured')"
                        class="rounded-md px-2.5 py-1 transition {{ $status === 'configured' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        Configured <span class="ml-1 tabular-nums {{ $status === 'configured' ? 'text-emerald-600' : 'text-slate-400' }}">{{ $kpis['configured'] }}</span>
                    </button>
                </div>

                {{-- Density Toggle --}}
                <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-medium" title="Row density">
                    <button
                        type="button"
                        wire:click="setDensity('compact')"
                        class="rounded-md px-2 py-1 transition {{ $density === 'compact' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        Compact
                    </button>
                    <button
                        type="button"
                        wire:click="setDensity('comfortable')"
                        class="rounded-md px-2 py-1 transition {{ $density === 'comfortable' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}"
                    >
                        Comfortable
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Table --}}
    @php
        $cellPad = $density === 'compact' ? 'py-1.5' : 'py-2.5';
    @endphp
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="max-h-[65vh] overflow-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 shadow-[0_1px_0_0_rgb(226,232,240)]">
                    <tr>
                        <th class="sticky left-0 z-20 whitespace-nowrap bg-slate-50 px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600 shadow-[1px_0_0_0_rgb(226,232,240)]">Item Code</th>
                        <th class="px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Item Name</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Group</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Warehouse</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-600">Std Pack</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-600">Transport Cost</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Basis</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Effective From</th>
                        <th class="whitespace-nowrap px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-600">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($items as $item)
                        @php
                            $rowDerivedPerPcs = $item->cost_id
                                && $item->cost_basis === 'per_box'
                                && $item->standar_packing !== null
                                && (int) $item->standar_packing > 0
                                ? (float) $item->amount / (int) $item->standar_packing
                                : null;
                        @endphp
                        <tr wire:key="fg-{{ $item->item_code }}" class="group transition hover:bg-slate-50">
                            <td class="sticky left-0 z-[5] whitespace-nowrap bg-white px-4 {{ $cellPad }} font-mono text-xs font-semibold text-slate-900 shadow-[1px_0_0_0_rgb(241,245,249)] group-hover:bg-slate-50">
                                {{ $item->item_code }}
                            </td>
                            <td class="px-4 {{ $cellPad }} text-slate-700">{{ $item->item_name }}</td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }} tabular-nums text-slate-600">{{ $item->item_group ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }} text-slate-600">{{ $item->warehouse ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }} text-right tabular-nums text-slate-600">{{ $item->standar_packing ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }} text-right">
                                @if ($item->cost_id)
                                    <div class="font-semibold tabular-nums text-slate-900">
                                        {{ $item->currency }} {{ number_format((float) $item->amount, 4) }}
                                    </div>
                                    @if ($rowDerivedPerPcs !== null)
                                        <div class="text-[11px] tabular-nums text-slate-400">
                                            &approx; {{ $item->currency }} {{ number_format($rowDerivedPerPcs, 4) }} / pcs
                                        </div>
                                    @endif
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                        Missing
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }}">
                                @if ($item->cost_id)
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $costBases[$item->cost_basis] ?? $item->cost_basis }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }} tabular-nums text-slate-600">{{ $item->effective_from ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 {{ $cellPad }} text-right">
                                <div class="inline-flex items-center overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                                    @if ($canManage)
                                        <button
                                            type="button"
                                            wire:click="openDrawer(@js($item->item_code), @js($item->item_name ?? ''), @js($item->standar_packing !== null ? (int) $item->standar_packing : null), 'revise')"
                                            class="px-2.5 py-1 text-xs font-medium text-indigo-700 transition hover:bg-indigo-50"
                                        >
                                            {{ $item->cost_id ? 'Revise' : 'Set Cost' }}
                                        </button>
                                    @endif
                                    <button
                                        type="button"
                                        wire:click="openDrawer(@js($item->item_code), @js($item->item_name ?? ''), @js($item->standar_packing !== null ? (int) $item->standar_packing : null), 'history')"
                                        class="{{ $canManage ? 'border-l border-slate-200' : '' }} px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
                                    >
                                        History
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-4 py-10 text-center text-sm text-slate-500">
                                No matching items found in
                                <code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs text-slate-700">sap_inventory_fg</code>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 bg-slate-50/50 px-4 py-2.5">
            <div class="text-xs tabular-nums text-slate-500">
                Showing {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} of {{ $items->total() }}
            </div>
            <div>{{ $items->links() }}</div>
        </div>
    </div>

    {{-- Unified Right-Hand Slide-Over Drawer (Revise + History) --}}
    @if ($showDrawer)
        <div class="fixed inset-0 z-50 flex justify-end bg-slate-900/45 backdrop-blur-[1px]">
            <div class="absolute inset-0" wire:click="closeDrawer"></div>
            <div class="relative z-10 flex h-full w-full max-w-xl flex-col bg-white shadow-2xl">
                {{-- Drawer Header --}}
                <div class="flex items-start justify-between border-b border-slate-200 px-6 py-4">
                    <div class="min-w-0 pr-4">
                        <div class="font-mono text-base font-semibold text-indigo-700">{{ $editingItemCode }}</div>
                        @if ($editingItemName !== '')
                            <p class="mt-0.5 truncate text-xs text-slate-500">{{ $editingItemName }}</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closeDrawer"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Close drawer"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Drawer Tabs --}}
                <div class="flex gap-6 border-b border-slate-200 px-6">
                    <button
                        type="button"
                        wire:click="switchDrawerTab('revise')"
                        class="-mb-px border-b-2 py-2.5 text-sm font-medium transition {{ $drawerTab === 'revise' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-700' }}"
                    >
                        {{ $activeCostSnapshot ? 'Revise Cost' : 'Set Cost' }}
                    </button>
                    <button
                        type="button"
                        wire:click="switchDrawerTab('history')"
                        class="-mb-px border-b-2 py-2.5 text-sm font-medium transition {{ $drawerTab === 'history' ? 'border-indigo-600 text-indigo-700' : 'border-transparent text-slate-500 hover:text-slate-700' }}"
                    >
                        History
                        <span class="ml-1 rounded-full bg-slate-100 px-1.5 py-0.5 text-xs tabular-nums text-slate-600">
                            {{ count($historyRows) }}
                        </span>
                    </button>
                </div>

                {{-- Drawer Body --}}
                @if ($drawerTab === 'revise')
                    <form wire:submit="saveCost" class="flex min-h-0 flex-1 flex-col">
                        <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                            {{-- Current Active Snapshot --}}
                            @if ($activeCostSnapshot)
                                <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-xs">
                                    <div class="flex items-center justify-between">
                                        <span class="font-medium uppercase tracking-wide text-slate-500">Current Active Cost</span>
                                        <span class="tabular-nums text-slate-500">Since {{ $activeCostSnapshot['effective_from'] ?? '—' }}</span>
                                    </div>
                                    <div class="mt-1 flex items-baseline justify-between">
                                        <span class="text-base font-semibold tabular-nums text-slate-900">
                                            {{ $activeCostSnapshot['currency'] }} {{ number_format($activeCostSnapshot['amount'], 4) }}
                                        </span>
                                        <span class="rounded border border-slate-200 bg-white px-2 py-0.5 text-[11px] font-medium text-slate-600">
                                            {{ $costBases[$activeCostSnapshot['cost_basis']] ?? $activeCostSnapshot['cost_basis'] }}
                                        </span>
                                    </div>
                                </div>
                            @endif

                            {{-- Backdate Warning --}}
                            @if ($isBackdated)
                                <div class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                                    <strong>Backdate notice:</strong> Effective date
                                    <span class="font-mono">{{ $effectiveFrom }}</span>
                                    is on or before the current active revision
                                    (<span class="font-mono">{{ $activeCostSnapshot['effective_from'] }}</span>).
                                    Verify this date before saving.
                                </div>
                            @endif

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Currency</label>
                                    <select
                                        wire:model.live="currency"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                        @foreach ($currencies as $curr)
                                            <option value="{{ $curr }}">{{ $curr }}</option>
                                        @endforeach
                                    </select>
                                    @error('currency') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Cost Basis</label>
                                    <select
                                        wire:model.live="costBasis"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                        @foreach ($costBases as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                    @error('costBasis') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-700">Effective From</label>
                                    <input
                                        type="date"
                                        wire:model.live="effectiveFrom"
                                        class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm tabular-nums text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                    >
                                    @error('effectiveFrom') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">New Amount</label>
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    wire:model.live.debounce.200ms="amount"
                                    placeholder="0.0000"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium tabular-nums text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror

                                {{-- Derived per_pcs preview --}}
                                @if ($derivedPerPcs !== null)
                                    <p class="mt-1.5 text-xs tabular-nums text-slate-500">
                                        Derived unit cost (std pack {{ $editingStdPack }}):
                                        <span class="font-semibold text-slate-700">{{ $currency }} {{ number_format($derivedPerPcs, 4) }} / pcs</span>
                                    </p>
                                @endif

                                {{-- Old -> New Delta Preview --}}
                                @if ($deltaPreview !== null && $deltaPreview['direction'] !== 'same')
                                    <div class="mt-2 inline-flex items-center gap-2 rounded-md border px-2.5 py-1 text-xs tabular-nums {{ $deltaPreview['direction'] === 'up' ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700' }}">
                                        <span>
                                            {{ number_format($activeCostSnapshot['amount'], 4) }} &rarr; {{ number_format((float) $amount, 4) }}
                                        </span>
                                        <span class="font-semibold">
                                            ({{ $deltaPreview['diff'] > 0 ? '+' : '' }}{{ number_format($deltaPreview['diff'], 4) }}@if ($deltaPreview['percent'] !== null), {{ $deltaPreview['percent'] > 0 ? '+' : '' }}{{ number_format($deltaPreview['percent'], 2) }}%@endif)
                                        </span>
                                    </div>
                                @endif
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-medium text-slate-700">Reason / Notes</label>
                                <div class="mb-2 flex flex-wrap gap-1.5">
                                    @foreach ($reasonPresets as $preset)
                                        <button
                                            type="button"
                                            wire:click="applyReasonPreset(@js($preset))"
                                            class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-medium text-slate-700 transition hover:border-indigo-300 hover:bg-indigo-50 hover:text-indigo-700"
                                        >
                                            + {{ $preset }}
                                        </button>
                                    @endforeach
                                </div>
                                <textarea
                                    rows="3"
                                    wire:model="notes"
                                    placeholder="Optional reason or vendor/route note"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                ></textarea>
                                @error('notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-6 py-3.5">
                            <button
                                type="button"
                                wire:click="closeDrawer"
                                class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="rounded-lg bg-indigo-600 px-3.5 py-1.5 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:opacity-60"
                            >
                                Save Revision
                            </button>
                        </div>
                    </form>
                @else
                    <div class="flex-1 overflow-y-auto px-6 py-5">
                        @if (empty($historyRows))
                            <p class="py-12 text-center text-sm text-slate-500">
                                No transport cost revisions recorded yet.
                            </p>
                        @else
                            <ol class="relative space-y-4 border-l border-slate-200 pl-5">
                                @foreach ($historyRows as $row)
                                    <li class="relative">
                                        <span class="absolute -left-[25px] top-1.5 h-2.5 w-2.5 rounded-full ring-4 ring-white {{ $row['is_active'] ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                        <div class="rounded-lg border {{ $row['is_active'] ? 'border-emerald-200 bg-emerald-50/30' : 'border-slate-200 bg-white' }} p-3.5">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <div class="text-sm font-semibold tabular-nums text-slate-900">
                                                    {{ $row['currency'] }} {{ number_format($row['amount'], 4) }}
                                                    <span class="ml-1.5 rounded border border-slate-200 bg-white px-1.5 py-0.5 text-[11px] font-medium text-slate-600">
                                                        {{ $costBases[$row['cost_basis']] ?? $row['cost_basis'] }}
                                                    </span>
                                                </div>
                                                @if ($row['is_active'])
                                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-800">Active</span>
                                                @else
                                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600">Closed</span>
                                                @endif
                                            </div>

                                            <div class="mt-2 inline-flex items-center gap-1.5 rounded-md bg-slate-100 px-2 py-0.5 text-xs tabular-nums text-slate-700">
                                                <span>{{ $row['effective_from'] ?? '—' }}</span>
                                                <span class="text-slate-400">&rarr;</span>
                                                <span class="{{ $row['effective_to'] ? 'text-slate-700' : 'font-medium text-emerald-700' }}">
                                                    {{ $row['effective_to'] ?? 'Open' }}
                                                </span>
                                            </div>

                                            @if (!empty($row['notes']))
                                                <p class="mt-2 text-xs text-slate-700">{{ $row['notes'] }}</p>
                                            @endif

                                            <div class="mt-2 text-[11px] text-slate-400">
                                                By {{ $row['created_by'] }} &middot; {{ $row['updated_at'] }}
                                            </div>
                                        </div>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                    </div>

                    <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-6 py-3.5">
                        <button
                            type="button"
                            wire:click="closeDrawer"
                            class="rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Close
                        </button>
                    </div>
                @endif
            </div>
        </div>
    @endif

    {{-- Import Modal --}}
    @if ($showImportModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <form wire:submit="importExcel">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                        <h2 class="text-base font-semibold text-slate-900">Import FG Transport Costs</h2>
                        <button
                            type="button"
                            wire:click="closeImportModal"
                            class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Close"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-3 px-5 py-4">
                        <p class="text-xs leading-relaxed text-slate-500">
                            Upload an Excel/CSV file with columns:
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-slate-700">item_code</code>,
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-slate-700">amount</code>,
                            optional
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-slate-700">currency</code>,
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-slate-700">cost_basis</code>
                            (<code class="font-mono">per_pcs</code> / <code class="font-mono">per_box</code> / <code class="font-mono">per_trip</code>),
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-slate-700">effective_from</code> (YYYY-MM-DD),
                            <code class="rounded bg-slate-100 px-1 py-0.5 font-mono text-slate-700">notes</code>.
                        </p>

                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".xlsx,.xls,.csv"
                            class="block w-full cursor-pointer rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-3 file:cursor-pointer file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-medium file:text-slate-700 hover:file:bg-slate-200"
                        >
                        @error('importFile') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                        @if ($importSummary)
                            <div class="rounded-lg border border-sky-200 bg-sky-50 px-3.5 py-2.5 text-xs text-sky-900">
                                <strong>Updated:</strong> {{ $importSummary['updated'] }} |
                                <strong>Skipped:</strong> {{ $importSummary['skipped'] }}
                                @if (!empty($importSummary['errors']))
                                    <ul class="mt-1.5 list-disc space-y-0.5 pl-4 text-sky-800">
                                        @foreach ($importSummary['errors'] as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                        <button
                            type="button"
                            wire:click="closeImportModal"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Close
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:opacity-60"
                        >
                            Upload & Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
