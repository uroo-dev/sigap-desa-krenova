@extends('errors.layout')

@section('code', '500')
@section('title', 'Gangguan Sistem Sementara')
@section('badge', 'Kendala Server')
@section('side_note', 'Detail teknis tidak ditampilkan demi keamanan data aplikasi dan warga.')
@section('heading', 'Terjadi Gangguan Sistem Sementara')
@section('message', 'Permintaan Anda belum dapat diproses karena kendala teknis pada server. Silakan coba kembali beberapa saat lagi.')
@section('hint', 'Muat ulang halaman dalam beberapa saat atau kembali ke beranda SIGAP.')

@section('custom_action')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-white hover:bg-[#F0F6F1] text-[#1B5E3B] text-xs sm:text-sm font-semibold ring-1 ring-[#1B5E3B]/20 transition cursor-pointer"
    >
        <span>Coba Muat Ulang</span>
    </button>
@endsection
