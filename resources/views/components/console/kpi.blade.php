@props([
    'label',
    'value',
    'meta' => null,
    'icon' => null,
    'href' => null,
    'tone' => 'neutral', // neutral | success | info | warning | danger
])

@php
    $valueClass = match ($tone) {
        'success' => 'text-emerald-700',
        'info' => 'text-blue-700',
        'warning' => 'text-amber-600',
        'danger' => 'text-rose-600',
        default => 'text-slate-900',
    };
    $metaClass = match ($tone) {
        'success' => 'text-emerald-600',
        'info' => 'text-blue-600',
        'warning' => 'text-amber-600',
        'danger' => 'text-rose-600',
        default => 'text-slate-500',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge([
        'class' => 'block bg-white border border-slate-200 rounded-lg p-3.5 transition-colors ' . ($href ? 'hover:border-slate-300' : '')
    ]) }}
>
    <div class="flex items-center justify-between text-xs font-medium text-slate-500">
        <span class="truncate">{{ $label }}</span>
        @if ($icon)
            <i class="bi {{ $icon }} text-slate-400 shrink-0 ml-2"></i>
        @endif
    </div>
    <div class="mt-1.5 text-2xl font-semibold tracking-tight tabular-nums {{ $valueClass }}">
        {{ $value }}
    </div>
    @if ($meta)
        <div class="mt-0.5 text-[11px] font-medium tabular-nums {{ $metaClass }}">
            {{ $meta }}
        </div>
    @endif
</{{ $tag }}>
