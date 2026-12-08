@extends('layouts.admin')

@section('title', 'Tulis Artikel Blog — Admin SIGAP')
@section('page-title', 'Tulis Artikel & Pengumuman Desa')
@section('page-subtitle', 'Buat berita desa, pengumuman resmi, atau agenda kegiatan dalam editor blog penuh')

@section('content')
    <div class="w-full" data-gsap="fade-up">
        <form method="POST" action="{{ route('admin.berita.store') }}" enctype="multipart/form-data">
            @csrf
            @include('admin.berita._form')
        </form>
    </div>
@endsection
