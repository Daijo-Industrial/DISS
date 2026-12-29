<div class="space-y-5">
    @php
        $pendingApprovalsCount = $kpis['pending_approvals'] ?? 0;
        $user = auth()->user();
        $departmentName = $user->employee?->department?->name ?? ($user->employee?->position ?? ($user->roles->first()?->name ?? 'Member'));
    @endphp

    {{-- Page Header (Console style: direct, zero greeting fluff) --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div class="min-w-0">
            <h1 class="text-xl font-semibold tracking-tight text-slate-900">Dashboard</h1>
            <p class="text-xs text-slate-500 mt-0.5 tabular-nums">
                {{ $departmentName }} · {{ \Carbon\Carbon::now()->format('j F Y') }}@if(isset($kpis['last_fetched_at'])) · Synced {{ \Carbon\Carbon::parse($kpis['last_fetched_at'])->diffForHumans() }}@endif
            </p>
        </div>
        @if ($pendingApprovalsCount > 0)
            <span class="inline-flex items-center gap-1.5 self-start sm:self-center px-2.5 py-1 rounded-md bg-amber-50 border border-amber-200 text-amber-700 text-xs font-medium tabular-nums">
                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                {{ number_format($pendingApprovalsCount) }} pending approval
            </span>
        @endif
    </div>

    {{-- Quick Access Strip (compact flat links) --}}
    @if (!empty($quickAccessItems))
        <section class="bg-white border border-slate-200 rounded-lg overflow-hidden">
            <div class="px-4 py-2.5 border-b border-slate-200 flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Quick Access</h2>
                <span class="text-[11px] text-slate-400 tabular-nums">{{ count($quickAccessItems) }} pinned</span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 divide-x divide-y divide-slate-100">
                @foreach ($quickAccessItems as $quickItem)
                    <a href="{{ route($quickItem['route'], $quickItem['params'] ?? []) }}"
                        class="group flex items-center gap-2.5 px-3.5 py-3 hover:bg-slate-50 transition-colors min-w-0">
                        <span class="w-4 h-4 text-slate-400 group-hover:text-indigo-600 transition-colors shrink-0 flex items-center justify-center">
                            @include('new.layouts.partials.nav-icon', ['name' => $quickItem['icon'] ?? 'circle'])
                        </span>
                        <div class="min-w-0 flex-1">
                            <span class="block text-[13px] font-medium text-slate-800 group-hover:text-slate-950 truncate">
                                {{ $quickItem['label'] }}
                            </span>
                            @if (!empty($quickItem['section']))
                                <span class="block text-[11px] text-slate-400 truncate">
                                    {{ $quickItem['section'] }}
                                </span>
                            @endif
                        </div>
                        @if (!empty($quickItem['pinned']))
                            <i class="bi bi-pin-angle-fill text-[10px] text-amber-500 shrink-0" title="Pinned"></i>
                        @endif
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Workspace Grid (Pending Approvals & Recent Requests) --}}
    <div class="grid grid-cols-12 gap-4">
        @if ($pendingApprovalsCount > 0)
            <div class="col-span-12 lg:col-span-7 min-w-0">
                @livewire('dashboard.widgets.approval-queue')
            </div>
            <div class="col-span-12 lg:col-span-5 min-w-0">
                @livewire('dashboard.widgets.my-submissions')
            </div>
        @else
            <div class="col-span-12 min-w-0">
                @livewire('dashboard.widgets.my-submissions')
            </div>
        @endif
    </div>
</div>
