<div class="w-full space-y-5">
    {{-- Page Header --}}
    <x-console.page-header title="Audit Logs" :subtitle="number_format($activities->total()) . ' matching entries'">
        <x-slot:actions>
            <button type="button" wire:click="$refresh"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 hover:border-slate-300 transition-colors">
                <i class="bi bi-arrow-clockwise text-xs"></i>
                Refresh
            </button>
            <button type="button" wire:click="exportCsv" wire:loading.attr="disabled"
                class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-indigo-600 text-xs font-medium text-white hover:bg-indigo-700 transition-colors disabled:opacity-50">
                <i class="bi bi-download text-xs"></i>
                <span wire:loading.remove wire:target="exportCsv">Export CSV</span>
                <span wire:loading wire:target="exportCsv">Exporting...</span>
            </button>
        </x-slot:actions>
    </x-console.page-header>

    {{-- Compact KPI Strip (clickable quick-filters) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <button type="button" wire:click="applyQuickFilter('all')" class="text-left">
            <x-console.kpi
                label="Total Logs"
                :value="number_format($totalLogs)"
                icon="bi-journal-text"
                class="hover:border-slate-300 cursor-pointer"
            />
        </button>
        <button type="button" wire:click="applyQuickFilter('today')" class="text-left">
            <x-console.kpi
                label="Today"
                :value="number_format($todayLogs)"
                icon="bi-clock"
                :tone="$dateFilter === 'today' ? 'info' : 'neutral'"
                class="hover:border-slate-300 cursor-pointer {{ $dateFilter === 'today' ? 'border-indigo-300 ring-1 ring-indigo-500/20' : '' }}"
            />
        </button>
        <button type="button" wire:click="applyQuickFilter('deleted')" class="text-left">
            <x-console.kpi
                label="Deletions"
                :value="number_format($deletedLogs)"
                icon="bi-trash"
                :tone="$deletedLogs > 0 ? 'danger' : 'neutral'"
                class="hover:border-slate-300 cursor-pointer {{ $eventFilter === 'deleted' ? 'border-rose-300 ring-1 ring-rose-500/20' : '' }}"
            />
        </button>
        <x-console.kpi
            label="Active Actors (24h)"
            :value="number_format($activeCausers)"
            icon="bi-people"
        />
    </div>

    {{-- Integrated Table Card --}}
    <div class="bg-white border border-slate-200 rounded-lg overflow-hidden">
        {{-- Filter Toolbar --}}
        <div class="p-3 border-b border-slate-200 bg-slate-50/70 space-y-2.5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-7 gap-2.5">
                <div class="lg:col-span-2 relative">
                    <i class="bi bi-search text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input wire:model.live.debounce.300ms="search" type="search"
                        class="flex h-8 w-full rounded-md border border-slate-200 bg-white pl-8 pr-7 text-xs text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-colors"
                        placeholder="Search description, actor, subject ID..." />
                    @if($search)
                        <button type="button" wire:click="$set('search', '')" class="absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700">
                            <i class="bi bi-x text-sm"></i>
                        </button>
                    @endif
                </div>

                <select wire:model.live="logNameFilter"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">All channels</option>
                    @foreach($availableLogNames as $logName)
                        <option value="{{ $logName }}">{{ $logName }}</option>
                    @endforeach
                </select>

                <select wire:model.live="eventFilter"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">All events</option>
                    <option value="created">Created</option>
                    <option value="updated">Updated</option>
                    <option value="deleted">Deleted</option>
                </select>

                <select wire:model.live="subjectFilter"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">All subjects</option>
                    @foreach($availableSubjects as $fullClass => $shortName)
                        <option value="{{ $fullClass }}">{{ $shortName }}</option>
                    @endforeach
                </select>

                <select wire:model.live="dateFilter"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="">All time</option>
                    <option value="today">Today</option>
                    <option value="7days">Last 7 days</option>
                    <option value="30days">Last 30 days</option>
                    <option value="custom">Custom range</option>
                </select>

                <select wire:model.live="perPage"
                    class="h-8 rounded-md border border-slate-200 bg-white px-2.5 text-xs text-slate-700 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                    <option value="15">15 / page</option>
                    <option value="25">25 / page</option>
                    <option value="50">50 / page</option>
                    <option value="100">100 / page</option>
                </select>
            </div>

            @if($dateFilter === 'custom')
                <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200">
                    <span class="text-[11px] font-medium text-slate-500">Range</span>
                    <input wire:model.live="startDate" type="date"
                        class="h-7 px-2 rounded-md border border-slate-200 bg-white text-xs font-mono text-slate-700 focus:outline-none focus:border-indigo-500" />
                    <span class="text-xs text-slate-400">to</span>
                    <input wire:model.live="endDate" type="date"
                        class="h-7 px-2 rounded-md border border-slate-200 bg-white text-xs font-mono text-slate-700 focus:outline-none focus:border-indigo-500" />
                </div>
            @endif

            @if($search || $logNameFilter || $eventFilter || $subjectFilter || $dateFilter)
                <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-200 text-[11px]">
                    @if($search)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                            "{{ $search }}"
                            <button type="button" wire:click="$set('search', '')" class="text-slate-400 hover:text-slate-700"><i class="bi bi-x"></i></button>
                        </span>
                    @endif
                    @if($logNameFilter)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                            Channel: {{ $logNameFilter }}
                            <button type="button" wire:click="$set('logNameFilter', '')" class="text-slate-400 hover:text-slate-700"><i class="bi bi-x"></i></button>
                        </span>
                    @endif
                    @if($eventFilter)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                            Event: {{ ucfirst($eventFilter) }}
                            <button type="button" wire:click="$set('eventFilter', '')" class="text-slate-400 hover:text-slate-700"><i class="bi bi-x"></i></button>
                        </span>
                    @endif
                    @if($subjectFilter)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                            Subject: {{ class_basename($subjectFilter) }}
                            <button type="button" wire:click="$set('subjectFilter', '')" class="text-slate-400 hover:text-slate-700"><i class="bi bi-x"></i></button>
                        </span>
                    @endif
                    @if($dateFilter)
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                            Date: {{ ucfirst($dateFilter) }}
                            <button type="button" wire:click="$set('dateFilter', '')" class="text-slate-400 hover:text-slate-700"><i class="bi bi-x"></i></button>
                        </span>
                    @endif
                    <button type="button" wire:click="resetFilters" class="ml-1 text-indigo-600 hover:text-indigo-800 font-medium">
                        Clear all
                    </button>
                </div>
            @endif
        </div>

        {{-- Table --}}
        <div class="overflow-x-auto custom-scrollbar">
            <table class="w-full text-[13px] text-left">
                <thead class="text-[11px] text-slate-500 uppercase tracking-wider bg-slate-50 border-b border-slate-200 font-semibold">
                    <tr>
                        <th class="px-3 py-2.5">Timestamp</th>
                        <th class="px-3 py-2.5">Actor</th>
                        <th class="px-3 py-2.5">Event &amp; Description</th>
                        <th class="px-3 py-2.5">Subject</th>
                        <th class="px-3 py-2.5 text-right">Details</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($activities as $activity)
                        @php
                            $eventTone = match($activity->event) {
                                'created' => 'success',
                                'updated' => 'info',
                                'deleted' => 'danger',
                                default => 'neutral',
                            };
                        @endphp
                        <tr wire:key="activity-row-{{ $activity->id }}"
                            wire:click="inspectActivity({{ $activity->id }})"
                            class="hover:bg-slate-50/80 transition-colors cursor-pointer">
                            <td class="px-3 py-2.5 whitespace-nowrap">
                                <div class="font-mono text-xs text-slate-900 tabular-nums">{{ $activity->created_at->format('Y-m-d H:i:s') }}</div>
                                <div class="text-[11px] text-slate-400 tabular-nums">{{ $activity->created_at->diffForHumans() }}</div>
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap">
                                @if($activity->causer)
                                    <div class="font-medium text-slate-900 text-xs">{{ $activity->causer->name ?? 'Unknown' }}</div>
                                    <div class="text-[11px] text-slate-500 font-mono">{{ $activity->causer->email ?? class_basename($activity->causer_type) }}</div>
                                @else
                                    <div class="font-medium text-slate-600 text-xs">System</div>
                                    <div class="text-[11px] text-slate-400">Automated</div>
                                @endif
                            </td>

                            <td class="px-3 py-2.5 max-w-md">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <x-console.status-badge :tone="$eventTone">
                                        {{ $activity->event ?? 'action' }}
                                    </x-console.status-badge>
                                    @if($activity->log_name && $activity->log_name !== 'default')
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-mono bg-slate-100 text-slate-600 border border-slate-200">
                                            {{ $activity->log_name }}
                                        </span>
                                    @endif
                                </div>
                                <div class="text-xs text-slate-700 mt-1 truncate" title="{{ $activity->description }}">
                                    {{ $activity->description }}
                                </div>
                            </td>

                            <td class="px-3 py-2.5 whitespace-nowrap">
                                @if($activity->subject_type)
                                    <div class="text-xs font-medium text-slate-800">{{ class_basename($activity->subject_type) }}</div>
                                    <div class="text-[11px] font-mono text-slate-400 tabular-nums">#{{ $activity->subject_id }}</div>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>

                            <td class="px-3 py-2.5 text-right whitespace-nowrap">
                                <button type="button" wire:click.stop="inspectActivity({{ $activity->id }})"
                                    class="inline-flex items-center gap-1 h-7 px-2.5 rounded-md text-xs font-medium text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 hover:border-slate-300 transition-colors">
                                    Inspect
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-10 text-center">
                                <p class="text-xs text-slate-500 mb-3">No audit logs match the current filters.</p>
                                @if($search || $eventFilter || $subjectFilter || $dateFilter)
                                    <button type="button" wire:click="resetFilters"
                                        class="inline-flex items-center h-8 px-3 rounded-md border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                                        Clear filters
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($activities->hasPages())
            <div class="px-3.5 py-2.5 border-t border-slate-200 bg-slate-50">
                {{ $activities->links() }}
            </div>
        @endif
    </div>

    {{-- Right-Side Slide-Over Inspector Drawer --}}
    @if($selectedActivity)
        @php
            $selTone = match($selectedActivity->event) {
                'created' => 'success',
                'updated' => 'info',
                'deleted' => 'danger',
                default => 'neutral',
            };
        @endphp
        <div class="fixed inset-0 z-[120] overflow-hidden" role="dialog" aria-modal="true"
            x-data="{ copied: false }"
            @keydown.escape.window="$wire.closeInspection()">
            <div class="fixed inset-0 bg-slate-900/30" wire:click="closeInspection"></div>

            <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
                <div class="w-screen max-w-xl bg-white border-l border-slate-200 shadow-lg flex flex-col">
                    {{-- Drawer Header --}}
                    <div class="h-14 px-4 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                        <div class="min-w-0 flex items-center gap-2">
                            <h2 class="text-sm font-semibold text-slate-900 font-mono tabular-nums">Log #{{ $selectedActivity->id }}</h2>
                            <x-console.status-badge :tone="$selTone">{{ $selectedActivity->event ?? 'action' }}</x-console.status-badge>
                        </div>
                        <button type="button" wire:click="closeInspection"
                            class="p-1.5 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                            aria-label="Close inspector">
                            <i class="bi bi-x-lg text-xs"></i>
                        </button>
                    </div>

                    {{-- Drawer Body --}}
                    <div class="flex-1 overflow-y-auto p-4 space-y-5 custom-scrollbar">
                        <div class="grid grid-cols-2 gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200 text-xs">
                            <div>
                                <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Actor</div>
                                <div class="font-medium text-slate-900 mt-0.5">{{ $selectedActivity->causer->name ?? 'System' }}</div>
                                <div class="text-[11px] font-mono text-slate-500 truncate">{{ $selectedActivity->causer->email ?? 'Automated process' }}</div>
                            </div>
                            <div>
                                <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Subject</div>
                                <div class="font-medium text-slate-900 mt-0.5">{{ $selectedActivity->subject_type ? class_basename($selectedActivity->subject_type) : 'None' }}</div>
                                <div class="text-[11px] font-mono text-slate-500">#{{ $selectedActivity->subject_id ?? 'N/A' }}</div>
                            </div>
                            <div class="col-span-2 pt-2 border-t border-slate-200">
                                <div class="text-[11px] font-medium text-slate-500 uppercase tracking-wider">Timestamp</div>
                                <div class="font-mono text-xs text-slate-800 mt-0.5 tabular-nums">{{ $selectedActivity->created_at->format('Y-m-d H:i:s') }} ({{ $selectedActivity->created_at->diffForHumans() }})</div>
                            </div>
                        </div>

                        <div>
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Description</div>
                            <p class="text-xs text-slate-800 leading-relaxed">{{ $selectedActivity->description }}</p>
                        </div>

                        @if(!empty($parsedDiff))
                            <div>
                                <div class="flex items-center justify-between mb-1.5">
                                    <h3 class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Attribute Changes</h3>
                                    <span class="text-[11px] font-mono text-slate-400 tabular-nums">{{ count($parsedDiff) }} field(s)</span>
                                </div>
                                <div class="border border-slate-200 rounded-lg overflow-hidden">
                                    <table class="w-full text-xs text-left">
                                        <thead class="bg-slate-50 text-slate-500 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider">
                                            <tr>
                                                <th class="px-3 py-2">Field</th>
                                                <th class="px-3 py-2">Old</th>
                                                <th class="px-3 py-2">New</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 font-mono">
                                            @foreach($parsedDiff as $diff)
                                                <tr class="{{ $diff['changed'] ? 'bg-amber-50/40' : '' }}">
                                                    <td class="px-3 py-2 font-medium text-slate-800 align-top">{{ $diff['field'] }}</td>
                                                    <td class="px-3 py-2 align-top break-all text-rose-700">
                                                        {{ $diff['old'] !== '' ? $diff['old'] : '—' }}
                                                    </td>
                                                    <td class="px-3 py-2 align-top break-all text-emerald-700">
                                                        {{ $diff['new'] !== '' ? $diff['new'] : '—' }}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Properties (JSON)</span>
                                <button type="button"
                                    @click="navigator.clipboard.writeText(@js(json_encode($selectedActivity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES))); copied = true; setTimeout(() => copied = false, 1500)"
                                    class="inline-flex items-center gap-1 h-6 px-2 rounded border border-slate-200 bg-white text-[11px] font-medium text-slate-600 hover:bg-slate-50 transition-colors">
                                    <i class="bi" :class="copied ? 'bi-check text-emerald-600' : 'bi-copy'"></i>
                                    <span x-text="copied ? 'Copied' : 'Copy'"></span>
                                </button>
                            </div>
                            <pre class="bg-slate-900 text-slate-100 p-3 rounded-lg text-[11px] font-mono whitespace-pre-wrap break-all max-h-60 overflow-y-auto custom-scrollbar">{{ !empty($selectedActivity->properties) ? json_encode($selectedActivity->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : '{}' }}</pre>
                        </div>
                    </div>

                    {{-- Drawer Footer --}}
                    <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between shrink-0">
                        <span class="text-[11px] font-mono text-slate-400">Log ID #{{ $selectedActivity->id }}</span>
                        <button type="button" wire:click="closeInspection"
                            class="h-8 px-3 rounded-md border border-slate-200 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
