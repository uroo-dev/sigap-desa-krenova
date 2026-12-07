@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Alamat & Wilayah — SIGAP')
@section('page-title', 'Alamat & Wilayah RT/RW')
@section('page-subtitle', 'Alamat lengkap dan default wilayah RT untuk pelaporan')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        {{-- Hero Profile Card --}}
        @include('masyarakat.profil._hero')

        {{-- Pill Tabs --}}
        @include('masyarakat.profil._subnav')

        <form method="POST" action="{{ route('masyarakat.profil.alamat.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                        <i data-lucide="map-pin" class="h-4 w-4"></i>
                    </div>
                    <div>
                        <h3 class="font-heading text-[15px] font-bold text-ink">Alamat &amp; Wilayah RT/RW</h3>
                        <p class="text-[11px] text-ink-soft">Alamat domisili dan RT default untuk pelaporan maupun surat</p>
                    </div>
                </div>
                <div class="p-5 space-y-4">
                    <x-textarea label="Alamat Lengkap" name="alamat" rows="3" :value="$warga?->alamat" required />

                    <x-select label="Wilayah RT / RW" name="rt_id" required>
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}" @selected((string) old('rt_id', $user->rt_id) === (string) $rt->id)>{{ $rt->nama }}{{ $rt->parent ? ' (RW '.$rt->parent->nama.')' : '' }}</option>
                        @endforeach
                    </x-select>
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-1">
                <x-button :href="route('masyarakat.profil.index')" :navigate="true" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">Simpan Alamat</x-button>
            </div>
        </form>
    </div>
@endsection
