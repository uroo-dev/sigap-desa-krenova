@extends('errors.layout')

@php
    $rawMessage = isset($exception) && method_exists($exception, 'getMessage')
        ? trim((string) $exception->getMessage())
        : '';
    $frameworkDefaults = [
        'This action is unauthorized.',
        'Forbidden',
        'User does not have the right roles.',
        'User does not have any of the necessary access rights.',
    ];
    $friendlyMessage = ($rawMessage !== '' && strlen($rawMessage) <= 160 && ! in_array($rawMessage, $frameworkDefaults, true))
        ? $rawMessage
        : 'Halaman ini khusus untuk peran atau akun yang memiliki otorisasi. Silakan kembali ke area dashboard atau beranda.';
@endphp

@section('code', '403')
@section('title', 'Akses Dibatasi')
@section('badge', 'Izin Terbatas')
@section('side_note', 'Keamanan peran menjaga setiap data warga, RT, Kepala Desa, dan Admin tetap terlindungi.')
@section('heading', 'Anda Tidak Memiliki Izin Membuka Halaman Ini')
@section('message', $friendlyMessage)
@section('hint', 'Pastikan Anda masuk menggunakan akun dengan peran yang sesuai, atau kembali ke halaman utama.')
