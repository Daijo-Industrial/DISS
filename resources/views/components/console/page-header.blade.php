@props([
    'title',
    'subtitle' => null,
])

<div {{ $attributes->merge(['class' => 'flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3']) }}>
    <div class="min-w-0">
        <h1 class="text-xl font-semibold tracking-tight text-slate-900 truncate">{{ $title }}</h1>
        @if ($subtitle)
            <p class="text-xs text-slate-500 mt-0.5 tabular-nums">{{ $subtitle }}</p>
        @endif
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            {{ $actions }}
        </div>
    @endisset
</div>
