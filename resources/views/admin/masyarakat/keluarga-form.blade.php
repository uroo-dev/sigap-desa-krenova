@extends('layouts.admin')

@section('title', isset($keluarga) ? 'Edit KK — Admin SIGAP' : 'Tambah KK — Admin SIGAP')
@section('page-title', isset($keluarga) ? 'Edit Kartu Keluarga' : 'Tambah Kartu Keluarga')

@section('content')
    @php
        $currentKepalaId = isset($keluarga) ? ($keluarga->resolvedKepala()?->id ?? '') : '';
    @endphp

    <div class="max-w-3xl" data-gsap="fade-up">
        <x-card title="{{ isset($keluarga) ? 'Perbarui Kartu Keluarga' : 'Kartu Keluarga Baru' }}">
            <form
                method="POST"
                action="{{ isset($keluarga) ? route('admin.masyarakat.keluarga.update', $keluarga) : route('admin.masyarakat.keluarga.store') }}"
                class="space-y-5"
            >
                @csrf
                @if (isset($keluarga)) @method('PUT') @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="Nomor KK (16 Digit SIAK)" name="no_kk" maxlength="16" :value="old('no_kk', isset($keluarga) ? $keluarga->no_kk : '')" required />

                    <x-select label="Kepala Keluarga" name="kepala_warga_id">
                        <option value="">Atur Nanti...</option>
                        @foreach ($wargaOptions ?? [] as $opt)
                            <option value="{{ $opt->id }}" @selected((string) old('kepala_warga_id', $currentKepalaId) === (string) $opt->id)>{{ $opt->nama_lengkap }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Wilayah RT" name="rt_id">
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}" @selected((string) old('rt_id', $keluarga->rt_id ?? '') === (string) $rt->id)>
                                {{ $rt->nama }}@if ($rt->dusun) · {{ $rt->dusun->nama }}@endif
                            </option>
                        @endforeach
                    </x-select>

                    <x-input label="Tanggal Terbit KK" name="tanggal_terbit_kk" type="date" :value="old('tanggal_terbit_kk', isset($keluarga) ? $keluarga->tanggal_terbit_kk?->format('Y-m-d') : '')" />

                    <x-select label="Status KK" name="status_kk">
                        @foreach (\App\Support\SiakStandards::STATUS_KK as $skk => $skkLabel)
                            <option value="{{ $skk }}" @selected(old('status_kk', $keluarga->status_kk ?? 'aktif') === $skk)>{{ $skkLabel }}</option>
                        @endforeach
                    </x-select>

                    <x-input label="Kode Klasifikasi Arsip (Opsional)" name="kode_klasifikasi" :value="old('kode_klasifikasi', $keluarga->kode_klasifikasi ?? '')" />
                </div>

                <x-textarea label="Alamat Kartu Keluarga" name="alamat" rows="2" :value="old('alamat', $keluarga->alamat ?? '')" />

                <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button :href="route('admin.masyarakat.index', ['tab' => 'keluarga'])" :navigate="true" variant="outline" size="md">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="save">Simpan KK</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
