@if ($embedded)
    <div>
        @include('livewire.purchase-request.partials.quick-view-body')
    </div>
@else
    <div x-data="{ open: false }" @open-quick-view-drawer.window="open = true" @close-quick-view-modal.window="open = false"
        x-show="open" class="fixed inset-0 z-[1100]" x-cloak>

        {{-- BACKDROP --}}
        <div x-show="open" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-150"
            x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" @click="open = false"
            class="fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] transition-opacity"></div>

        {{-- SIDE DRAWER --}}
        <div class="fixed inset-y-0 right-0 flex max-w-full">
            <div x-show="open" x-transition:enter="transform transition ease-out duration-200"
                x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-200" x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full" class="relative w-screen max-w-2xl" @click.away="open = false">

                <div class="flex h-full flex-col overflow-y-auto bg-white shadow-2xl border-l border-slate-200">
                    <div
                        class="sticky top-0 z-20 bg-white/90 backdrop-blur-md px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center">
                                <x-bx-show-alt class="w-5 h-5" />
                            </div>
                            <div>
                                <h2 class="text-sm font-black text-slate-800 uppercase tracking-tight">Quick Requisition
                                    Review</h2>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Live Preview
                                    Engine</p>
                            </div>
                        </div>
                        <button @click="open = false"
                            class="h-9 w-9 rounded-xl hover:bg-slate-50 text-slate-400 transition-colors flex items-center justify-center">
                            <x-bx-x class="w-6 h-6" />
                        </button>
                    </div>

                    <div class="relative flex-1 p-6 custom-scrollbar">
                        @include('livewire.purchase-request.partials.quick-view-body')
                    </div>

                    <div class="p-6 bg-slate-50/50 border-t border-slate-100 flex items-center justify-between">
                        <p class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter">Press ESC to dismiss
                            preview</p>
                        <a href="{{ $prId ? route('purchase-requests.show', $prId) : '#' }}"
                            class="text-[10px] font-black text-indigo-600 uppercase tracking-widest flex items-center gap-1 group">
                            Full Detail <x-bx-right-arrow-alt class="transition-transform group-hover:translate-x-1" />
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endif
