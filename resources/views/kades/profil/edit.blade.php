@extends('layouts.kades')

@section('title', 'Profil Kepala Desa — SIGAP')
@section('page-title', 'Profil Kepala Desa')
@section('page-subtitle', 'Kelola data akun, spesimen tanda tangan resmi PDF, dan keamanan akun')

@section('content')
    <x-profil-role-page
        :user="$user"
        role-label="Kepala Desa"
        :wilayah-label="pengaturan('nama_desa', 'Pemerintah Desa')"
        dashboard-route="kades.dashboard"
        update-route="kades.profil.update"
        avatar-route="kades.profil.avatar"
        password-route="kades.profil.password"
        destroy-session-route="kades.profil.sessions.destroy"
        :sessions="$sessions"
        :activities="$activities"
        :show-ttd="true"
        ttd-description="Goreskan tanda tangan resmi Kepala Desa pada kanvas di bawah menggunakan mouse, stylus, atau layar sentuh untuk penerbitan surat PDF resmi beserta QR Verifikasi."
        ttd-subtitle="Digunakan untuk pengesahan dokumen surat resmi desa"
        :require-current-password="false"
        id-prefix="kades-profil"
    />
@endsection
