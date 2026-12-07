@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Notifikasi — SIGAP')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Pantau pembaruan status laporan dan pengajuan surat Anda')

@section('content')
    <x-notifikasi-feed
        :notifikasi="$notifikasi"
        :filter="$filter"
        :unread-count="$unreadCount"
        index-route="masyarakat.notifikasi.index"
        show-route="masyarakat.notifikasi.show"
        read-all-route="masyarakat.notifikasi.baca-semua"
        destroy-route="masyarakat.notifikasi.destroy"
        empty-description="Pemberitahuan perubahan status laporan, progres penanganan, dan penerbitan surat akan muncul di sini."
    />
@endsection
