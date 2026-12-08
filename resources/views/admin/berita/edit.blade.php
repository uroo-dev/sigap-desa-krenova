@extends('layouts.admin')

@section('title', 'Edit Artikel Blog — Admin SIGAP')
@section('page-title', 'Editor Blog Desa')
@section('page-subtitle', $berita->judul)

@section('content')
    <div class="w-full" data-gsap="fade-up">
        <form method="POST" action="{{ route('admin.berita.update', $berita) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('admin.berita._form')
        </form>
    </div>
@endsection
