@section('title', 'Ringkasan Lembur Karyawan')
@section('page-title', 'Ringkasan Lembur Karyawan')
@section('page-subtitle', 'Pantau total jam lembur rencana vs aktual, kepatuhan batas jam, dan distribusi departemen.')

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    {{-- Header --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900 tracking-tight">Ringkasan Lembur Karyawan</h1>
            <p class="mt-0.5 text-sm text-slate-500">
                Rekap jam lembur yang telah disetujui berdasarkan rentang tanggal, departemen, dan cabang.
            </p>
            @if ($hasValidRange)
                <div class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700">
                    <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <span>
                        {{ \Carbon\Carbon::parse($startDate)->translatedFormat('d M Y') }}
                        &mdash;
                        {{ \Carbon\Carbon::parse($endDate)->translatedFormat('d M Y') }}
                    </span>
                </div>
            @endif
        </div>

        <div class="flex items-center gap-2">
            @if ($hasValidRange && $totalEmployees > 0)
                <a href="{{ $exportUrl }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-1 transition">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Export Excel
                </a>
            @endif
        </div>
    </div>

    {{-- Global Filter Bar --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm p-4 sm:p-5 space-y-4">
        {{-- Quick Date Presets --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-slate-500 mr-1">Periode Cepat:</span>
                <button type="button" wire:click="applyPreset('this_month')"
                    class="rounded-full px-3 py-1 text-xs font-semibold transition {{ $preset === 'this_month' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Bulan Ini
                </button>
                <button type="button" wire:click="applyPreset('last_month')"
                    class="rounded-full px-3 py-1 text-xs font-semibold transition {{ $preset === 'last_month' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Bulan Lalu
                </button>
                <button type="button" wire:click="$set('preset', 'custom')"
                    class="rounded-full px-3 py-1 text-xs font-semibold transition {{ $preset === 'custom' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                    Kustom
                </button>
            </div>

            @if ($deptId || $branch || trim($search) !== '' || $onlyFlagged || ($thresholdOverride !== null && $thresholdOverride !== ''))
                <button type="button" wire:click="resetFilters"
                    class="text-xs font-medium text-rose-600 hover:text-rose-700 transition">
                    Reset Filter
                </button>
            @endif
        </div>

        {{-- Filter Inputs --}}
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6 items-end">
            <div>
                <label for="summary_start_date" class="block text-xs font-medium text-slate-700">Tanggal Mulai</label>
                <input type="date" id="summary_start_date" wire:model.live="startDate"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
            </div>

            <div>
                <label for="summary_end_date" class="block text-xs font-medium text-slate-700">Tanggal Selesai</label>
                <input type="date" id="summary_end_date" wire:model.live="endDate"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
            </div>

            <div>
                <label for="summary_dept" class="block text-xs font-medium text-slate-700">Departemen</label>
                <select id="summary_dept" wire:model.live="deptId"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                    <option value="">Semua Departemen</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept['id'] }}">{{ $dept['name'] }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="summary_branch" class="block text-xs font-medium text-slate-700">Cabang</label>
                <select id="summary_branch" wire:model.live="branch"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
                    <option value="">Semua Cabang</option>
                    @foreach ($branches as $branchOption)
                        <option value="{{ $branchOption }}">{{ $branchOption }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="summary_threshold" class="block text-xs font-medium text-slate-700">
                    Batas Jam
                    <span class="text-[10px] text-slate-400 font-normal">(PP 35: {{ number_format($defaultThresholdHours, 1) }})</span>
                </label>
                <input type="number" step="0.5" min="1" id="summary_threshold" wire:model.live.debounce.400ms="thresholdOverride"
                    placeholder="{{ number_format($defaultThresholdHours, 1) }}"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
            </div>

            <div>
                <label for="summary_search" class="block text-xs font-medium text-slate-700">Cari NIK / Nama</label>
                <input type="text" id="summary_search" wire:model.live.debounce.300ms="search"
                    placeholder="Ketik NIK atau nama..."
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs sm:text-sm text-slate-900 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/40">
            </div>
        </div>

        {{-- Active Filter Pills --}}
        @if ($activeDeptName || $branch || trim($search) !== '' || $onlyFlagged || ($thresholdOverride !== null && $thresholdOverride !== ''))
            <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-slate-100">
                <span class="text-[11px] font-medium text-slate-400 uppercase tracking-wide">Filter Aktif:</span>
                @if ($activeDeptName)
                    <button type="button" wire:click="clearFilter('dept_id')"
                        class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                        Departemen: {{ $activeDeptName }} <span class="text-indigo-400">&times;</span>
                    </button>
                @endif
                @if ($branch)
                    <button type="button" wire:click="clearFilter('branch')"
                        class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                        Cabang: {{ $branch }} <span class="text-indigo-400">&times;</span>
                    </button>
                @endif
                @if (trim($search) !== '')
                    <button type="button" wire:click="clearFilter('search')"
                        class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 hover:bg-indigo-100">
                        Cari: "{{ $search }}" <span class="text-indigo-400">&times;</span>
                    </button>
                @endif
                @if ($thresholdOverride !== null && $thresholdOverride !== '')
                    <button type="button" wire:click="clearFilter('threshold')"
                        class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 hover:bg-amber-100">
                        Batas: {{ number_format($thresholdHours, 1) }} jam <span class="text-amber-400">&times;</span>
                    </button>
                @endif
                @if ($onlyFlagged)
                    <button type="button" wire:click="clearFilter('flagged')"
                        class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2.5 py-0.5 text-xs font-medium text-rose-700 hover:bg-rose-100">
                        Hanya Melebihi Batas <span class="text-rose-400">&times;</span>
                    </button>
                @endif
            </div>
        @endif

        @if (! $hasValidRange)
            <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-xs text-amber-800">
                Tanggal selesai harus sama dengan atau setelah tanggal mulai.
            </div>
        @endif
    </div>

    {{-- KPI Cards (4 cards) --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Karyawan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($totalEmployees) }}</p>
            <p class="mt-1 text-xs text-slate-500">Karyawan dengan lembur disetujui</p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Total Jam Lembur</p>
            <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($totalPlannedHours, 2) }} <span class="text-sm font-medium text-slate-500">jam</span></p>
            <p class="mt-1 text-xs text-slate-500">
                @if ($hasAnyActual)
                    Aktual JPayroll: <span class="font-semibold text-slate-700">{{ number_format($totalActualHours, 2) }} jam</span>
                @else
                    Belum ada data aktual JPayroll
                @endif
            </p>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">Rata-rata / Karyawan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ number_format($avgHours, 2) }} <span class="text-sm font-medium text-slate-500">jam</span></p>
            <p class="mt-1 text-xs text-slate-500">Dalam periode yang dipilih</p>
        </div>

        <button type="button" wire:click="toggleFlaggedFilter"
            class="text-left rounded-2xl border p-4 shadow-sm transition {{ $onlyFlagged ? 'border-rose-400 bg-rose-50 ring-2 ring-rose-500/20' : 'border-slate-200 bg-white hover:border-rose-300' }}">
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-semibold uppercase tracking-wide {{ $flaggedCount > 0 ? 'text-rose-600' : 'text-slate-400' }}">Perlu Perhatian</p>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $onlyFlagged ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700' }}">
                    {{ $onlyFlagged ? 'Aktif' : 'Filter' }}
                </span>
            </div>
            <p class="mt-2 text-2xl font-bold {{ $flaggedCount > 0 ? 'text-rose-700' : 'text-slate-900' }}">{{ number_format($flaggedCount) }}</p>
            <p class="mt-1 text-xs text-slate-500">Melebihi batas {{ number_format($thresholdHours, 1) }} jam</p>
        </button>
    </div>

    {{-- Mini Bar Chart: Distribusi Departemen --}}
    @if ($departmentBreakdown->count() > 0)
        <div class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-slate-900">Distribusi Jam Lembur per Departemen</h2>
                <span class="text-xs text-slate-400">Top {{ $departmentBreakdown->count() }} departemen</span>
            </div>
            <div class="space-y-2.5">
                @foreach ($departmentBreakdown as $deptBar)
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-medium text-slate-700 truncate pr-3">
                                {{ $deptBar['dept_name'] }}
                                <span class="text-slate-400 font-normal">({{ $deptBar['employees_count'] }} org)</span>
                            </span>
                            <span class="font-semibold text-slate-800 whitespace-nowrap">
                                {{ number_format($deptBar['total_ot'], 2) }} jam
                                <span class="text-slate-400 font-normal">({{ number_format($deptBar['percentage'], 1) }}%)</span>
                            </span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                            <div class="h-full rounded-full bg-indigo-500 transition-all duration-300"
                                style="width: {{ max(2, min(100, $deptBar['percentage'])) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Data Table --}}
    <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden relative">
        <div wire:loading.flex class="absolute inset-0 z-20 items-center justify-center bg-white/60 backdrop-blur-[1px]">
            <div class="inline-flex items-center gap-2 rounded-lg bg-slate-900 px-3 py-2 text-xs font-medium text-white shadow">
                <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>
                Memuat data...
            </div>
        </div>

        <div class="px-4 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-slate-500">
                Menampilkan <span class="font-semibold text-slate-700">{{ $rows->total() }}</span> karyawan
                @if ($onlyFlagged)
                    <span class="text-rose-600 font-medium">(hanya yang melebihi batas)</span>
                @endif
            </p>
            <div class="flex items-center gap-2 text-xs text-slate-600">
                <label for="summary_per_page">Baris:</label>
                <select id="summary_per_page" wire:model.live="perPage"
                    class="rounded-md border border-slate-300 bg-white px-2 py-1 text-xs focus:border-indigo-500 focus:outline-none">
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
        </div>

        @if ($rows->count() > 0)
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs sm:text-sm">
                    <thead class="bg-slate-50 sticky top-0 z-10">
                        <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <th class="px-4 py-3 text-left whitespace-nowrap">
                                <button type="button" wire:click="sortByColumn('NIK')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                    NIK
                                    @if ($sortBy === 'NIK')<span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                                </button>
                            </th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">
                                <button type="button" wire:click="sortByColumn('name')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                    Karyawan
                                    @if ($sortBy === 'name')<span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                                </button>
                            </th>
                            <th class="px-4 py-3 text-left whitespace-nowrap">
                                <button type="button" wire:click="sortByColumn('start_date')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                    Periode Lembur
                                    @if ($sortBy === 'start_date')<span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                                </button>
                            </th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">
                                <button type="button" wire:click="sortByColumn('sessions_count')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                    Sesi
                                    @if ($sortBy === 'sessions_count')<span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                                </button>
                            </th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="sortByColumn('total_ot')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                    Rencana (Jam)
                                    @if ($sortBy === 'total_ot')<span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                                </button>
                            </th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">
                                <button type="button" wire:click="sortByColumn('actual_ot')" class="inline-flex items-center gap-1 hover:text-slate-800">
                                    Aktual (Jam)
                                    @if ($sortBy === 'actual_ot')<span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>@endif
                                </button>
                            </th>
                            <th class="px-4 py-3 text-center whitespace-nowrap">Status</th>
                            <th class="px-4 py-3 text-right whitespace-nowrap">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($rows as $row)
                            <tr class="{{ $row['is_flagged'] ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'hover:bg-slate-50' }} transition">
                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="font-mono text-xs font-medium text-slate-700 bg-slate-100 px-2 py-0.5 rounded">
                                        {{ $row['NIK'] !== '' ? $row['NIK'] : '-' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-slate-900">{{ $row['name'] ?: '-' }}</div>
                                    <div class="text-[11px] text-slate-500">
                                        {{ $row['dept_name'] ?: 'Tanpa Departemen' }}
                                        @if ($row['branch'])
                                            <span class="mx-1">&middot;</span>{{ $row['branch'] }}
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs text-slate-600">
                                    {{ \Carbon\Carbon::parse($row['start_date'])->translatedFormat('d M Y') }}
                                    @if ($row['end_date'] !== $row['start_date'])
                                        <span class="text-slate-400">&mdash;</span>
                                        {{ \Carbon\Carbon::parse($row['end_date'])->translatedFormat('d M Y') }}
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center justify-center rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                        {{ $row['sessions_count'] }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap font-semibold {{ $row['is_flagged'] ? 'text-rose-700' : 'text-emerald-700' }}">
                                    {{ number_format($row['total_ot'], 2) }}
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($row['has_actual'])
                                        @php $diff = round($row['actual_ot'] - $row['total_ot'], 2); @endphp
                                        <div class="font-semibold text-slate-800">{{ number_format($row['actual_ot'], 2) }}</div>
                                        @if ($diff != 0.0)
                                            <div class="text-[10px] font-medium {{ $diff > 0 ? 'text-amber-600' : 'text-sky-600' }}">
                                                {{ $diff > 0 ? '+' : '' }}{{ number_format($diff, 2) }} jam
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center whitespace-nowrap">
                                    @if ($row['is_flagged'])
                                        <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-semibold text-rose-700">
                                            Melebihi Batas
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-medium text-emerald-700">
                                            Normal
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <button type="button"
                                        wire:click="openDetail(@js($row['NIK']), @js($row['name']))"
                                        class="inline-flex items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50 hover:text-indigo-600 transition">
                                        Detail Sesi
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($rows->hasPages())
                <div class="px-4 py-3 border-t border-slate-100 bg-slate-50/50">
                    {{ $rows->links() }}
                </div>
            @endif
        @else
            <div class="flex flex-col items-center justify-center gap-2 py-14 px-4 text-center">
                <div class="rounded-full bg-slate-100 p-3 text-slate-400">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <p class="text-sm font-semibold text-slate-800">
                    Tidak ada data lembur ditemukan
                </p>
                <p class="text-xs text-slate-500 max-w-md">
                    @if ($onlyFlagged)
                        Tidak ada karyawan yang melebihi batas {{ number_format($thresholdHours, 1) }} jam pada periode dan filter ini.
                    @else
                        Coba ubah rentang tanggal, departemen, cabang, atau kata kunci pencarian untuk melihat ringkasan lembur.
                    @endif
                </p>
            </div>
        @endif
    </div>

    {{-- Slide-over Drawer: Individual Overtime Sessions --}}
    @if ($selectedEmployee)
        <div class="fixed inset-0 z-50 overflow-hidden" role="dialog" aria-modal="true">
            <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-[1px]" wire:click="closeDetail"></div>

            <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div class="w-screen max-w-xl bg-white shadow-2xl flex flex-col">
                    {{-- Drawer Header --}}
                    <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-base font-semibold text-slate-900">{{ $selectedEmployee['name'] ?: '-' }}</h3>
                                @if ($selectedEmployee['is_flagged'])
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-semibold text-rose-700">
                                        Melebihi Batas
                                    </span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">
                                NIK: <span class="font-mono font-medium text-slate-700">{{ $selectedEmployee['NIK'] ?: '-' }}</span>
                                &middot; {{ $selectedEmployee['dept_name'] ?: 'Tanpa Departemen' }}
                                @if ($selectedEmployee['branch'])
                                    &middot; {{ $selectedEmployee['branch'] }}
                                @endif
                            </p>
                        </div>
                        <button type="button" wire:click="closeDetail"
                            class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 transition">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- Drawer Totals --}}
                    <div class="grid grid-cols-3 gap-3 px-5 py-3 bg-slate-50 border-b border-slate-200 text-xs">
                        <div>
                            <p class="text-slate-400 uppercase text-[10px] font-semibold">Total Sesi</p>
                            <p class="mt-0.5 font-bold text-slate-900">{{ $selectedEmployee['sessions_count'] }} sesi</p>
                        </div>
                        <div>
                            <p class="text-slate-400 uppercase text-[10px] font-semibold">Rencana</p>
                            <p class="mt-0.5 font-bold text-emerald-700">{{ number_format($selectedEmployee['total_ot'], 2) }} jam</p>
                        </div>
                        <div>
                            <p class="text-slate-400 uppercase text-[10px] font-semibold">Aktual</p>
                            <p class="mt-0.5 font-bold text-slate-800">
                                {{ $selectedEmployee['has_actual'] ? number_format($selectedEmployee['actual_ot'], 2) . ' jam' : '-' }}
                            </p>
                        </div>
                    </div>

                    {{-- Sessions List --}}
                    <div class="flex-1 overflow-y-auto px-5 py-4 space-y-3">
                        @foreach ($selectedEmployee['sessions'] as $session)
                            <div class="rounded-xl border border-slate-200 p-3.5 hover:border-indigo-200 transition">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-semibold text-slate-900">
                                            {{ \Carbon\Carbon::parse($session['start_date'])->translatedFormat('d M Y') }}
                                            <span class="text-slate-400 font-normal ml-1">
                                                {{ \Carbon\Carbon::parse($session['start_time'])->format('H:i') }}
                                                &ndash;
                                                {{ \Carbon\Carbon::parse($session['end_time'])->format('H:i') }}
                                            </span>
                                        </p>
                                        <p class="mt-1 text-xs text-slate-600">
                                            {{ $session['job_desc'] ?: 'Tidak ada deskripsi pekerjaan' }}
                                        </p>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <div class="text-xs font-bold text-emerald-700">{{ number_format($session['planned_hours'], 2) }} jam</div>
                                        @if ($session['actual_hours'] !== null)
                                            <div class="text-[10px] font-medium text-slate-500">Aktual: {{ number_format($session['actual_hours'], 2) }} jam</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-2.5 pt-2 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                                    <div class="flex items-center gap-3">
                                        <span>Istirahat: {{ $session['break'] }} mnt</span>
                                        @if (! empty($session['voucher']))
                                            <span class="font-mono text-slate-600">Voucher: {{ $session['voucher'] }}</span>
                                        @endif
                                    </div>
                                    <a href="{{ route('overtime.detail', $session['header_id']) }}"
                                        class="font-medium text-indigo-600 hover:text-indigo-700">
                                        Form #{{ $session['header_id'] }} &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
