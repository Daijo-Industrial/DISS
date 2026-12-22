<div class="space-y-6">
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Dashboard</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                IT asset health &amp; maintenance queue for <span class="font-medium text-slate-700">Period {{ $currentPeriod }} · {{ $currentYear }}</span>
            </p>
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
            <a
                href="{{ route('assets.maintenance-reports', ['create' => 1]) }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 transition"
            >
                <i class="bi bi-clipboard2-plus"></i>
                New Report
            </a>
            <a
                href="{{ route('assets.manage') }}"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition"
            >
                <i class="bi bi-plus-lg"></i>
                Manage Assets
            </a>
        </div>
    </div>

    <!-- Compact KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('assets.manage') }}" class="bg-white rounded-lg border border-slate-200 p-4 hover:border-slate-300 transition block group">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Total Assets</span>
                <i class="bi bi-laptop text-slate-400 group-hover:text-indigo-600 transition"></i>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ number_format($totalAssets) }}</div>
            <div class="mt-1 text-xs text-slate-500">{{ number_format($inStockAssets) }} ready in stock</div>
        </a>

        <a href="{{ route('assets.manage', ['selectedStatus' => 'assigned']) }}" class="bg-white rounded-lg border border-slate-200 p-4 hover:border-slate-300 transition block group">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Assigned</span>
                <i class="bi bi-person-check text-slate-400 group-hover:text-blue-600 transition"></i>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ number_format($assignedAssets) }}</div>
            <div class="mt-1 text-xs text-slate-500">
                {{ $totalAssets > 0 ? round(($assignedAssets / $totalAssets) * 100) : 0 }}% utilization
            </div>
        </a>

        <a href="{{ route('assets.maintenance-reports', ['selectedPeriod' => $currentPeriod, 'selectedYear' => $currentYear]) }}" class="bg-white rounded-lg border border-slate-200 p-4 hover:border-slate-300 transition block group">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Due Maintenance (P{{ $currentPeriod }})</span>
                <i class="bi bi-clipboard2-check text-slate-400 group-hover:text-amber-600 transition"></i>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight {{ $dueForMaintenanceCount > 0 ? 'text-amber-600' : 'text-slate-900' }} tabular-nums">{{ number_format($dueForMaintenanceCount) }}</div>
            <div class="mt-1 text-xs text-slate-500">Active assets unchecked</div>
        </a>

        <a href="{{ route('consumables.manage') }}" class="bg-white rounded-lg border border-slate-200 p-4 hover:border-slate-300 transition block group">
            <div class="flex items-center justify-between text-xs font-medium text-slate-500">
                <span>Consumables Stock</span>
                <i class="bi bi-box-seam text-slate-400 group-hover:text-rose-600 transition"></i>
            </div>
            <div class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums">{{ number_format($totalConsumablesInStock) }}</div>
            <div class="mt-1 text-xs {{ $lowStockConsumables > 0 ? 'text-rose-600 font-medium' : 'text-slate-500' }}">
                {{ number_format($lowStockConsumables) }} low stock items
            </div>
        </a>
    </div>

    <!-- Charts Row -->
    <div class="grid grid-cols-1 lg:grid-cols-5 gap-4">
        <!-- Assets by Status Donut -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200 p-5 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Assets by Status</h2>
                    <p class="text-xs text-slate-500">Lifecycle distribution</p>
                </div>
            </div>
            <div class="relative flex-1 min-h-[220px] flex items-center justify-center" wire:ignore>
                <canvas id="itam-status-chart"></canvas>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs">
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-emerald-500"></span>In Stock</span>
                    <span class="font-mono font-medium text-slate-900">{{ $statusCounts['in_stock'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-blue-500"></span>Assigned</span>
                    <span class="font-mono font-medium text-slate-900">{{ $statusCounts['assigned'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-amber-500"></span>Maintenance</span>
                    <span class="font-mono font-medium text-slate-900">{{ $statusCounts['maintenance'] ?? 0 }}</span>
                </div>
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-slate-600"><span class="w-2 h-2 rounded-full bg-slate-400"></span>Retired</span>
                    <span class="font-mono font-medium text-slate-900">{{ $statusCounts['retired'] ?? 0 }}</span>
                </div>
            </div>
        </div>

        <!-- Assets by Category Bar -->
        <div class="lg:col-span-3 bg-white rounded-lg border border-slate-200 p-5 flex flex-col">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Top Categories</h2>
                    <p class="text-xs text-slate-500">Asset count across top 6 categories</p>
                </div>
                <a href="{{ route('assets.settings', ['tab' => 'categories']) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Manage</a>
            </div>
            <div class="relative flex-1 min-h-[240px]" wire:ignore>
                <canvas id="itam-category-chart"></canvas>
            </div>
        </div>
    </div>

    <!-- Bottom Row: Attention Required + Recent Assets -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <!-- Attention Required Queue -->
        <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200">
                <h2 class="text-sm font-semibold text-slate-900">Attention Required</h2>
                <p class="text-xs text-slate-500">Items needing IT admin action</p>
            </div>
            <div class="divide-y divide-slate-100">
                <a href="{{ route('assets.maintenance-reports', ['selectedPeriod' => $currentPeriod, 'selectedYear' => $currentYear]) }}" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-md bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <i class="bi bi-clipboard2-check text-sm"></i>
                        </span>
                        <div>
                            <div class="text-sm font-medium text-slate-900">Maintenance Due</div>
                            <div class="text-xs text-slate-500">Unchecked in Period {{ $currentPeriod }}</div>
                        </div>
                    </div>
                    <span class="font-mono text-sm font-semibold px-2 py-0.5 rounded-md {{ $dueForMaintenanceCount > 0 ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $dueForMaintenanceCount }}
                    </span>
                </a>

                <a href="{{ route('assets.manage', ['selectedStatus' => 'maintenance']) }}" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-md bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <i class="bi bi-wrench-adjustable text-sm"></i>
                        </span>
                        <div>
                            <div class="text-sm font-medium text-slate-900">Pending Services</div>
                            <div class="text-xs text-slate-500">Service records awaiting apply</div>
                        </div>
                    </div>
                    <span class="font-mono text-sm font-semibold px-2 py-0.5 rounded-md {{ $pendingServicesCount > 0 ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $pendingServicesCount }}
                    </span>
                </a>

                <div class="px-5 py-3 flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-md bg-orange-50 text-orange-600 flex items-center justify-center shrink-0">
                            <i class="bi bi-shield-exclamation text-sm"></i>
                        </span>
                        <div>
                            <div class="text-sm font-medium text-slate-900">Warranty Expiring</div>
                            <div class="text-xs text-slate-500">≤30d: {{ $warrantyExpiring30 }} · ≤60d: {{ $warrantyExpiring60 }}</div>
                        </div>
                    </div>
                    <span class="font-mono text-sm font-semibold px-2 py-0.5 rounded-md {{ $warrantyExpiring30 > 0 ? 'bg-orange-50 text-orange-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $warrantyExpiring30 }}
                    </span>
                </div>

                <a href="{{ route('consumables.manage') }}" class="px-5 py-3 flex items-center justify-between hover:bg-slate-50 transition">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-md bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                            <i class="bi bi-exclamation-triangle text-sm"></i>
                        </span>
                        <div>
                            <div class="text-sm font-medium text-slate-900">Low Stock Consumables</div>
                            <div class="text-xs text-slate-500">At or below minimum stock</div>
                        </div>
                    </div>
                    <span class="font-mono text-sm font-semibold px-2 py-0.5 rounded-md {{ $lowStockConsumables > 0 ? 'bg-rose-50 text-rose-700' : 'bg-slate-100 text-slate-500' }}">
                        {{ $lowStockConsumables }}
                    </span>
                </a>
            </div>
        </div>

        <!-- Recently Added Assets Table -->
        <div class="lg:col-span-2 bg-white rounded-lg border border-slate-200 overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Recently Added Assets</h2>
                    <p class="text-xs text-slate-500">Latest records registered in inventory</p>
                </div>
                <a href="{{ route('assets.manage') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">View all &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5">Asset</th>
                            <th class="px-4 py-2.5">Category</th>
                            <th class="px-4 py-2.5">Location</th>
                            <th class="px-4 py-2.5">Status</th>
                            <th class="px-5 py-2.5 text-right">Warranty</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentAssets as $asset)
                            @php
                                $pillMap = [
                                    'in_stock' => ['label' => 'In Stock', 'dot' => 'bg-emerald-500', 'cls' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
                                    'assigned' => ['label' => 'Assigned', 'dot' => 'bg-blue-500', 'cls' => 'bg-blue-50 text-blue-700 ring-blue-600/20'],
                                    'maintenance' => ['label' => 'Maintenance', 'dot' => 'bg-amber-500', 'cls' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
                                    'retired' => ['label' => 'Retired', 'dot' => 'bg-slate-400', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-500/20'],
                                ];
                                $p = $pillMap[$asset->status] ?? ['label' => ucfirst($asset->status), 'dot' => 'bg-slate-400', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-500/20'];
                            @endphp
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="px-5 py-2.5">
                                    <a href="{{ route('assets.show', $asset->id) }}" class="group block">
                                        <span class="font-mono text-xs font-semibold text-indigo-600 group-hover:underline">{{ $asset->asset_tag }}</span>
                                        <span class="block text-sm font-medium text-slate-900">{{ $asset->name }}</span>
                                    </a>
                                </td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $asset->category->name ?? '-' }}</td>
                                <td class="px-4 py-2.5 text-xs text-slate-600">{{ $asset->location->name ?? '-' }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 text-[11px] font-medium rounded-full ring-1 ring-inset {{ $p['cls'] }}">
                                        <span class="w-1.5 h-1.5 rounded-full {{ $p['dot'] }}"></span>
                                        {{ $p['label'] }}
                                    </span>
                                </td>
                                <td class="px-5 py-2.5 text-right font-mono text-xs text-slate-500">
                                    {{ optional($asset->warranty_expiry)->format('Y-m-d') ?? '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-sm text-slate-400">No assets registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    (function () {
        function renderItamDashboardCharts() {
            if (typeof window.Chart === 'undefined') return;
            window.__itamCharts = window.__itamCharts || {};

            const statusCanvas = document.getElementById('itam-status-chart');
            if (statusCanvas) {
                if (window.__itamCharts.status) window.__itamCharts.status.destroy();
                @php
                    $statusChartData = [
                        (int) ($statusCounts['in_stock'] ?? 0),
                        (int) ($statusCounts['assigned'] ?? 0),
                        (int) ($statusCounts['maintenance'] ?? 0),
                        (int) ($statusCounts['retired'] ?? 0),
                    ];
                @endphp
                const statusData = @json($statusChartData);
                window.__itamCharts.status = new window.Chart(statusCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: ['In Stock', 'Assigned', 'Maintenance', 'Retired'],
                        datasets: [{
                            data: statusData,
                            backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#94a3b8'],
                            borderWidth: 2,
                            borderColor: '#ffffff',
                            hoverOffset: 4,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        plugins: {
                            legend: { display: false },
                        },
                    },
                });
            }

            const catCanvas = document.getElementById('itam-category-chart');
            if (catCanvas) {
                if (window.__itamCharts.category) window.__itamCharts.category.destroy();
                window.__itamCharts.category = new window.Chart(catCanvas, {
                    type: 'bar',
                    data: {
                        labels: @json($categoryChart['labels']),
                        datasets: [{
                            label: 'Assets',
                            data: @json($categoryChart['data']),
                            backgroundColor: '#4f46e5',
                            borderRadius: 5,
                            barThickness: 20,
                        }],
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                        },
                        scales: {
                            x: {
                                beginAtZero: true,
                                ticks: { precision: 0, color: '#64748b', font: { size: 11 } },
                                grid: { color: '#f1f5f9' },
                            },
                            y: {
                                ticks: { color: '#334155', font: { size: 12, weight: '500' } },
                                grid: { display: false },
                            },
                        },
                    },
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', renderItamDashboardCharts);
        } else {
            renderItamDashboardCharts();
        }
        document.addEventListener('livewire:navigated', renderItamDashboardCharts);
    })();
</script>
@endpush
