<div class="h-full">
    <x-console.card class="h-full flex flex-col" title="My Recent Requests" subtitle="Live status of documents you filed" :padded="false">
        @if ($this->submissions->isNotEmpty())
            <x-slot:actions>
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-medium tabular-nums">
                    {{ $this->submissions->count() }}
                </span>
            </x-slot:actions>
        @endif

        <div class="divide-y divide-slate-100">
            @forelse ($this->submissions as $request)
                @php
                    $approvable = $request->approvable;
                    $type = $approvable ? $approvable->getMorphClass() : null;

                    $typeLabel = match ($type) {
                        'pr' => 'PR',
                        'overtime' => 'Overtime',
                        'po' => 'PO',
                        default => 'Request',
                    };

                    $status = strtoupper($request->status ?? 'DRAFT');
                    $statusTone = match ($status) {
                        'APPROVED' => 'success',
                        'IN_REVIEW' => 'info',
                        'REJECTED' => 'danger',
                        'CANCELLED' => 'neutral',
                        default => 'warning',
                    };
                    $statusText = match ($status) {
                        'APPROVED' => 'Approved',
                        'IN_REVIEW' => $request->current_step ? "In Review · Step {$request->current_step}" : 'In Review',
                        'REJECTED' => 'Rejected',
                        'CANCELLED' => 'Cancelled',
                        default => ucfirst(strtolower(str_replace('_', ' ', $status))),
                    };

                    $docTitle = $approvable
                        ? ($approvable->doc_number ?? ($approvable->number ?? ($approvable->title ?? "Request #{$approvable->id}")))
                        : "Request #{$request->id}";

                    $showUrl = ($approvable && method_exists($approvable, 'getApprovableShowUrl'))
                        ? $approvable->getApprovableShowUrl()
                        : '#';
                @endphp

                <div wire:key="sub-{{ $request->id }}"
                    class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50/70 transition-colors">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold uppercase tracking-wider shrink-0">
                                {{ $typeLabel }}
                            </span>
                            <span class="font-mono font-medium text-sm text-slate-900 truncate tabular-nums">
                                {{ $docTitle }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5 tabular-nums">
                            {{ $request->submitted_at?->diffForHumans() ?? 'Recently' }}
                        </p>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <x-console.status-badge :tone="$statusTone">
                            {{ $statusText }}
                        </x-console.status-badge>

                        @if ($showUrl !== '#')
                            <a href="{{ $showUrl }}"
                                class="inline-flex items-center justify-center h-7 w-7 rounded-md text-slate-400 hover:text-slate-900 hover:bg-slate-100 transition-colors"
                                title="View Details"
                                aria-label="View details">
                                <i class="bi bi-chevron-right text-xs"></i>
                            </a>
                        @endif
                    </div>
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    <div class="mx-auto mb-2.5 h-9 w-9 rounded-md bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center">
                        <i class="bi bi-file-earmark-text text-base"></i>
                    </div>
                    <p class="text-sm font-medium text-slate-700">No requests submitted yet</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">When you submit requests, their approval progress will appear here.</p>
                </div>
            @endforelse
        </div>
    </x-console.card>
</div>
