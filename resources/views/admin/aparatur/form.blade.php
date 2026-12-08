@extends('layouts.admin')

@section('title', isset($aparatur) ? 'Edit Aparatur Desa — Admin SIGAP' : 'Tambah Aparatur Desa — Admin SIGAP')
@section('page-title', isset($aparatur) ? 'Edit Aparatur Desa' : 'Tambah Aparatur Desa')

@section('content')
    <div
        class="max-w-4xl"
        data-gsap="fade-up"
        x-data="{
            nik: '{{ old('nik', '') }}',
            nikStatus: '',
            async lookupNik() {
                const v = (this.nik || '').replace(/\D/g, '');
                if (v.length !== 16) { this.nikStatus = ''; return; }
                try {
                    const res = await fetch('{{ route('admin.masyarakat.warga.lookup-nik') }}?nik=' + encodeURIComponent(v), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (!res.ok) return;
                    const d = await res.json();
                    const setVal = (name, val) => {
                        if (val === null || val === undefined || val === '') return;
                        const el = document.querySelector(`[name='${name}']`);
                        if (!el) return;
                        el.value = String(val);
                        el.dispatchEvent(new Event('change', { bubbles: true }));
                    };
                    if (d.found) {
                        setVal('nama_lengkap', d.nama_lengkap);
                        setVal('warga_id', d.warga_id);
                        setVal('no_hp', d.no_hp);
                        setVal('email', d.email);
                        setVal('wilayah_id', d.rt_id);
                        this.nikStatus = 'Profil warga ditemukan — data diisi otomatis (tetap dapat diedit).';
                    } else {
                        this.nikStatus = 'NIK belum terdaftar di Data Warga; silakan lengkapi manual.';
                    }
                } catch (e) {}
            }
        }"
    >
        <x-card title="{{ isset($aparatur) ? 'Perbarui Profil Aparatur Desa' : 'Registrasi Aparatur Desa Baru' }}">
            <form
                method="POST"
                action="{{ isset($aparatur) ? route('admin.aparatur.update', $aparatur) : route('admin.aparatur.store') }}"
                enctype="multipart/form-data"
                class="space-y-5"
            >
                @csrf
                @if (isset($aparatur)) @method('PUT') @endif

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <div>
                        <x-input label="NIK 16 Digit (Isi Pertama untuk Auto-Lengkapi)" name="nik" x-model="nik" @input.debounce.350ms="lookupNik()" maxlength="16" :value="old('nik', '')" placeholder="Ketik 16 digit NIK..." />
                        <p x-show="nikStatus" x-text="nikStatus" class="mt-1 text-[11px] font-medium text-primary"></p>
                    </div>
                    <x-input label="Nama Lengkap &amp; Gelar" name="nama_lengkap" :value="old('nama_lengkap', $aparatur->nama_lengkap ?? '')" required />

                    @php
                        $currentJabatanKode = old('jabatan', isset($aparatur) ? ($aparatur->jabatan?->value ?? $aparatur->jabatan) : '');
                        $matchedSlotId = old('struktur_jabatan_id', $aparatur->struktur_jabatan_id ?? ($selectedSlotId ?? null));
                        if (! $matchedSlotId && $currentJabatanKode !== '' && isset($jabatanSlots)) {
                            $matchedSlotId = $jabatanSlots->firstWhere('kode', $currentJabatanKode)?->id
                                ?? ($currentJabatanKode === 'kaur_umum_perencanaan' ? $jabatanSlots->firstWhere('kode', 'kaur_tu_umum')?->id : null);
                        }
                    @endphp
                    <x-select label="Jabatan / Slot Pengurus Bagan" name="struktur_jabatan_id" required>
                        <option value="">Pilih Jabatan pada Bagan...</option>
                        @foreach ($jabatanSlots ?? collect() as $slot)
                            <option value="{{ $slot->id }}" @selected((string) $matchedSlotId === (string) $slot->id)>
                                [{{ \App\Models\StrukturJabatan::bagianOptions()[$slot->bagian] ?? ucfirst($slot->bagian) }}] {{ $slot->nama }}
                            </option>
                        @endforeach
                    </x-select>

                    <x-input label="NIP / NIAP (Opsional)" name="nip" :value="old('nip', $aparatur->nip ?? '')" />

                    <x-input label="Nomor HP / WhatsApp" name="no_hp" :value="old('no_hp', $aparatur->no_hp ?? '')" />
                    <x-input label="Email Dinas" name="email" type="email" :value="old('email', $aparatur->email ?? '')" />

                    <x-select label="Tautkan Akun Pengguna Login" name="user_id">
                        <option value="">Tanpa akun tertaut</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected((string) old('user_id', $aparatur->user_id ?? '') === (string) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                        @endforeach
                    </x-select>

                    <x-select label="Tautkan Data Penduduk (Warga)" name="warga_id">
                        <option value="">Pilih Data Warga (Opsional)</option>
                        @foreach ($wargaOptions as $w)
                            <option value="{{ $w->id }}" @selected((string) old('warga_id', $aparatur->warga_id ?? '') === (string) $w->id)>{{ $w->nama_lengkap }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Wilayah Kerja (Untuk Kadus / RW / RT)" name="wilayah_id">
                        <option value="">Kantor Pemerintah Desa</option>
                        @foreach ($wilayahList as $wil)
                            <option value="{{ $wil->id }}" @selected((string) old('wilayah_id', $aparatur->wilayah_id ?? '') === (string) $wil->id)>[{{ strtoupper($wil->tipe) }}] {{ $wil->nama }}</option>
                        @endforeach
                    </x-select>

                    <x-select label="Atasan Langsung (Hierarki)" name="parent_id">
                        <option value="">Puncak Struktur / Tidak Ada</option>
                        @foreach ($parentOptions as $par)
                            <option value="{{ $par->id }}" @selected((string) old('parent_id', $aparatur->parent_id ?? ($preselectedParentId ?? '')) === (string) $par->id)>{{ $par->nama_lengkap }} ({{ $par->jabatan_label }})</option>
                        @endforeach
                    </x-select>

                    <x-input label="Masa Jabatan Mulai" name="masa_jabatan_mulai" type="date" :value="old('masa_jabatan_mulai', isset($aparatur) ? $aparatur->masa_jabatan_mulai?->format('Y-m-d') : '')" />
                    <x-input label="Masa Jabatan Selesai" name="masa_jabatan_selesai" type="date" :value="old('masa_jabatan_selesai', isset($aparatur) ? $aparatur->masa_jabatan_selesai?->format('Y-m-d') : '')" />

                    <x-select label="Status Keaktifan" name="status" required>
                        <option value="aktif" @selected(old('status', $aparatur->status ?? 'aktif') === 'aktif')>Aktif</option>
                        <option value="tidak_aktif" @selected(old('status', $aparatur->status ?? '') === 'tidak_aktif')>Tidak Aktif / Purna</option>
                    </x-select>

                    <div></div>

                    <div>
                        <label for="foto" class="block text-xs font-semibold text-ink mb-1.5">Foto Formal Portrait 3:4 (Maks. 3MB)</label>
                        <input id="foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
                        @if (isset($aparatur) && $aparatur->foto)
                            <img src="{{ Storage::url($aparatur->foto) }}" alt="{{ $aparatur->nama_lengkap }}" class="mt-2 w-16 h-20 object-cover rounded-xl ring-1 ring-primary/15">
                        @endif
                        @error('foto') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="sk_pengangkatan" class="block text-xs font-semibold text-ink mb-1.5">SK Pengangkatan (PDF, Maks. 5MB)</label>
                        <input id="sk_pengangkatan" type="file" name="sk_pengangkatan" accept=".pdf" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary">
                        @if (isset($aparatur) && $aparatur->sk_pengangkatan)
                            <a href="{{ route('admin.aparatur.sk', $aparatur) }}" target="_blank" class="inline-block mt-1.5 text-xs font-semibold text-primary hover:underline">Lihat SK PDF Tersimpan</a>
                        @endif
                        @error('sk_pengangkatan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                    </div>
                </div>

                <x-textarea label="Keterangan Tugas / Catatan" name="keterangan" rows="2" :value="old('keterangan', $aparatur->keterangan ?? '')" />

                <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                    <x-button :href="route('admin.aparatur.index')" :navigate="true" variant="outline" size="md">Batal</x-button>
                    <x-button type="submit" variant="primary" size="md" icon="save">Simpan Data Aparatur</x-button>
                </div>
            </form>
        </x-card>
    </div>
@endsection
