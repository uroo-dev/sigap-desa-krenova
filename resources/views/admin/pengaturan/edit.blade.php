@extends('layouts.admin')

@section('title', 'Pengaturan Desa — Admin SIGAP')
@section('page-title', 'Pengaturan & Kop Surat Resmi Desa')
@section('page-subtitle', 'Identitas resmi pemerintah desa, peta default, logo instansi, dan editor teks WYSIWYG kop surat')

@section('content')
    @php
        $logoPath = $pengaturan['logo'] ?? null;
        $hasLogo = $logoPath && \Illuminate\Support\Facades\Storage::disk('public')->exists($logoPath);
        $kopHtmlValue = old('kop_surat_html', $pengaturan['kop_surat_html'] ?? '');
    @endphp

    <div class="max-w-5xl space-y-5" data-gsap="fade-up">
        <form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            <x-card title="Identitas &amp; Kontak Pemerintah Desa" subtitle="Disimpan ke database dan digunakan pada portal publik, KTP/KK, dan header persuratan resmi.">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <x-input label="Nama Desa" name="nama_desa" :value="$pengaturan['nama_desa'] ?? ''" required />
                    <x-input label="Kode Desa (Penomoran Surat)" name="kode_desa" :value="$pengaturan['kode_desa'] ?? ''" placeholder="Contoh: DS-CONTOH" />
                    <x-input label="Kecamatan" name="kecamatan" :value="$pengaturan['kecamatan'] ?? ''" />
                    <x-input label="Kabupaten / Kota" name="kabupaten" :value="$pengaturan['kabupaten'] ?? ''" />
                    <x-input label="Provinsi" name="provinsi" :value="$pengaturan['provinsi'] ?? ''" />
                    <x-input label="Kode Pos" name="kode_pos" :value="$pengaturan['kode_pos'] ?? ''" />
                    <x-input label="Email Resmi Desa" name="email_desa" type="email" :value="$pengaturan['email_desa'] ?? ''" />
                    <x-input label="Telepon Kantor Desa" name="telepon_desa" :value="$pengaturan['telepon_desa'] ?? ''" />
                </div>

                <div class="mt-5">
                    <x-textarea label="Alamat Lengkap Kantor Desa" name="alamat_kantor" rows="2" :value="$pengaturan['alamat_kantor'] ?? ''" />
                </div>
            </x-card>

            {{-- Editor Kop Surat Resmi Pemerintah Desa Indonesia (Ketik WYSIWYG, Bukan Upload Gambar) --}}
            <x-card title="Editor Kop Surat Resmi Pemerintah Desa (WYSIWYG)" subtitle="Ketik langsung dan atur format teks kop surat sesuai Tata Naskah Dinas Pemerintah Desa Indonesia.">
                <x-slot:actions>
                    <button
                        type="button"
                        onclick="
                            const kab = (document.querySelector('[name=kabupaten]')?.value || 'KABUPATEN CONTOH').toUpperCase();
                            const kec = (document.querySelector('[name=kecamatan]')?.value || 'KECAMATAN CONTOH').toUpperCase();
                            const desa = (document.querySelector('[name=nama_desa]')?.value || 'DESA CONTOH').toUpperCase();
                            const alamat = document.querySelector('[name=alamat_kantor]')?.value || 'Jl. Balai Desa No. 1';
                            const pos = document.querySelector('[name=kode_pos]')?.value || '';
                            const telp = document.querySelector('[name=telepon_desa]')?.value || '';
                            const email = document.querySelector('[name=email_desa]')?.value || '';
                            const kontak = [alamat, pos ? 'Kode Pos ' + pos : '', telp ? 'Telp. ' + telp : '', email ? 'Email: ' + email : ''].filter(Boolean).join(' · ');
                            const templateHtml = `<div style='text-align: center;'><p style='margin:0;'><strong>PEMERINTAH ${kab}</strong></p><p style='margin:0;'><strong>${kec}</strong></p><p style='margin:2px 0; font-size:14pt;'><strong>KANTOR KEPALA ${desa}</strong></p><p style='margin:0; font-size:9pt;'>${kontak}</p></div>`;
                            window.dispatchEvent(new CustomEvent('sigap-set-wysiwyg', { detail: { name: 'kop_surat_html', html: templateHtml } }));
                        "
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-primary-light text-primary text-xs font-semibold hover:bg-primary hover:text-white transition cursor-pointer"
                    >
                        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
                        Isi Template Standar Desa RI
                    </button>
                </x-slot:actions>

                <div class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-start">
                        <div class="md:col-span-4 space-y-2.5">
                            <label for="logo" class="block text-xs font-semibold text-ink">Lambang / Logo Pemerintah Desa</label>
                            @if ($hasLogo)
                                <div class="p-3 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] flex items-center gap-3">
                                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($logoPath) }}" alt="Logo Desa" class="w-12 h-12 rounded-[14px] object-contain bg-white p-1 ring-1 ring-primary/10">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-ink truncate">Logo aktif tersimpan</p>
                                        <p class="text-[11px] font-mono text-ink-soft truncate">{{ $logoPath }}</p>
                                    </div>
                                </div>
                            @else
                                <div class="p-3 rounded-2xl bg-primary-softer/50 ring-1 ring-primary/[0.06] text-xs text-ink-soft">
                                    Unggah logo kabupaten/desa (.png/.jpg) untuk tampil di sebelah kiri teks kop surat.
                                </div>
                            @endif
                            <input id="logo" type="file" name="logo" accept="image/*" class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light">
                            @error('logo')
                                <p class="text-xs text-danger font-medium">{{ $message }}</p>
                            @enderror
                        </div>

                        <div class="md:col-span-8">
                            <x-wysiwyg-editor
                                name="kop_surat_html"
                                label="Teks Kop Surat Resmi (Dapat Diketuk &amp; Diedit Bebas)"
                                :value="$kopHtmlValue"
                                variant="kop"
                                minHeight="170px"
                                placeholder="PEMERINTAH KABUPATEN ...\nKECAMATAN ...\nKANTOR KEPALA DESA ...\nAlamat: ..."
                                helper="Teks kop surat ini langsung dicetak di setiap surat resmi PDF dengan garis ganda standar Tata Naskah Dinas Desa."
                            />
                        </div>
                    </div>
                </div>
            </x-card>

            <x-card title="Koordinat Default &amp; Penyedia Peta GIS (Gratis Tanpa API Key)" subtitle="Titik pusat awal peta Leaflet beserta pemilihan basemap cepat yang tidak memerlukan API key.">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                    <x-input label="Latitude" name="koordinat_lat" type="number" step="any" :value="$pengaturan['koordinat_lat'] ?? '-7.150975'" placeholder="-7.150975" />
                    <x-input label="Longitude" name="koordinat_lng" type="number" step="any" :value="$pengaturan['koordinat_lng'] ?? '110.140259'" placeholder="110.140259" />
                    <x-input label="Zoom Default (1–20)" name="zoom_default" type="number" min="1" max="20" :value="$pengaturan['zoom_default'] ?? '14'" placeholder="14" />
                    <x-select label="Basemap Peta Default" name="map_provider">
                        @php $curProvider = $pengaturan['map_provider'] ?? 'osm'; @endphp
                        <option value="osm" @selected($curProvider === 'osm')>OpenStreetMap (Cepat, Tanpa API Key)</option>
                        <option value="esri_street" @selected($curProvider === 'esri_street')>Esri Street Map (CDN Tanpa API Key)</option>
                        <option value="esri_topo" @selected($curProvider === 'esri_topo')>Esri Topografi (Tanpa API Key)</option>
                        <option value="esri_sat" @selected($curProvider === 'esri_sat')>Esri Citra Satelit (Tanpa API Key)</option>
                    </x-select>
                </div>

                <div class="flex justify-end pt-5 mt-5 border-t border-primary/[0.06]">
                    <x-button type="submit" variant="primary" size="md" icon="save">
                        Simpan Pengaturan &amp; Kop Surat
                    </x-button>
                </div>
            </x-card>
        </form>
    </div>
@endsection
