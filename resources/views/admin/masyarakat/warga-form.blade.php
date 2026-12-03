@extends('layouts.admin')

@section('title', isset($warga) ? 'Edit Warga — Admin SIGAP' : 'Tambah Warga — Admin SIGAP')
@section('page-title', isset($warga) ? 'Edit Data Penduduk' : 'Tambah Penduduk Baru')
@section('page-subtitle', 'Formulir kependudukan standar SIAK dalam 3 langkah ringkas')

@section('content')
    @php
        $initialStep = 1;
        if ($errors->hasAny(['agama', 'pendidikan', 'pekerjaan', 'status_perkawinan', 'disabilitas', 'no_akta_lahir', 'no_akta_nikah', 'no_hp'])) {
            $initialStep = 2;
        } elseif ($errors->hasAny(['keluarga_id', 'status_keluarga', 'rt_id', 'status_kependudukan', 'alamat'])) {
            $initialStep = 3;
        }
    @endphp

    <div
        class="max-w-4xl"
        data-gsap="fade-up"
        x-data="{
            step: {{ $initialStep }},
            nik: '{{ old('nik', isset($warga) ? $warga->nik : '') }}',
            nikLookupStatus: '',
            async handleNikInput() {
                const v = (this.nik || '').replace(/\D/g, '');
                if (v.length !== 16) { this.nikLookupStatus = ''; return; }
                try {
                    const res = await fetch('{{ route('admin.masyarakat.warga.lookup-nik') }}?nik=' + encodeURIComponent(v), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const setVal = (name, val) => {
                        if (val === null || val === undefined || val === '') return;
                        const el = document.querySelector(`[name='${name}']`);
                        if (!el) return;
                        el.value = String(val);
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    };
                    setVal('jenis_kelamin', data.jenis_kelamin);
                    setVal('tanggal_lahir', data.tanggal_lahir);
                    if (data.found) {
                        ['nama_lengkap','tempat_lahir','agama','pendidikan','pekerjaan','status_perkawinan','status_keluarga','status_kependudukan','golongan_darah','kewarganegaraan','no_akta_lahir','no_akta_nikah','disabilitas','rt_id','keluarga_id','no_hp','alamat'].forEach((f) => setVal(f, data[f]));
                        this.nikLookupStatus = 'Data warga ditemukan dan otomatis diisi (tetap dapat diedit).';
                    } else if (data.siak_valid) {
                        this.nikLookupStatus = 'Tanggal lahir & jenis kelamin otomatis terisi dari NIK SIAK.';
                    }
                } catch (e) {}
            },
            nikInfo() {
                const v = (this.nik || '').replace(/\D/g, '');
                if (v.length !== 16) return null;
                const d = parseInt(v.slice(6, 8), 10);
                const m = parseInt(v.slice(8, 10), 10);
                if (v.slice(0,2) === '00' || v.slice(2,4) === '00' || v.slice(4,6) === '00') return 'Kode wilayah tidak valid';
                if (!((d >= 1 && d <= 31) || (d >= 41 && d <= 71)) || m < 1 || m > 12 || v.slice(12) === '0000') return 'Struktur tanggal/urut SIAK belum sesuai';
                const jk = d > 40 ? 'Perempuan' : 'Laki-laki';
                const tgl = String(d > 40 ? d - 40 : d).padStart(2, '0') + '/' + String(m).padStart(2, '0') + '/' + v.slice(10, 12);
                return 'Wilayah ' + v.slice(0,2) + '.' + v.slice(2,4) + '.' + v.slice(4,6) + ' · ' + jk + ' · ' + tgl;
            }
        }"
    >
        <x-card title="{{ isset($warga) ? 'Perbarui Data Penduduk' : 'Formulir Penduduk Baru (SIAK)' }}">
            {{-- Stepper Indikator Mobile-First --}}
            <div class="grid grid-cols-3 gap-2 p-1.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] mb-6">
                <button
                    type="button"
                    @click="step = 1"
                    :class="step === 1 ? 'bg-primary text-white shadow-green' : 'text-ink-soft hover:text-primary'"
                    class="px-3 py-2.5 rounded-xl text-xs font-semibold transition-all text-center"
                >
                    1. Identitas KTP
                </button>
                <button
                    type="button"
                    @click="step = 2"
                    :class="step === 2 ? 'bg-primary text-white shadow-green' : 'text-ink-soft hover:text-primary'"
                    class="px-3 py-2.5 rounded-xl text-xs font-semibold transition-all text-center"
                >
                    2. Profil &amp; Akta
                </button>
                <button
                    type="button"
                    @click="step = 3"
                    :class="step === 3 ? 'bg-primary text-white shadow-green' : 'text-ink-soft hover:text-primary'"
                    class="px-3 py-2.5 rounded-xl text-xs font-semibold transition-all text-center"
                >
                    3. Domisili &amp; KK
                </button>
            </div>

            <form
                method="POST"
                action="{{ isset($warga) ? route('admin.masyarakat.warga.update', $warga) : route('admin.masyarakat.warga.store') }}"
                enctype="multipart/form-data"
                class="space-y-6"
            >
                @csrf
                @if (isset($warga)) @method('PUT') @endif

                {{-- Langkah 1: Identitas KTP --}}
                <div x-show="step === 1" class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input label="NIK (16 Digit SIAK)" name="nik" x-model="nik" @input.debounce.350ms="handleNikInput()" maxlength="16" :value="old('nik', isset($warga) ? $warga->nik : '')" required />
                        <p x-show="nikInfo()" x-text="nikInfo()" class="mt-1 text-[11px] font-medium text-primary"></p>
                        <p x-show="nikLookupStatus" x-text="nikLookupStatus" class="mt-0.5 text-[11px] font-semibold text-emerald-700"></p>
                    </div>
                    <x-input label="Nama Lengkap (Sesuai KTP)" name="nama_lengkap" :value="old('nama_lengkap', $warga->nama_lengkap ?? '')" required />

                    <x-select label="Jenis Kelamin" name="jenis_kelamin" required>
                        <option value="L" @selected(old('jenis_kelamin', $warga->jenis_kelamin ?? 'L') === 'L')>Laki-laki</option>
                        <option value="P" @selected(old('jenis_kelamin', $warga->jenis_kelamin ?? '') === 'P')>Perempuan</option>
                    </x-select>

                    <x-input label="Tanggal Lahir" name="tanggal_lahir" type="date" :value="old('tanggal_lahir', isset($warga) ? $warga->tanggal_lahir?->format('Y-m-d') : '')" required />
                    <x-input label="Tempat Lahir" name="tempat_lahir" :value="old('tempat_lahir', $warga->tempat_lahir ?? '')" />

                    <x-select label="Golongan Darah" name="golongan_darah">
                        @foreach (\App\Support\SiakStandards::GOLONGAN_DARAH as $gd)
                            <option value="{{ $gd }}" @selected(old('golongan_darah', $warga->golongan_darah ?? 'Tidak Tahu') === $gd)>{{ $gd }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Kewarganegaraan" name="kewarganegaraan">
                        @foreach (\App\Support\SiakStandards::KEWARGANEGARAAN as $kw)
                            <option value="{{ $kw }}" @selected(old('kewarganegaraan', $warga->kewarganegaraan ?? 'WNI') === $kw)>{{ $kw }}</option>
                        @endforeach
                    </x-select>

                    <div>
                        <label for="foto_ktp" class="block text-xs font-semibold text-ink mb-1.5">Foto KTP (Privat &amp; Terlindungi, Maks. 4MB)</label>
                        <input id="foto_ktp" type="file" name="foto_ktp" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
                        @if (isset($warga) && $warga->foto_ktp)
                            <a href="{{ route('admin.masyarakat.warga.ktp', $warga) }}" target="_blank" class="inline-block mt-1.5 text-xs font-semibold text-primary hover:underline">Lihat Foto KTP Tersimpan</a>
                        @endif
                        @error('foto_ktp') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Langkah 2: Profil Demografi & Akta --}}
                <div x-show="step === 2" x-cloak class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-select label="Agama" name="agama">
                        <option value="">Pilih Agama...</option>
                        @foreach (\App\Support\SiakStandards::AGAMA as $ag)
                            <option value="{{ $ag }}" @selected(old('agama', $warga->agama ?? 'Islam') === $ag)>{{ $ag }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Pendidikan Terakhir" name="pendidikan">
                        <option value="">Pilih Pendidikan...</option>
                        @foreach (\App\Support\SiakStandards::PENDIDIKAN as $pend)
                            <option value="{{ $pend }}" @selected(old('pendidikan', $warga->pendidikan ?? '') === $pend)>{{ $pend }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Pekerjaan (Sesuai KTP)" name="pekerjaan">
                        <option value="">Pilih Pekerjaan...</option>
                        @foreach (\App\Support\SiakStandards::PEKERJAAN as $pek)
                            <option value="{{ $pek }}" @selected(old('pekerjaan', $warga->pekerjaan ?? '') === $pek)>{{ $pek }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Status Perkawinan" name="status_perkawinan">
                        @foreach (\App\Support\SiakStandards::STATUS_PERKAWINAN as $sp)
                            <option value="{{ $sp }}" @selected(old('status_perkawinan', $warga->status_perkawinan ?? 'Belum Kawin') === $sp)>{{ $sp }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Inklusi / Disabilitas" name="disabilitas">
                        @foreach (\App\Support\SiakStandards::DISABILITAS as $dis)
                            <option value="{{ $dis }}" @selected(old('disabilitas', $warga->disabilitas ?? 'Tidak Ada') === $dis)>{{ $dis }}</option>
                        @endforeach
                    </x-select>

                    <x-input label="No. HP / WhatsApp" name="no_hp" :value="old('no_hp', $warga->no_hp ?? '')" />
                    <x-input label="No. Akta Kelahiran (Opsional)" name="no_akta_lahir" :value="old('no_akta_lahir', $warga->no_akta_lahir ?? '')" />
                    <x-input label="No. Akta Nikah (Opsional)" name="no_akta_nikah" :value="old('no_akta_nikah', $warga->no_akta_nikah ?? '')" />
                </div>

                {{-- Langkah 3: Domisili & Kartu Keluarga --}}
                <div x-show="step === 3" x-cloak class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <x-select label="Kartu Keluarga (KK)" name="keluarga_id">
                            <option value="">Tanpa KK / Atur Nanti</option>
                            @foreach ($keluargaList as $kk)
                                <option value="{{ $kk->id }}" @selected((string) old('keluarga_id', $warga->keluarga_id ?? '') === (string) $kk->id)>{{ $kk->masked_no_kk }} · {{ $kk->rt?->nama ?? '-' }}</option>
                            @endforeach
                        </x-select>

                        <x-select label="Status Hubungan Keluarga" name="status_keluarga" required>
                            @foreach (\App\Support\SiakStandards::STATUS_KELUARGA as $k => $lbl)
                                <option value="{{ $k }}" @selected(old('status_keluarga', $warga->status_keluarga ?? 'kepala_keluarga') === $k)>{{ $lbl }}</option>
                            @endforeach
                        </x-select>

                        <x-select label="Wilayah RT" name="rt_id">
                            <option value="">Pilih RT...</option>
                            @foreach ($rtList as $rt)
                                <option value="{{ $rt->id }}" @selected((string) old('rt_id', $warga->rt_id ?? '') === (string) $rt->id)>
                                    {{ $rt->nama }}@if ($rt->dusun) · {{ $rt->dusun->nama }}@endif
                                </option>
                            @endforeach
                        </x-select>

                        <x-select label="Status Kependudukan" name="status_kependudukan">
                            @foreach (\App\Support\SiakStandards::STATUS_KEPENDUDUKAN as $sk => $skLbl)
                                <option value="{{ $sk }}" @selected(old('status_kependudukan', $warga->status_kependudukan ?? 'aktif') === $sk)>{{ $skLbl }}</option>
                            @endforeach
                        </x-select>
                    </div>

                    <x-textarea label="Alamat Lengkap (Jalan / RT / RW / Dusun)" name="alamat" rows="2" :value="old('alamat', $warga->alamat ?? '')" />
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-4 border-t border-primary/[0.06]">
                    <div class="flex items-center gap-2">
                        <x-button :href="route('admin.masyarakat.index')" :navigate="true" variant="outline" size="md">Batal</x-button>
                        <x-button type="button" x-show="step > 1" @click="step--" variant="ghost" size="md" icon="arrow-left">Sebelumnya</x-button>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-button type="button" x-show="step < 3" @click="step++" variant="secondary" size="md" icon="arrow-right">Langkah Berikutnya</x-button>
                        <x-button type="submit" variant="primary" size="md" icon="save">Simpan Data Penduduk</x-button>
                    </div>
                </div>
            </form>
        </x-card>
    </div>
@endsection
