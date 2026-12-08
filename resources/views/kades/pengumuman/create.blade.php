@extends('layouts.kades')

@section('title', 'Buat Pengumuman Desa — Kepala Desa')
@section('page-title', 'Buat Pengumuman Desa')
@section('page-subtitle', 'Sampaikan instruksi resmi, imbauan kegiatan, atau pengumuman khusus wilayah RT')

@section('content')
    <div class="space-y-5" data-gsap="fade-up">
        <div>
            <x-button :href="route('kades.pengumuman.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Daftar Pengumuman
            </x-button>
        </div>

        <form
            method="POST"
            action="{{ route('kades.pengumuman.store') }}"
            x-data="{ tipe: @js(old('tipe', 'semua')) }"
            class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start"
        >
            @csrf

            {{-- Editor Utama (Kiri) --}}
            <div class="lg:col-span-8 space-y-5">
                <x-card title="Naskah Pengumuman" subtitle="Tulis judul dan isi pengumuman resmi desa">
                    <div class="space-y-4">
                        <x-input
                            label="Judul Pengumuman"
                            name="judul"
                            :value="old('judul')"
                            placeholder="Contoh: Jadwal Musyawarah Perencanaan Pembangunan Desa"
                            required
                        />

                        <div>
                            <x-wysiwyg-editor
                                label="Isi Pengumuman"
                                name="isi"
                                :value="old('isi', '')"
                                placeholder="Tuliskan detail pengumuman, waktu pelaksanaan, lokasi, serta imbauan kepada warga..."
                            />
                        </div>
                    </div>
                </x-card>
            </div>

            {{-- Panel Publikasi & Target (Kanan) --}}
            <div class="lg:col-span-4 space-y-5">
                <x-card title="Target &amp; Penayangan" subtitle="Tentukan sasaran penerima dan jadwal tayang">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-ink mb-2">Sasaran Penerima</label>
                            <div class="grid grid-cols-2 gap-2">
                                <label class="cursor-pointer">
                                    <input type="radio" name="tipe" value="semua" x-model="tipe" class="sr-only">
                                    <div :class="tipe === 'semua' ? 'bg-primary text-white ring-primary' : 'bg-white text-ink ring-primary/15 hover:bg-primary-softer/60'" class="px-3 py-2.5 rounded-xl ring-1 text-center text-xs font-semibold transition">
                                        Seluruh Masyarakat
                                    </div>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="tipe" value="rt" x-model="tipe" class="sr-only">
                                    <div :class="tipe === 'rt' ? 'bg-primary text-white ring-primary' : 'bg-white text-ink ring-primary/15 hover:bg-primary-softer/60'" class="px-3 py-2.5 rounded-xl ring-1 text-center text-xs font-semibold transition">
                                        RT Tertentu
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div x-show="tipe === 'rt'" x-cloak>
                            <x-select label="Pilih Wilayah RT" name="rt_id" placeholder="Cari wilayah RT...">
                                <option value="">-- Pilih Wilayah RT --</option>
                                @foreach ($rtList as $rt)
                                    <option value="{{ $rt->id }}" @selected((string) old('rt_id') === (string) $rt->id)>{{ $rt->nama }}</option>
                                @endforeach
                            </x-select>
                        </div>

                        <x-input
                            label="Tanggal Publikasi"
                            name="published_at"
                            type="datetime-local"
                            :value="old('published_at', now()->format('Y-m-d\TH:i'))"
                        />

                        <x-input
                            label="Kedaluwarsa (Opsional)"
                            name="expires_at"
                            type="datetime-local"
                            :value="old('expires_at')"
                        />

                        <label class="flex items-center justify-between gap-3 p-3 rounded-xl bg-primary-softer/60 ring-1 ring-primary/[0.08] cursor-pointer">
                            <div>
                                <p class="text-xs font-semibold text-ink">Langsung Aktifkan</p>
                                <p class="text-[11px] text-ink-soft">Tampilkan langsung ke portal warga</p>
                            </div>
                            <input type="hidden" name="is_active" value="0">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                @checked(old('is_active', true))
                                class="w-4 h-4 rounded border-primary/30 text-primary focus:ring-primary"
                            >
                        </label>

                        <div class="pt-2 flex flex-col gap-2">
                            <x-button type="submit" variant="primary" size="md" icon="send" class="w-full">
                                Publikasikan Pengumuman
                            </x-button>
                            <x-button :href="route('kades.pengumuman.index')" :navigate="true" variant="ghost" size="md" class="w-full">
                                Batal
                            </x-button>
                        </div>
                    </div>
                </x-card>
            </div>
        </form>
    </div>
@endsection
