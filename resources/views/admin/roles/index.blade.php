@extends('layouts.admin')

@section('title', 'Role & Permission Matrix — Admin SIGAP')
@section('page-title', 'Role & Permission Matrix')
@section('page-subtitle', 'Kelola peran sistem & kustom serta hak akses CRUD granular per modul dengan audit trail otomatis')

@section('content')
    <div data-gsap="fade-up">
        <livewire:admin.role-permission-matrix />
    </div>
@endsection
