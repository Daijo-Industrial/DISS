<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Employees" subtitle="Employee directory and JPayroll sync">
        <x-slot:actions>
            <div x-data="{ open: false, phases: @entangle('syncPhases') }" class="relative">
                <button type="button" @click="open = !open" wire:loading.attr="disabled"
                    class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-indigo-600 hover:bg-indigo-700 text-xs font-medium text-white transition-colors disabled:opacity-50"
                    title="Sync from JPayroll">
                    <i class="bi bi-arrow-repeat text-xs" wire:loading.class="animate-spin" wire:target="sync"></i>
                    <span>Sync JPayroll</span>
                </button>

                {{-- Phase picker dropdown --}}
                <div x-show="open" @click.away="open = false" x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                    x-cloak
                    class="absolute right-0 mt-1.5 w-80 bg-white rounded-lg shadow-lg border border-slate-200 z-[100] overflow-hidden">
                    <div class="px-3.5 py-2.5 border-b border-slate-200">
                        <p class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Sync Phases</p>
                    </div>

                    <div class="p-2.5 space-y-1">
                        <label class="flex items-start gap-2.5 p-2 rounded-md cursor-pointer hover:bg-slate-50 transition-colors">
                            <input type="checkbox" x-model="phases" value="employees"
                                class="mt-0.5 w-4 h-4 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-medium text-slate-900">Employee Master</div>
                                <p class="text-[11px] text-slate-500">Upsert employee records from JPayroll</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-2 rounded-md cursor-pointer hover:bg-slate-50 transition-colors">
                            <input type="checkbox" x-model="phases" value="annual_leave"
                                class="mt-0.5 w-4 h-4 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-medium text-slate-900">Annual Leave</div>
                                <p class="text-[11px] text-slate-500">Refresh leave balance quotas</p>
                            </div>
                        </label>

                        <label class="flex items-start gap-2.5 p-2 rounded-md cursor-pointer hover:bg-slate-50 transition-colors">
                            <input type="checkbox" x-model="phases" value="attendance"
                                class="mt-0.5 w-4 h-4 rounded text-indigo-600 border-slate-300 focus:ring-indigo-500">
                            <div class="flex-1 min-w-0">
                                <div class="text-xs font-medium text-slate-900">Attendance Records</div>
                                <p class="text-[11px] text-slate-500">Import raw daily attendance data</p>
                            </div>
                        </label>

                        <div x-show="phases.includes('attendance')" x-cloak class="mx-2 mt-1 p-2.5 bg-slate-50 rounded-md border border-slate-200 space-y-2">
                            <p class="text-[11px] font-medium text-slate-600">Date Range</p>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-[11px] text-slate-500">From</label>
                                    <input type="date" wire:model="syncFromDate"
                                        class="w-full mt-0.5 px-2 py-1 text-xs bg-white border border-slate-200 rounded-md focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 outline-none font-mono">
                                </div>
                                <div>
                                    <label class="text-[11px] text-slate-500">To</label>
                                    <input type="date" wire:model="syncToDate"
                                        class="w-full mt-0.5 px-2 py-1 text-xs bg-white border border-slate-200 rounded-md focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 outline-none font-mono">
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400">Defaults to start of month to yesterday.</p>
                        </div>
                    </div>

                    <div class="px-3.5 py-2.5 flex items-center justify-between gap-3 border-t border-slate-200 bg-slate-50">
                        <span class="text-[11px] text-slate-500 tabular-nums">
                            <span x-text="phases.length"></span> selected
                        </span>
                        <button type="button" wire:click="sync" @click="open = false"
                            wire:loading.attr="disabled"
                            :disabled="phases.length === 0"
                            class="inline-flex items-center gap-1.5 h-7 px-3 bg-indigo-600 text-white rounded-md text-xs font-medium hover:bg-indigo-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="bi bi-arrow-repeat text-xs hidden" wire:loading.class.remove="hidden" wire:loading.class="animate-spin" wire:target="sync"></i>
                            Preview
                        </button>
                    </div>
                </div>
            </div>

            {{-- Sync History --}}
            <div x-data="{ histOpen: false }" class="relative">
                <button type="button" @click="histOpen = !histOpen"
                    class="inline-flex items-center gap-1.5 h-8 px-2.5 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 hover:border-slate-300 transition-colors"
                    title="Sync History">
                    <i class="bi bi-clock-history text-xs text-slate-500"></i>
                    <span class="hidden sm:inline">History</span>
                </button>

                <div x-show="histOpen" @click.away="histOpen = false" x-transition:enter="transition ease-out duration-100"
                    x-transition:enter-start="opacity-0 translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                    x-cloak
                    class="absolute right-0 mt-1.5 w-72 bg-white rounded-lg shadow-lg border border-slate-200 z-[100] overflow-hidden">
                    <div class="px-3.5 py-2 border-b border-slate-200">
                        <h4 class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Recent Syncs</h4>
                    </div>
                    <div class="max-h-64 overflow-y-auto divide-y divide-slate-100 custom-scrollbar">
                        @forelse($this->recentSyncs as $log)
                            <button type="button" wire:click="viewLog({{ $log->id }})" @click="histOpen = false"
                                class="w-full px-3.5 py-2.5 flex items-center justify-between hover:bg-slate-50 transition-colors text-left">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <span class="h-1.5 w-1.5 rounded-full shrink-0 {{ $log->status === 'completed' ? 'bg-emerald-500' : ($log->status === 'running' ? 'bg-blue-500' : 'bg-slate-400') }}"></span>
                                    <div class="min-w-0">
                                        <span class="block text-xs font-mono font-medium text-slate-900 tabular-nums">{{ $log->started_at?->format('d M, H:i') }}</span>
                                        @php
                                            $snapshotPhases = $log->results_snapshot['phases'] ?? [];
                                        @endphp
                                        @if(count($snapshotPhases))
                                            <span class="block text-[11px] text-slate-500 truncate">{{ implode(', ', $snapshotPhases) }}</span>
                                        @endif
                                    </div>
                                </div>
                                <i class="bi bi-chevron-right text-[10px] text-slate-400 shrink-0"></i>
                            </button>
                        @empty
                            <p class="px-3.5 py-4 text-xs text-slate-400">No recent syncs.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </x-slot:actions>
    </x-console.page-header>

    {{-- Filters --}}
    <div class="rounded-lg border border-slate-200 bg-white p-3" x-data="{
        localOpen: @js($showAdvancedFilters),
        init() {
            this.$watch('localOpen', value => $wire.set('showAdvancedFilters', value, false))
        }
    }">
        <div class="flex flex-col lg:flex-row gap-3 justify-between items-center">
            <div class="relative w-full lg:w-80">
                <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="text" wire:model.live.debounce.300ms="search" autofocus
                    class="flex h-8 w-full rounded-md border border-slate-200 bg-slate-50 pl-8 pr-3 text-xs text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                    placeholder="Search name or NIK...">
            </div>

            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto justify-end">
                <label class="flex items-center gap-1.5 cursor-pointer text-xs font-medium text-slate-700">
                    <input type="checkbox" wire:model.live="activeOnly" class="h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Active only
                </label>

                <button type="button" @click="localOpen = !localOpen"
                    class="inline-flex items-center gap-1.5 h-8 rounded-md px-2.5 text-xs font-medium border transition-colors"
                    :class="localOpen ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50'">
                    <i class="bi bi-funnel text-xs"></i>
                    Filters
                </button>

                <select wire:model.live="perPage"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    @foreach ([10, 25, 50, 100] as $option)
                        <option value="{{ $option }}">{{ $option }} / page</option>
                    @endforeach
                </select>

                <button type="button" wire:click="resetFilters"
                    class="h-8 w-8 inline-flex items-center justify-center text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-md transition-colors"
                    title="Clear filters">
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>
        </div>

        <div x-show="localOpen" x-collapse x-cloak class="mt-3 pt-3 border-t border-slate-200">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Branch</label>
                    <select wire:model.live="branch"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="">All branches</option>
                        @foreach ($this->availableBranches as $b)
                            <option value="{{ $b }}">{{ $b }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Department</label>
                    <select wire:model.live="deptCode"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="">All departments</option>
                        @foreach ($this->availableDepartments as $d)
                            <option value="{{ $d->dept_no }}">{{ $d->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Employment Status</label>
                    <select wire:model.live="employmentType"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white px-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        <option value="">All statuses</option>
                        @foreach ($this->availableEmploymentTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Main Data Grid --}}
    <x-employee.table :employees="$this->employees" />

    {{-- Overlays & Modals --}}
    <x-employee.modals :preview-data="$previewData" :active-log="$activeLog" :preview-phase="$previewPhase" :preview-tab="$previewTab" :preview-search="$previewSearch" />

    {{-- Persistent Drawer --}}
    <x-employee.audit-drawer :selected-employee="$selectedEmployee" />
</div>
