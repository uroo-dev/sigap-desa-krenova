@extends('layouts.dashboard-rt')

@section('title', 'Profil Ketua RT — SIGAP')
@section('page-title', 'Profil Ketua RT')
@section('page-subtitle', 'Kelola data akun, tanda tangan pengantar digital, dan keamanan akun')

@section('content')
    <x-profil-role-page
        :user="$user"
        role-label="Ketua RT"
        :wilayah-label="$user->wilayah?->nama ?? 'Belum diatur'"
        dashboard-route="rt.dashboard"
        update-route="rt.profil.update"
        avatar-route="rt.profil.avatar"
        password-route="rt.profil.password"
        destroy-session-route="rt.profil.sessions.destroy"
        :sessions="$sessions"
        :activities="$activities"
        :show-ttd="true"
        ttd-description="Gambar tanda tangan Ketua RT langsung pada kanvas di bawah menggunakan mouse, stylus, atau layar sentuh untuk dokumen pengantar surat."
        ttd-subtitle="Digunakan pada surat pengantar wilayah RT"
        :require-current-password="false"
        id-prefix="rt-profil"
    />
@endsection
