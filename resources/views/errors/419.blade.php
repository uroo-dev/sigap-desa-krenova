@extends('errors.layout')

@section('code', '419')
@section('title', 'Sesi Halaman Kedaluwarsa')
@section('badge', 'Keamanan Sesi')
@section('side_note', 'Token keamanan formulir diperbarui secara berkala untuk melindungi akun Anda.')
@section('heading', 'Sesi Formulir Telah Kedaluwarsa')
@section('message', 'Halaman dibiarkan terbuka terlalu lama atau token keamanan sudah tidak aktif sehingga pengiriman data ditolak.')
@section('hint', 'Klik tombol Muat Ulang Halaman di bawah ini lalu coba kirim ulang formulir Anda.')

@section('custom_action')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-white hover:bg-[#F0F6F1] text-[#1B5E3B] text-xs sm:text-sm font-semibold ring-1 ring-[#1B5E3B]/20 transition cursor-pointer"
    >
        <span>Muat Ulang Halaman</span>
    </button>
@endsection
