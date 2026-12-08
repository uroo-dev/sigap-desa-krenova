@extends('errors.layout')

@section('code', '503')
@section('title', 'Dalam Pemeliharaan')
@section('badge', 'Pemeliharaan Sistem')
@section('side_note', 'Portal SIGAP akan segera kembali aktif setelah pembaruan selesai.')
@section('heading', 'Portal Sedang Dalam Pemeliharaan')
@section('message', 'Layanan Portal SIGAP Desa sementara dihentikan sejenak untuk peningkatan sistem dan keandalan data.')
@section('hint', 'Silakan akses kembali dalam beberapa menit ke depan.')

@section('custom_action')
    <button
        type="button"
        onclick="window.location.reload()"
        class="inline-flex items-center justify-center gap-2 h-11 px-5 rounded-full bg-white hover:bg-[#F0F6F1] text-[#1B5E3B] text-xs sm:text-sm font-semibold ring-1 ring-[#1B5E3B]/20 transition cursor-pointer"
    >
        <span>Periksa Ulang</span>
    </button>
@endsection
