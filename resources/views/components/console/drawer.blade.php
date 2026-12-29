@props([
    'show' => 'open',
    'title' => 'Details',
    'subtitle' => null,
    'width' => 'max-w-lg',
])

<div
    x-show="{{ $show }}"
    x-cloak
    class="fixed inset-0 z-[120] overflow-hidden"
    role="dialog"
    aria-modal="true"
    @keydown.escape.window="{{ $show }} = false"
>
    {{-- Backdrop --}}
    <div
        x-show="{{ $show }}"
        x-transition:enter="transition-opacity ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="{{ $show }} = false"
        class="fixed inset-0 bg-slate-900/30"
    ></div>

    {{-- Panel --}}
    <div class="fixed inset-y-0 right-0 flex max-w-full pl-8">
        <div
            x-show="{{ $show }}"
            x-transition:enter="transform transition ease-out duration-150"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in duration-100"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            class="w-screen {{ $width }} bg-white border-l border-slate-200 shadow-lg flex flex-col"
        >
            <div class="h-14 px-4 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-slate-900 truncate">{{ $title }}</h2>
                    @if ($subtitle)
                        <p class="text-[11px] text-slate-500 font-mono truncate">{{ $subtitle }}</p>
                    @endif
                </div>
                <button
                    type="button"
                    @click="{{ $show }} = false"
                    class="p-1.5 rounded-md text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition-colors"
                    aria-label="Close panel"
                >
                    <i class="bi bi-x-lg text-xs"></i>
                </button>
            </div>

            <div class="flex-1 overflow-y-auto p-4 custom-scrollbar">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="px-4 py-3 border-t border-slate-200 bg-slate-50 flex items-center justify-end gap-2 shrink-0">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
