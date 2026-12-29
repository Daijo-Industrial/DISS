@props([
    'tone' => 'neutral', // neutral | success | info | warning | danger
    'dot' => true,
])

@php
    $classes = match ($tone) {
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'info' => 'bg-blue-50 text-blue-700 border-blue-200',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
        'danger' => 'bg-rose-50 text-rose-700 border-rose-200',
        default => 'bg-slate-100 text-slate-600 border-slate-200',
    };
    $dotColor = match ($tone) {
        'success' => 'bg-emerald-500',
        'info' => 'bg-blue-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        default => 'bg-slate-400',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md border text-[11px] font-medium whitespace-nowrap $classes"]) }}>
    @if ($dot)
        <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotColor }}"></span>
    @endif
    {{ $slot }}
</span>
