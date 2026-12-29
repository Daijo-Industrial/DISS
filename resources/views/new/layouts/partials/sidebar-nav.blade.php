@php
    $isMobile = $isMobile ?? false;
@endphp

@php
    use App\Services\NavigationService;
    $nav = NavigationService::getPersonalizedMenu();
@endphp

<nav class="flex-1 overflow-y-auto overflow-x-hidden custom-scrollbar px-2.5 py-3 w-full" role="navigation"
    aria-label="Main system navigation">
    <div class="space-y-0.5" role="menubar">
        @foreach ($nav as $item)
            @if ($item['type'] === 'quick-access')
                {{-- Quick Access is now a reactive Livewire component --}}
                @livewire('navigation.quick-access', ['isMobile' => $isMobile])
            @elseif ($item['type'] === 'divider')
                {{-- Elegant Section Divider - Only show if there are visible items after it --}}
                @php
                    $currentIndex = $loop->index;
                    $hasItemsAfter = false;
                    // Check if there are any visible items after this divider (until next divider or end)
                    for ($i = $currentIndex + 1; $i < count($nav); $i++) {
                        $nextItem = $nav[$i];
                        // Stop at next divider
                        if ($nextItem['type'] === 'divider') {
                            break;
                        }
                        // If we find any non-divider item, there's content after this divider
    if ($nextItem['type'] !== 'divider') {
                            $hasItemsAfter = true;
                            break;
                        }
                    }
                @endphp
                @if ($hasItemsAfter)
                    <div class="px-2.5 pt-4 pb-1"
                        x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">
                        <span
                            class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider whitespace-nowrap">
                            {{ $item['label'] }}
                        </span>
                    </div>
                @endif
            @elseif ($item['type'] === 'single')
                @php
                    $label = $item['label'];
                    $isActive = $item['active'] ?? false;
                @endphp
                <div class="relative group/nav-item" x-data="navItem({{ $isMobile ? 'true' : 'false' }}, 'si-{{ $loop->index }}')"
                    @mouseenter="handleMouseEnter"
                    @mouseleave="handleMouseLeave"
                    @sbflyout.window="handleFlyoutWindow"
                    role="none">
                    <a href="{{ route($item['route'], $item['params'] ?? []) }}"
                        class="flex items-center gap-2.5 rounded-md px-2.5 py-1.5 text-[13px] font-medium transition-colors duration-100
                               focus:outline-none focus:ring-2 focus:ring-indigo-500/20
                               {{ $isActive
                                   ? 'bg-indigo-50 text-indigo-700'
                                   : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        :class="{
                            'justify-center px-0': sidebarCollapsed && !{{ $isMobile ? 'true' : 'false' }},
                            'justify-start': !sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }},
                        }"
                        role="menuitem" tabindex="0" aria-current="{{ $isActive ? 'page' : 'false' }}">

                        <span class="flex h-4 w-4 items-center justify-center shrink-0 {{ $isActive ? 'text-indigo-600' : 'text-slate-400 group-hover/nav-item:text-slate-600' }}">
                            @include('new.layouts.partials.nav-icon', ['name' => $item['icon']])
                        </span>

                        <span class="truncate flex-1"
                            x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">
                            {{ $item['label'] }}
                        </span>

                        @if (isset($item['badge']) && $item['badge'] > 0)
                            <span
                                class="ml-auto bg-slate-100 text-slate-700 text-[11px] font-mono font-medium px-1.5 py-0.5 rounded tabular-nums"
                                x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">
                                {{ $item['badge'] }}
                            </span>
                        @endif
                    </a>

                    {{-- Pin Button (visible on hover, expanded only) --}}
                    <button x-show="!sidebarCollapsed && !{{ $isMobile ? 'true' : 'false' }}"
                        :class="{ '!opacity-100': pinned }" :disabled="pinLoading"
                        @click.prevent="togglePin('{{ $item['route'] }}')"
                        @pin-state-changed.window="handlePinStateChangedWindow($event, '{{ $item['route'] }}')"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1 rounded
                                   transition-opacity duration-100 hover:bg-amber-50
                                   opacity-0 group-hover/nav-item:!opacity-60"
                        aria-label="Pin {{ $item['label'] }} to Quick Access"
                        title="Pin to Quick Access">
                        <svg class="h-3 w-3 transition-colors"
                            :class="pinned ? 'text-amber-500 fill-amber-400' : 'text-slate-400 hover:text-amber-500'"
                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                        </svg>
                    </button>

                    {{-- Collapsed Tooltip/Flyout --}}
                    @if (!$isMobile)
                        <template x-teleport="body">
                            <div x-show="sidebarCollapsed && hover"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100" x-cloak :id="'flyout-' + myIdx"
                                class="fixed z-[90] ml-2 rounded-md bg-white border border-slate-200 px-3 py-2 shadow-lg min-w-[160px]"
                                :style="{
                                    top: (flyoutTop) + 'px',
                                    left: '4.25rem',
                                }">
                                <div class="font-medium text-slate-900 text-xs">{{ $item['label'] }}</div>
                                @if (isset($item['description']))
                                    <p class="text-[11px] text-slate-500 mt-0.5 max-w-[180px]">
                                        {{ $item['description'] }}</p>
                                @endif
                            </div>
                        </template>
                    @endif
                </div>
            @elseif ($item['type'] === 'group')
                @php
                    $groupLabel = $item['label'];
                    $children = $item['children'] ?? [];
                    $anyActive = collect($children)->contains(fn($c) => $c['active'] ?? false);
                    $defaultOpen = $item['defaultOpen'] ?? $anyActive;
                @endphp
                <div class="relative overflow-hidden" x-data="navGroup({{ $isMobile ? 'true' : 'false' }}, 'gr-{{ $loop->index }}', {{ $defaultOpen ? 'true' : 'false' }})"
                    :class="sidebarCollapsed && !{{ $isMobile ? 'true' : 'false' }} ? 'flex flex-col items-center' : ''"
                    @mouseenter="handleMouseEnter"
                    @mouseleave="handleMouseLeave"
                    @sbflyout.window="handleFlyoutWindow"
                    @mobile-group-open.window="handleMobileGroupOpen"
                    role="none">
                    {{-- Group Header --}}
                    <button type="button" @click="if (sidebarCollapsed && !{{ $isMobile ? 'true' : 'false' }}) { sidebarCollapsed = false; open = true; } else { toggle(); }"
                        class="group flex w-full items-center rounded-md px-2.5 py-1.5 text-[13px] font-medium
                                transition-colors duration-100
                                focus:outline-none focus:ring-2 focus:ring-indigo-500/20
                                {{ $anyActive ? 'text-slate-900 bg-slate-100/80' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        :class="{
                            'justify-between': !sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }},
                            'justify-center px-0': sidebarCollapsed && !{{ $isMobile ? 'true' : 'false' }},
                        }"
                        role="menuitem" :aria-expanded="open">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span
                                class="flex h-4 w-4 items-center justify-center shrink-0
                                     {{ $anyActive ? 'text-indigo-600' : 'text-slate-400 group-hover:text-slate-600' }}">
                                @include('new.layouts.partials.nav-icon', ['name' => $item['icon']])
                            </span>
                            <span x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}"
                                class="truncate flex-1 text-left">{{ $groupLabel }}</span>
                        </div>
                        <svg xmlns="http://www.w3.org/2000/svg"
                            :class="open ? 'rotate-90 text-slate-500' : 'text-slate-400'"
                            class="h-3.5 w-3.5 transition-transform duration-150 shrink-0" viewBox="0 0 20 20" fill="currentColor"
                            x-show="!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }}">
                            <path fill-rule="evenodd"
                                d="M7.21 14.77a.75.75 0 01.02-1.06L11 10 7.23 6.29a.75.75 0 111.06-1.06l4.25 4.25a.75.75 0 010 1.06l-4.25 4.25a.75.75 0 01-1.08-.02z"
                                clip-rule="evenodd" />
                        </svg>
                    </button>

                    {{-- Submenu --}}
                    <div x-show="(!sidebarCollapsed || {{ $isMobile ? 'true' : 'false' }})"
                        class="grid transition-[grid-template-rows,opacity] duration-150 ease-out"
                        :class="open ? 'grid-rows-[1fr] opacity-100 mt-0.5' : 'grid-rows-[0fr] opacity-0 mt-0'">
                        <div class="overflow-hidden relative">
                            {{-- Subtle vertical rail --}}
                            <div class="absolute left-[17px] top-0 bottom-1 w-px bg-slate-200 z-0">
                            </div>

                            <div class="space-y-0.5 relative z-10" role="menu">
                                @foreach ($children as $child)
                                    @php
                                        $childLabel = $child['label'];
                                        $childActive = $child['active'] ?? false;
                                        $isSubGroup = ($child['type'] ?? null) === 'group' && !empty($child['children']);
                                    @endphp
                                    @if ($isSubGroup)
                                        @php
                                            $subChildren = $child['children'];
                                            $subAnyActive = collect($subChildren)->contains(fn($s) => $s['active'] ?? false);
                                            $subDefaultOpen = $child['defaultOpen'] ?? $subAnyActive;
                                        @endphp
                                        <div role="none" x-data="{ subOpen: {{ $subDefaultOpen ? 'true' : 'false' }} }" class="pt-0.5">
                                            <button type="button"
                                                @click="subOpen = !subOpen"
                                                class="flex items-center justify-between w-full rounded-md py-1.5 pl-8 pr-2 text-[13px] transition-colors duration-100
                                                    {{ $subAnyActive ? 'text-slate-900 font-medium' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                                                :aria-expanded="subOpen">
                                                <span class="truncate">{{ $childLabel }}</span>
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    :class="subOpen ? 'rotate-90 text-slate-500' : 'text-slate-400'"
                                                    class="h-3 w-3 transition-transform duration-150 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M7.21 14.77a.75.75 0 01.02-1.06L11 10 7.23 6.29a.75.75 0 111.06-1.06l4.25 4.25a.75.75 0 010 1.06l-4.25 4.25a.75.75 0 01-1.08-.02z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                            <div class="grid transition-[grid-template-rows,opacity] duration-150 ease-out"
                                                :class="subOpen ? 'grid-rows-[1fr] opacity-100 mt-0.5' : 'grid-rows-[0fr] opacity-0 mt-0'">
                                                <div class="overflow-hidden relative">
                                                    <div class="absolute left-[38px] top-0 bottom-1 w-px bg-slate-200 z-0"></div>
                                                    <div class="space-y-0.5 relative z-10" role="menu">
                                                        @foreach ($subChildren as $sub)
                                                            @php $subActive = $sub['active'] ?? false; @endphp
                                                            <div role="none" class="relative group/child" x-data="navChild('{{ $sub['route'] }}')">
                                                                <a href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                                                                    class="flex items-center w-full rounded-md py-1.5 pl-12 pr-7 text-[12px] transition-colors duration-100
                                                                        {{ $subActive ? 'text-indigo-700 font-medium bg-indigo-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                                                                    role="menuitem">
                                                                    <span class="truncate flex-1">{{ $sub['label'] }}</span>
                                                                </a>
                                                                <button :class="{ '!opacity-100': pinned }" :disabled="pinLoading"
                                                                    @click.prevent="togglePin"
                                                                    @pin-state-changed.window="handlePinStateChangedWindow"
                                                                    aria-label="Pin {{ $sub['label'] }} to Quick Access"
                                                                    class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1 rounded transition-opacity duration-100 hover:bg-amber-50 opacity-0 group-hover/child:!opacity-60">
                                                                    <svg class="h-3 w-3 transition-colors"
                                                                        :class="pinned ? 'text-amber-500 fill-amber-400' : 'text-slate-400 hover:text-amber-400'"
                                                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                                            d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @else
                                        <div role="none" class="relative group/child" x-data="navChild('{{ $child['route'] }}')">
                                            <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                                class="flex items-center w-full rounded-md py-1.5 pl-8 pr-7 text-[13px] transition-colors duration-100 relative
                                                      {{ $childActive ? 'text-indigo-700 font-medium bg-indigo-50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}"
                                                role="menuitem">
                                                <span class="truncate flex-1">{{ $child['label'] }}</span>
                                            </a>
                                            {{-- Pin Button --}}
                                            <button :class="{ '!opacity-100': pinned }" :disabled="pinLoading"
                                                @click.prevent="togglePin"
                                                @pin-state-changed.window="handlePinStateChangedWindow"
                                                aria-label="Pin {{ $child['label'] }} to Quick Access"
                                                class="absolute right-1.5 top-1/2 -translate-y-1/2 p-1 rounded
                                                           transition-opacity duration-100 hover:bg-amber-50
                                                           opacity-0 group-hover/child:!opacity-60">
                                                <svg class="h-3 w-3 transition-colors"
                                                    :class="pinned ? 'text-amber-500 fill-amber-400' :
                                                        'text-slate-400 hover:text-amber-400'"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" />
                                                </svg>
                                            </button>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Collapsed Group Flyout --}}
                    @if (!$isMobile)
                        <template x-teleport="body">
                            <div x-show="sidebarCollapsed && flyoutOpen"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="opacity-0"
                                x-transition:enter-end="opacity-100" x-cloak
                                :id="'flyout-' + myIdx"
                                class="fixed z-[90] w-56 max-h-[85vh] flex flex-col rounded-lg bg-white border border-slate-200 p-1.5 shadow-lg"
                                :style="{
                                    top: (flyoutTop) + 'px',
                                    left: '4.5rem',
                                }"
                                @mouseenter="clearTimeout(flyoutTimer); flyoutOpen = true"
                                @mouseleave="flyoutTimer = setTimeout(() => { flyoutOpen = false }, 150)">

                                <div class="px-2.5 py-1.5 border-b border-slate-100 mb-1">
                                    <div class="font-semibold text-slate-500 uppercase tracking-wider text-[10px]">
                                        {{ $groupLabel }}
                                    </div>
                                </div>

                                <ul class="space-y-0.5 overflow-y-auto custom-scrollbar flex-1">
                                    @foreach ($children as $child)
                                        @php
                                            $childActive = $child['active'] ?? false;
                                            $isSubGroup = ($child['type'] ?? null) === 'group' && !empty($child['children']);
                                        @endphp
                                        @if ($isSubGroup)
                                            <li class="pt-1.5 mt-1 border-t border-slate-100 first:border-t-0 first:mt-0 first:pt-0">
                                                <div class="px-2.5 pb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">
                                                    {{ $child['label'] }}
                                                </div>
                                                <ul class="space-y-0.5">
                                                    @foreach ($child['children'] as $sub)
                                                        @php $subActive = $sub['active'] ?? false; @endphp
                                                        <li>
                                                            <a href="{{ route($sub['route'], $sub['params'] ?? []) }}"
                                                                class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors
                                                                   {{ $subActive
                                                                       ? 'bg-indigo-50 text-indigo-700'
                                                                       : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                                                <span class="w-4 h-4 flex items-center justify-center shrink-0 {{ $subActive ? 'text-indigo-600' : 'text-slate-400' }}">
                                                                    @include('new.layouts.partials.nav-icon', [
                                                                        'name' => $sub['icon'],
                                                                    ])
                                                                </span>
                                                                <span class="truncate">{{ $sub['label'] }}</span>
                                                            </a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </li>
                                        @else
                                            <li>
                                                <a href="{{ route($child['route'], $child['params'] ?? []) }}"
                                                    class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-medium transition-colors
                                                       {{ $childActive
                                                           ? 'bg-indigo-50 text-indigo-700'
                                                           : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                                    <span class="w-4 h-4 flex items-center justify-center shrink-0 {{ $childActive ? 'text-indigo-600' : 'text-slate-400' }}">
                                                        @include('new.layouts.partials.nav-icon', [
                                                            'name' => $child['icon'],
                                                        ])
                                                    </span>
                                                    <span class="truncate">{{ $child['label'] }}</span>
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </div>
                        </template>
                    @endif
                </div>
            @endif
        @endforeach
    </div>
</nav>
