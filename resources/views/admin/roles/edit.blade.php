@extends('new.layouts.admin-settings')

@section('title', 'Edit Role')

@section('settings-content')
    <livewire:admin.roles.role-edit :roleId="$id" />
@endsection
