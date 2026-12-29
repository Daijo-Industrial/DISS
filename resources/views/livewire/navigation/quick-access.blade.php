<div x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}" class="pt-1 pb-2">
    {{-- Header --}}
    <div class="px-2.5 pb-1 flex items-center justify-between">
        <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider">
            Quick Access
        </span>
    </div>

    {{-- Items --}}
    <div class="space-y-0.5">
        @forelse ($items as $quickItem)
            <div class="group/qi relative" wire:key="qa-{{ $quickItem['route'] }}" x-data="{ loading: false }">
                <a href="{{ route($quickItem['route']) }}"
                    class="flex items-center gap-2.5 rounded-md px-2.5 py-1.5 pr-7 text-[13px] font-medium transition-colors duration-100
                        {{ $quickItem['active']
                            ? 'bg-indigo-50 text-indigo-700'
                            : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                    <span class="flex h-4 w-4 shrink-0 items-center justify-center {{ $quickItem['active'] ? 'text-indigo-600' : 'text-slate-400 group-hover/qi:text-slate-600' }}">
                        @include('new.layouts.partials.nav-icon', ['name' => $quickItem['icon']])
                    </span>
                    <span class="truncate flex-1">{{ $quickItem['label'] }}</span>

                    @if ($quickItem['pinned'])
                        <i class="bi bi-pin-angle-fill text-[10px] text-amber-500 shrink-0 group-hover/qi:opacity-0 transition-opacity duration-100"
                            title="Pinned"></i>
                    @endif
                </a>

                {{-- Remove / unpin button --}}
                <button
                    type="button"
                    :disabled="loading"
                    @click.prevent="
                        loading = true;
                        @if ($quickItem['pinned']) $dispatch('nav-unpin', { routeName: '{{ $quickItem['route'] }}' });
                        @else
                            $dispatch('nav-remove-visit', { routeName: '{{ $quickItem['route'] }}' }); @endif
                        setTimeout(() => loading = false, 500);
                    "
                    class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1 rounded
                        {{ $isMobile ? 'opacity-50 hover:opacity-100' : 'opacity-0 group-hover/qi:opacity-100' }}
                        transition-opacity duration-100 hover:bg-rose-50 text-slate-400 hover:text-rose-600"
                    title="{{ $quickItem['pinned'] ? 'Unpin from Quick Access' : 'Remove from Quick Access' }}">
                    <i class="bi bi-x text-xs leading-none"></i>
                </button>
            </div>
        @empty
            <p class="text-[11px] text-slate-400 px-2.5 py-1">No shortcuts yet.</p>
        @endforelse
    </div>
</div>
