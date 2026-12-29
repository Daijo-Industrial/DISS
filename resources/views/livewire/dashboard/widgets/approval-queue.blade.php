<div class="h-full">
    <x-console.card class="h-full flex flex-col" title="Pending Approvals" subtitle="Items awaiting your decision" :padded="false">
        <x-slot:actions>
            <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 border border-slate-200 text-slate-600 text-[11px] font-medium tabular-nums">
                {{ $this->approvals->count() }}
            </span>
            <a href="{{ route('approvals') }}"
                class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors whitespace-nowrap">
                View all
                <i class="bi bi-arrow-right text-[11px]"></i>
            </a>
        </x-slot:actions>

        <div class="divide-y divide-slate-100">
            @forelse ($this->approvals as $step)
                @php
                    $request = $step->request;
                    $approvable = $request->approvable;
                    $type = $approvable ? $approvable->getMorphClass() : null;
                    $typeLabel = match ($type) {
                        'pr' => 'PR',
                        'overtime' => 'Overtime',
                        'po' => 'PO',
                        default => 'Approval',
                    };
                @endphp

                <div wire:key="approval-{{ $step->id }}"
                    class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50/70 transition-colors">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-semibold uppercase tracking-wider shrink-0">
                                {{ $typeLabel }}
                            </span>
                            @if ($approvable)
                                <span class="font-mono font-medium text-sm text-slate-900 truncate tabular-nums">
                                    {{ $approvable->doc_number ?? ($approvable->number ?? $approvable->id) }}
                                </span>
                            @else
                                <span class="text-sm text-slate-400 italic truncate">Deleted or invalid record</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-slate-500 mt-0.5 truncate tabular-nums">
                            Submitted {{ $request->submitted_at?->diffForHumans() ?? 'recently' }} · {{ $request->submittingUser?->name ?? 'User' }}
                        </p>
                    </div>

                    @if ($approvable)
                        <div class="flex items-center gap-1.5 shrink-0">
                            <a href="{{ $approvable->getApprovableShowUrl() }}"
                                class="inline-flex items-center justify-center h-7 w-7 rounded-md bg-white border border-slate-200 text-slate-500 hover:text-slate-900 hover:bg-slate-50 hover:border-slate-300 transition-colors"
                                title="Open Full Detail"
                                aria-label="Open full detail">
                                <i class="bi bi-box-arrow-up-right text-[11px]"></i>
                            </a>
                            <button type="button"
                                wire:click="openQuickView({{ $approvable->id }}, '{{ $type }}')"
                                class="inline-flex items-center justify-center h-7 px-3 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors">
                                Review
                            </button>
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-4 py-10 text-center">
                    <div class="mx-auto mb-2.5 h-9 w-9 rounded-md bg-slate-100 border border-slate-200 text-slate-400 flex items-center justify-center">
                        <i class="bi bi-check2 text-base"></i>
                    </div>
                    <p class="text-sm font-medium text-slate-700">All caught up</p>
                    <p class="text-[11px] text-slate-500 mt-0.5">No pending approvals require your action.</p>
                </div>
            @endforelse
        </div>
    </x-console.card>

    {{-- QUICK VIEW DRAWER --}}
    @teleport('body')
        <div x-data="{ open: false }"
            x-init="$watch('open', value => { if (!value && ($wire.selectedId !== null || $wire.selectedType !== null)) { $wire.closeQuickView(); } })"
            @open-quick-view-modal.window="open = true"
            @close-quick-view-modal.window="open = false">
            <x-console.drawer
                show="open"
                title="Quick Preview"
                :subtitle="$selectedId ? 'Ref #' . $selectedId : null"
                width="max-w-3xl">
                <div class="relative min-h-[320px]">
                    <div wire:loading wire:target="openQuickView"
                        class="absolute inset-0 z-10 bg-white/80 flex items-center justify-center">
                        <div class="h-7 w-7 rounded-full border-2 border-slate-300 border-t-slate-900 animate-spin"></div>
                    </div>

                    @if ($selectedId && $selectedType)
                        @if ($selectedType === 'pr')
                            @livewire('purchase-request.quick-view', ['prId' => $selectedId], key('pr-' . $selectedId))
                        @elseif ($selectedType === 'overtime')
                            <div class="bg-white rounded-lg border border-slate-200 overflow-hidden">
                                @livewire('overtime.detail', ['id' => $selectedId], key('ot-' . $selectedId))
                            </div>
                        @else
                            <div class="py-16 text-center">
                                <div class="mx-auto mb-3 h-10 w-10 rounded-md bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center">
                                    <i class="bi bi-exclamation-triangle text-base"></i>
                                </div>
                                <h4 class="text-sm font-semibold text-slate-900">No Preview Available</h4>
                                <p class="text-xs text-slate-500 max-w-xs mx-auto mt-1">
                                    Preview for this module is not available yet. Use the full detail page to review.
                                </p>
                            </div>
                        @endif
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
                    @if ($selectedUrl)
                        <a href="{{ $selectedUrl }}"
                            class="inline-flex items-center gap-1.5 h-8 px-3 rounded-md bg-slate-900 hover:bg-slate-800 text-white text-xs font-medium transition-colors">
                            Open Full Detail
                            <i class="bi bi-box-arrow-up-right text-[11px]"></i>
                        </a>
                    @endif
                </x-slot:footer>
            </x-console.drawer>
        </div>
    @endteleport
</div>
