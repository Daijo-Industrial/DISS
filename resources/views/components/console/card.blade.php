@props([
    'title' => null,
    'subtitle' => null,
    'padded' => true,
])

<section {{ $attributes->merge(['class' => 'bg-white border border-slate-200 rounded-lg overflow-hidden']) }}>
    @if ($title || isset($actions))
        <div class="px-4 py-2.5 border-b border-slate-200 flex items-center justify-between gap-3">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="text-sm font-semibold text-slate-900 truncate">{{ $title }}</h2>
                @endif
                @if ($subtitle)
                    <p class="text-[11px] text-slate-500 truncate">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </div>
    @endif

    <div class="{{ $padded ? 'p-4' : '' }}">
        {{ $slot }}
    </div>
</section>
