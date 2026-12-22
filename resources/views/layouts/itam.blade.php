<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'IT Asset Console') — {{ config('app.name') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @stack('head')

    <style>
        body { font-family: 'Inter', ui-sans-serif, system-ui, -apple-system, sans-serif; }
        .font-mono { font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, monospace; }
        [x-cloak] { display: none !important; }
    </style>
</head>
@php
    $user = auth()->user();
    $initials = $user
        ? collect(explode(' ', $user->name))->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('')
        : 'IT';
@endphp
<body class="bg-slate-50 text-slate-900 antialiased" x-data="{ sidebarOpen: false }">
    <div class="h-screen flex overflow-hidden">
        <!-- Mobile backdrop -->
        <div
            x-show="sidebarOpen"
            x-cloak
            x-transition.opacity
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[1px] lg:hidden"
        ></div>

        <!-- Dedicated ITAM Sidebar -->
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-50 w-60 bg-white border-r border-slate-200 flex flex-col transition-transform duration-200 ease-out lg:translate-x-0 lg:static lg:inset-auto lg:h-screen lg:shrink-0"
        >
            <!-- Brand Header -->
            <div class="h-14 px-4 flex items-center justify-between border-b border-slate-200 shrink-0">
                <a href="{{ route('assets.dashboard') }}" class="flex items-center gap-2.5 group">
                    <span class="w-7 h-7 rounded-md bg-slate-900 text-white flex items-center justify-center shrink-0">
                        <i class="bi bi-hdd-rack text-sm"></i>
                    </span>
                    <div class="leading-tight">
                        <div class="text-sm font-semibold text-slate-900 tracking-tight">IT Asset Console</div>
                        <div class="text-[10px] font-medium uppercase tracking-wider text-slate-400">ITAM Workspace</div>
                    </div>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden p-1 text-slate-400 hover:text-slate-700 rounded"
                    aria-label="Close sidebar"
                >
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            <!-- Primary Nav -->
            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6">
                <div>
                    <div class="px-2.5 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Workspace</div>
                    <div class="space-y-0.5">
                        @php
                            $primaryLinks = [
                                [
                                    'label' => 'Dashboard',
                                    'route' => 'assets.dashboard',
                                    'icon' => 'bi-grid-1x2',
                                    'active' => request()->routeIs('assets.dashboard'),
                                ],
                                [
                                    'label' => 'Assets',
                                    'route' => 'assets.manage',
                                    'icon' => 'bi-laptop',
                                    'active' => request()->routeIs('assets.manage') || request()->routeIs('assets.show'),
                                ],
                                [
                                    'label' => 'Maintenance',
                                    'route' => 'assets.maintenance-reports',
                                    'icon' => 'bi-clipboard2-check',
                                    'active' => request()->routeIs('assets.maintenance-reports'),
                                ],
                                [
                                    'label' => 'Consumables',
                                    'route' => 'consumables.manage',
                                    'icon' => 'bi-box-seam',
                                    'active' => request()->routeIs('consumables.manage'),
                                ],
                            ];
                        @endphp

                        @foreach($primaryLinks as $item)
                            <a
                                href="{{ route($item['route']) }}"
                                class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium transition-colors {{ $item['active'] ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                            >
                                <i class="bi {{ $item['icon'] }} text-base {{ $item['active'] ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                                <span>{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div class="px-2.5 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Configuration</div>
                    <div class="space-y-0.5">
                        @php
                            $settingsActive = request()->routeIs('assets.settings')
                                || request()->routeIs('assets.categories')
                                || request()->routeIs('assets.component-types')
                                || request()->routeIs('locations.manage')
                                || request()->routeIs('consumables.categories');
                        @endphp
                        <a
                            href="{{ route('assets.settings') }}"
                            class="flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium transition-colors {{ $settingsActive ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                        >
                            <i class="bi bi-sliders text-base {{ $settingsActive ? 'text-indigo-600' : 'text-slate-400' }}"></i>
                            <span>Settings</span>
                        </a>
                        <button
                            type="button"
                            onclick="window.openItamQrScanner && window.openItamQrScanner()"
                            class="w-full flex items-center gap-2.5 px-2.5 py-2 rounded-md text-sm font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition-colors cursor-pointer"
                        >
                            <i class="bi bi-qr-code-scan text-base text-slate-400"></i>
                            <span>Scan QR Sticker</span>
                        </button>
                    </div>
                </div>
            </nav>

            <!-- Sidebar Footer -->
            <div class="border-t border-slate-200 p-3 space-y-2 shrink-0">
                <a
                    href="{{ url('/') }}"
                    class="flex items-center gap-2 px-2.5 py-1.5 rounded-md text-xs font-medium text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors"
                >
                    <i class="bi bi-arrow-left text-xs"></i>
                    <span>Back to DISS</span>
                </a>
                @if($user)
                    <div class="flex items-center gap-2.5 px-2.5 py-1.5">
                        <span class="w-7 h-7 rounded-full bg-slate-200 text-slate-700 text-xs font-semibold flex items-center justify-center shrink-0">
                            {{ $initials }}
                        </span>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-slate-900 truncate">{{ $user->name }}</div>
                            <div class="text-[11px] text-slate-400 truncate">{{ $user->email }}</div>
                        </div>
                    </div>
                @endif
            </div>
        </aside>

        <!-- Main Column -->
        <div class="flex-1 flex flex-col min-w-0 min-h-0">
            <!-- Slim Topbar (pinned above scroll area) -->
            <header class="shrink-0 h-14 bg-white border-b border-slate-200 px-4 lg:px-6 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="lg:hidden p-1.5 -ml-1.5 text-slate-500 hover:text-slate-900 rounded-md hover:bg-slate-100"
                        aria-label="Open sidebar"
                    >
                        <i class="bi bi-list text-lg"></i>
                    </button>
                    <form action="{{ route('assets.manage') }}" method="GET" class="hidden sm:flex items-center relative">
                        <i class="bi bi-search text-xs text-slate-400 absolute left-3 pointer-events-none"></i>
                        <input
                            type="text"
                            name="search"
                            placeholder="Jump to asset tag, name, IP..."
                            class="w-64 md:w-80 pl-8 pr-3 py-1.5 text-sm bg-slate-50 border border-slate-200 rounded-md text-slate-800 placeholder:text-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition"
                        >
                    </form>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="button"
                        onclick="window.openItamQrScanner && window.openItamQrScanner()"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-md hover:bg-slate-50 hover:border-slate-300 transition cursor-pointer"
                    >
                        <i class="bi bi-qr-code-scan text-sm"></i>
                        <span>Scan QR</span>
                    </button>
                    <a
                        href="{{ route('assets.manage') }}"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-semibold text-white bg-indigo-600 rounded-md hover:bg-indigo-700 transition"
                    >
                        <i class="bi bi-plus-lg text-xs"></i>
                        <span>Assets</span>
                    </a>
                </div>
            </header>

            <!-- Scrollable Content Area -->
            <div class="flex-1 overflow-y-auto">
                <!-- Flash Error Banner (e.g. QR scan not found) -->
                @if(session()->has('itam_error'))
                    <div class="mx-4 lg:mx-6 mt-4 px-4 py-2.5 rounded-md bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-center gap-2">
                        <i class="bi bi-exclamation-circle"></i>
                        <span>{{ session('itam_error') }}</span>
                    </div>
                @endif

                <!-- Page Content -->
                <main class="p-4 lg:p-6 max-w-[1600px] w-full mx-auto">
                    {{ $slot }}
                </main>
            </div>
        </div>
    </div>

    @include('livewire.assets.partials.qr-scanner-modal')

    @livewireScripts
    @stack('scripts')
</body>
</html>
