@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Alamat & Wilayah — SIGAP')
@section('page-title', 'Alamat & Wilayah RT/RW')
@section('page-subtitle', 'Alamat lengkap dan default wilayah RT untuk pelaporan')

@section('content')
    <div class="max-w-4xl space-y-4" data-gsap="fade-up">
        @include('masyarakat.profil._subnav')

        <form method="POST" action="{{ route('masyarakat.profil.alamat.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <x-card title="Alamat & Wilayah RT/RW" subtitle="Alamat domisili dan RT default untuk pelaporan maupun surat">
                <div class="space-y-4">
                    <x-textarea label="Alamat Lengkap" name="alamat" rows="3" :value="$warga?->alamat" required />

                    <x-select label="Wilayah RT / RW" name="rt_id" required>
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}" @selected((string) old('rt_id', $user->rt_id) === (string) $rt->id)>{{ $rt->nama }}{{ $rt->parent ? ' (RW '.$rt->parent->nama.')' : '' }}</option>
                        @endforeach
                    </x-select>
                </div>
            </x-card>

            <div class="flex justify-end gap-2.5 pt-1">
                <x-button :href="route('masyarakat.profil.index')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Alamat</x-button>
            </div>
        </form>
    </div>
@endsection
