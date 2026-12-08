@extends('errors.layout')

@section('code', '429')
@section('title', 'Terlalu Banyak Permintaan')
@section('badge', 'Pembatasan Kecepatan')
@section('side_note', 'Pembatasan laju permintaan menjaga portal SIGAP tetap cepat bagi seluruh warga.')
@section('heading', 'Terlalu Banyak Permintaan Sekaligus')
@section('message', 'Anda melakukan terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sebentar sebelum mencoba kembali.')
@section('hint', 'Tunggu sekitar 30–60 detik lalu muat ulang halaman ini.')
