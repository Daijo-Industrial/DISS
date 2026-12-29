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

    {{-- Compiled Assets --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('head')
</head>

<body class="min-h-screen flex items-center justify-center bg-slate-50 text-slate-900 px-4 py-10 font-sans antialiased selection:bg-indigo-100 selection:text-indigo-900 relative">
    {{-- Subtle dot-grid backdrop --}}
    <div aria-hidden="true"
        class="pointer-events-none fixed inset-0 z-0 opacity-[0.35]"
        style="background-image: radial-gradient(#cbd5e1 1px, transparent 1px); background-size: 24px 24px;"></div>

    {{-- Top-right Language Switcher --}}
    <div class="absolute top-5 right-5 z-30">
        <div class="inline-flex items-center rounded-lg border border-slate-200 bg-white p-0.5 shadow-sm">
            <a href="{{ route('locale.switch', 'id') }}"
               class="px-2.5 py-1 rounded-md text-xs font-semibold transition-colors {{ app()->getLocale() === 'id' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                🇮🇩 ID
            </a>
            <a href="{{ route('locale.switch', 'en') }}"
               class="px-2.5 py-1 rounded-md text-xs font-semibold transition-colors {{ app()->getLocale() === 'en' ? 'bg-slate-900 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100' }}">
                🇬🇧 EN
            </a>
        </div>
    </div>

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
