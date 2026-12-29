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

    {{-- Filters --}}
    <div class="mb-4 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-12 sm:items-end">
            <div class="sm:col-span-6">
                <label class="mb-1 block text-xs font-medium text-slate-600">Search</label>
                <input
                    type="text"
                    placeholder="Search by item code or item name..."
                    wire:model.live.debounce.300ms="search"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 placeholder-slate-400 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
            </div>
            <div class="sm:col-span-3">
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
            <div class="sm:col-span-3">
                <label class="mb-1 block text-xs font-medium text-slate-600">Cost Status</label>
                <select
                    wire:model.live="status"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                >
                    <option value="all">All</option>
                    <option value="configured">Configured</option>
                    <option value="missing">Missing</option>
                </select>
            </div>
        </div>
    </div>

    {{-- Table --}}
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="whitespace-nowrap px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Item Code</th>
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
                        <tr wire:key="fg-{{ $item->item_code }}" class="transition hover:bg-slate-50/80">
                            <td class="whitespace-nowrap px-4 py-2.5 font-mono text-xs font-semibold text-slate-900">{{ $item->item_code }}</td>
                            <td class="px-4 py-2.5 text-slate-700">{{ $item->item_name }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-600">{{ $item->item_group ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-600">{{ $item->warehouse ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right text-slate-600">{{ $item->standar_packing ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                @if ($item->cost_id)
                                    <span class="font-semibold text-slate-900">
                                        {{ $item->currency }} {{ number_format((float) $item->amount, 4) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                        Missing
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5">
                                @if ($item->cost_id)
                                    <span class="inline-flex items-center rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $costBases[$item->cost_basis] ?? $item->cost_basis }}
                                    </span>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-slate-600">{{ $item->effective_from ?? '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-2.5 text-right">
                                <div class="inline-flex items-center overflow-hidden rounded-lg border border-slate-200 bg-white shadow-sm">
                                    <button
                                        type="button"
                                        wire:click="openEditModal(@js($item->item_code), @js($item->item_name ?? ''))"
                                        class="px-2.5 py-1 text-xs font-medium text-indigo-700 transition hover:bg-indigo-50"
                                    >
                                        {{ $item->cost_id ? 'Revise' : 'Set Cost' }}
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="openHistoryModal(@js($item->item_code), @js($item->item_name ?? ''))"
                                        class="border-l border-slate-200 px-2.5 py-1 text-xs font-medium text-slate-700 transition hover:bg-slate-50"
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
            <div class="text-xs text-slate-500">
                Showing {{ $items->firstItem() ?? 0 }}–{{ $items->lastItem() ?? 0 }} of {{ $items->total() }}
            </div>
            <div>{{ $items->links() }}</div>
        </div>
    </div>

    {{-- Edit / Revise Modal --}}
    @if ($showEditModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <div class="w-full max-w-lg overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <form wire:submit="saveCost">
                    <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                        <h2 class="text-base font-semibold text-slate-900">
                            Set Transport Cost — <span class="font-mono text-indigo-700">{{ $editingItemCode }}</span>
                        </h2>
                        <button
                            type="button"
                            wire:click="closeEditModal"
                            class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                            aria-label="Close"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="space-y-4 px-5 py-4">
                        @if ($editingItemName !== '')
                            <p class="text-xs text-slate-500">{{ $editingItemName }}</p>
                        @endif

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-700">Currency</label>
                                <select
                                    wire:model="currency"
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
                                    wire:model="costBasis"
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
                                    wire:model="effectiveFrom"
                                    class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                                >
                                @error('effectiveFrom') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Amount</label>
                            <input
                                type="number"
                                step="0.0001"
                                min="0"
                                wire:model="amount"
                                placeholder="0.0000"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            >
                            @error('amount') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-xs font-medium text-slate-700">Notes</label>
                            <textarea
                                rows="2"
                                wire:model="notes"
                                placeholder="Optional reason or vendor/route note"
                                class="w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm text-slate-900 placeholder-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                            ></textarea>
                            @error('notes') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50 px-5 py-3">
                        <button
                            type="button"
                            wire:click="closeEditModal"
                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="rounded-lg bg-indigo-600 px-3 py-1.5 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:opacity-60"
                        >
                            Save Revision
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- History Modal --}}
    @if ($showHistoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-[1px]">
            <div class="w-full max-w-4xl overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-3.5">
                    <h2 class="text-base font-semibold text-slate-900">
                        Cost History — <span class="font-mono text-indigo-700">{{ $historyItemCode }}</span>
                    </h2>
                    <button
                        type="button"
                        wire:click="closeHistoryModal"
                        class="rounded-lg p-1 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600"
                        aria-label="Close"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[70vh] overflow-y-auto px-5 py-4">
                    @if ($historyItemName !== '')
                        <p class="mb-3 text-xs text-slate-500">{{ $historyItemName }}</p>
                    @endif

                    @if (empty($historyRows))
                        <p class="py-8 text-center text-sm text-slate-500">
                            No transport cost revisions recorded yet.
                        </p>
                    @else
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="min-w-full divide-y divide-slate-200 text-sm">
                                <thead class="bg-slate-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Status</th>
                                        <th class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wider text-slate-600">Amount</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Basis</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Effective From</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Effective To</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">By</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-slate-600">Notes</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    @foreach ($historyRows as $row)
                                        <tr>
                                            <td class="whitespace-nowrap px-3 py-2">
                                                @if ($row['is_active'])
                                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">Active</span>
                                                @else
                                                    <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-600">Closed</span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-2 text-right font-medium text-slate-900">
                                                {{ $row['currency'] }} {{ number_format($row['amount'], 4) }}
                                            </td>
                                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $costBases[$row['cost_basis']] ?? $row['cost_basis'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $row['effective_from'] ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $row['effective_to'] ?? '—' }}</td>
                                            <td class="whitespace-nowrap px-3 py-2 text-slate-600">{{ $row['created_by'] }}</td>
                                            <td class="px-3 py-2 text-xs text-slate-600">{{ $row['notes'] ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                <div class="flex justify-end border-t border-slate-200 bg-slate-50 px-5 py-3">
                    <button
                        type="button"
                        wire:click="closeHistoryModal"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50"
                    >
                        Close
                    </button>
                </div>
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
