<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @hasSection('title')
            @yield('title') — {{ config('app.name') }}
        @else
            {{ config('app.name') }}
        @endif
    </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap"
        rel="stylesheet">

    {{-- Compiled Assets (CSS only on guest pages; no heavy app bundle / WebSockets) --}}
    @vite(['resources/css/app.css'])

    @stack('head')
</head>

<body class="min-h-screen flex items-center justify-center bg-slate-50 text-slate-900 px-4 py-10 font-sans antialiased selection:bg-indigo-100 selection:text-indigo-900 relative">
    {{-- Subtle dot-grid backdrop --}}
    <div aria-hidden="true"
        class="guest-dot-grid pointer-events-none fixed inset-0 z-0 opacity-[0.35]"></div>

    <div class="w-full max-w-[420px] relative z-10">
        {{-- Brand Header --}}
        <div class="text-center mb-7">
            <div class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-slate-900 text-white shadow-sm mb-3.5">
                <img class="h-7 w-7 brightness-0 invert" src="{{ asset('image/Asset 1.svg') }}" alt="logo">
            </div>
            <h1 class="text-xl font-bold tracking-tight text-slate-900">
                {{ config('app.name') }}
            </h1>
            <p class="mt-1 text-[11px] font-semibold text-slate-500 uppercase tracking-[0.2em]">
                {{ __('auth.portal_subtitle') }}
            </p>
        </div>

        {{-- Main Content Card --}}
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
            @yield('content')
        </div>

        {{-- Footer --}}
        <p class="mt-6 text-center text-[11px] font-medium text-slate-400">
            &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
        </p>
    </div>

    @stack('modals')
    @stack('scripts')
</body>

</html>
