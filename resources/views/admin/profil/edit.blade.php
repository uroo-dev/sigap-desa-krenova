@extends('layouts.dashboard')

@section('title', 'Profil Admin — SIGAP')
@section('page-title', 'Profil Admin')
@section('page-subtitle', 'Kelola informasi akun administrator, kata sandi, dan aktivitas Anda')

@section('content')
    <x-profil-role-page
        :user="$user"
        role-label="Administrator"
        :wilayah-label="pengaturan('nama_desa', 'Sistem Desa')"
        dashboard-route="admin.dashboard"
        update-route="admin.profil.update"
        avatar-route="admin.profil.avatar"
        password-route="admin.profil.password"
        destroy-session-route="admin.profil.sessions.destroy"
        :sessions="$sessions"
        :activities="$activities"
        :show-ttd="false"
        :require-current-password="true"
        id-prefix="admin-profil"
    />
@endsection
