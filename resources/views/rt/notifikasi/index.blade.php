@extends('layouts.dashboard-rt')

@section('title', 'Notifikasi Ketua RT — SIGAP')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Pemberitahuan laporan masuk, pengantar surat, dan pembaruan status wilayah')

@section('content')
    <x-notifikasi-feed
        :notifikasi="$notifikasi"
        :filter="$filter"
        :unread-count="$unreadCount"
        index-route="rt.notifikasi.index"
        show-route="rt.notifikasi.show"
        read-all-route="rt.notifikasi.read-all"
        destroy-route="rt.notifikasi.destroy"
        empty-description="Pemberitahuan laporan wilayah, pengantar surat warga, dan instruksi desa akan muncul di sini."
    />
@endsection
