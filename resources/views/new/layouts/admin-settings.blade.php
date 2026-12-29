@extends('new.layouts.app')

@section('title', $title ?? 'System Settings')
@section('page-title', $pageTitle ?? 'System Settings')
@section('page-subtitle', $pageSubtitle ?? 'Manage your system configurations.')

@section('content')
<div class="min-w-0">
    {{ $slot ?? '' }}
    @yield('settings-content')
</div>
@endsection
