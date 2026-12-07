@extends('layouts.kades')

@section('title', 'Notifikasi — Kepala Desa')
@section('page-title', 'Notifikasi')
@section('page-subtitle', 'Pantau pengajuan laporan, surat, serta pemberitahuan terbaru')

@section('content')
    <x-notifikasi-feed
        :notifikasi="$notifikasi"
        :filter="$filter"
        :unread-count="$unreadCount"
        index-route="kades.notifikasi.index"
        show-route="kades.notifikasi.show"
        read-all-route="kades.notifikasi.read-all"
        destroy-route="kades.notifikasi.destroy"
        empty-description="Semua pemberitahuan Kepala Desa akan muncul di halaman ini."
    />
@endsection
