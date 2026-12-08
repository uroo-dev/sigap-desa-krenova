@extends('errors.layout')

@section('code', '401')
@section('title', 'Autentikasi Diperlukan')
@section('badge', 'Akses Masuk')
@section('side_note', 'Halaman ini memerlukan akun warga atau perangkat desa yang aktif.')
@section('heading', 'Silakan Masuk Terlebih Dahulu')
@section('message', 'Untuk membuka halaman atau layanan ini, Anda perlu masuk menggunakan akun SIGAP terdaftar.')
@section('hint', 'Masuk melalui halaman login dengan email atau akun Google yang sudah terhubung.')

@section('custom_action')
    <a
        href="{{ url('/login') }}"
        class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-white hover:bg-[#F0F6F1] text-[#1B5E3B] text-xs sm:text-sm font-semibold ring-1 ring-[#1B5E3B]/20 transition"
    >
        <span>Masuk ke Akun</span>
    </a>
@endsection
