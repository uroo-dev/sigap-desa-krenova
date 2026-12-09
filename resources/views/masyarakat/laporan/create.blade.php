@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Buat Laporan — SIGAP')
@section('page-title', 'Buat Laporan Masalah')
@section('page-subtitle', 'Laporkan masalah lingkungan ke RT / pengelola')

@push('styles')
    <style>
        .leaflet-container { font-family: 'Inter', sans-serif; background: #e8eede; }
        .leaflet-bar { border: none !important; box-shadow: 0 4px 12px rgba(16,24,40,0.12) !important; border-radius: 12px !important; overflow: hidden; }
        .leaflet-bar a { border-bottom-color: rgba(0,0,0,0.05) !important; width: 36px !important; height: 36px !important; line-height: 36px !important; }
        .leaflet-popup-content-wrapper { border-radius: 12px !important; }
        .sigap-pin {
            background: #1B5E3B;
            width: 28px; height: 28px;
            border-radius: 50% 50% 50% 0;
            transform: rotate(-45deg);
            border: 3px solid #fff;
            box-shadow: 0 4px 12px rgba(27,94,59,0.4);
        }
        .sigap-pin::after {
            content: '';
            position: absolute;
            top: 50%; left: 50%;
            width: 8px; height: 8px;
            background: #fff;
            border-radius: 50%;
            transform: translate(-50%, -50%);
        }
        .progress-fill { transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1); }
    </style>
@endpush

@section('content')
    <form
        id="sigap-laporan-form"
        method="POST"
        action="{{ route('masyarakat.laporan.store') }}"
        enctype="multipart/form-data"
        class="max-w-5xl mx-auto space-y-4 pb-6"
        data-gsap="fade-up"
    >
        @csrf

        {{-- Strip Progres Ringkas --}}
        <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.06] shadow-soft px-4 py-3 flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold text-ink">Kelengkapan Laporan</p>
                <p class="text-[11px] text-ink-soft">Isi detail masalah, minimal 1 foto bukti, dan titik lokasi RT.</p>
            </div>
            <div class="flex items-center gap-2.5 shrink-0">
                <div class="w-24 sm:w-32 h-2 rounded-full bg-primary-softer overflow-hidden ring-1 ring-primary/10">
                    <div id="progressBar" class="progress-fill h-full bg-gradient-to-r from-primary to-primary-mid rounded-full" style="width: 0%"></div>
                </div>
                <button
                    type="button"
                    onclick="saveDraft()"
                    class="h-8 px-3 rounded-full bg-primary-softer text-primary text-xs font-semibold hover:bg-primary-light transition cursor-pointer inline-flex items-center gap-1"
                    title="Simpan sementara di perangkat"
                >
                    <i data-lucide="save" class="w-3.5 h-3.5"></i>
                    <span class="hidden sm:inline">Draft</span>
                </button>
            </div>
        </div>

        {{-- Alert Validasi --}}
        <div id="validationAlert" class="hidden items-center gap-2.5 rounded-2xl bg-danger/10 px-4 py-3 ring-1 ring-danger/20">
            <i data-lucide="alert-circle" class="h-4 w-4 text-danger shrink-0"></i>
            <p id="validationText" class="text-xs font-medium text-danger"></p>
        </div>

        {{-- Grid Utama: 2 Kolom di Desktop (Kiri: Detail & Foto, Kanan: Peta & RT), Rapi 1 Kolom di Mobile --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5 items-start">

            {{-- Kolom Kiri (7 cols): Detail Masalah + Foto Bukti --}}
            <div class="lg:col-span-7 space-y-4 sm:space-y-5">

                {{-- 1. Detail Masalah --}}
                <section class="rounded-2xl bg-white/95 shadow-soft ring-1 ring-black/[0.04] p-4 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-primary/[0.06]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-primary text-white text-xs font-bold flex items-center justify-center">1</span>
                            <h2 class="font-heading text-sm sm:text-base font-bold text-ink">Detail Masalah</h2>
                        </div>
                        <span class="text-[11px] font-medium text-ink-muted">Wajib diisi</span>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="judul" class="text-xs font-semibold text-ink">
                                Judul Laporan <span class="text-danger">*</span>
                            </label>
                            <span id="judulCount" class="font-mono text-[11px] text-ink-muted tabular-nums">0 karakter</span>
                        </div>
                        <input
                            id="judul"
                            name="judul"
                            type="text"
                            value="{{ old('judul') }}"
                            placeholder="Contoh: Jalan berlubang di depan Balai RT 03"
                            required
                            class="h-10 w-full rounded-full border border-primary/15 bg-white px-4 text-sm text-ink placeholder:text-ink-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                        />
                        @error('judul')
                            <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="kategori_id" class="block text-xs font-semibold text-ink mb-1.5">
                            Kategori Masalah <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="kategori_id"
                                name="kategori_id"
                                required
                                class="h-10 w-full appearance-none rounded-full border border-primary/15 bg-white pl-4 pr-10 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                                <option value="">Pilih kategori…</option>
                                @foreach ($kategoriList as $kategori)
                                    <option
                                        value="{{ $kategori->id }}"
                                        data-prioritas="{{ $kategori->prioritasBawaan()->label() }}"
                                        @selected((string) old('kategori_id') === (string) $kategori->id)
                                    >
                                        {{ $kategori->nama }} (Prioritas {{ $kategori->prioritasBawaan()->label() }})
                                    </option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted"></i>
                        </div>
                        @error('kategori_id')
                            <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="deskripsi" class="text-xs font-semibold text-ink">
                                Deskripsi Kejadian <span class="text-danger">*</span>
                            </label>
                            <span id="deskripsiCount" class="font-mono text-[11px] text-ink-muted tabular-nums">0 karakter</span>
                        </div>
                        <textarea
                            id="deskripsi"
                            name="deskripsi"
                            rows="4"
                            placeholder="Ceritakan kondisi masalah dan patokan lokasi..."
                            required
                            class="w-full resize-none rounded-2xl border border-primary/15 bg-white px-4 py-3 text-sm leading-relaxed text-ink placeholder:text-ink-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                        >{{ old('deskripsi') }}</textarea>
                        @error('deskripsi')
                            <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </section>

                {{-- 2. Foto Bukti (Tombol Galeri & Kamera 2-Side di Mobile) --}}
                <section id="section-foto" class="rounded-2xl bg-white/95 shadow-soft ring-1 ring-black/[0.04] p-4 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-primary/[0.06]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-primary text-white text-xs font-bold flex items-center justify-center">2</span>
                            <h2 class="font-heading text-sm sm:text-base font-bold text-ink">Foto Bukti</h2>
                        </div>
                        <span class="rounded-full bg-primary-light px-2.5 py-0.5 text-[11px] font-bold text-primary tabular-nums">
                            <span id="photoCount">0</span>/5 foto
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                        <button
                            type="button"
                            onclick="document.getElementById('galleryInput').click()"
                            class="rounded-2xl bg-primary-softer/70 ring-1 ring-primary/15 px-3.5 py-3 text-left flex items-center gap-2.5 hover:bg-primary-light/60 active:scale-[0.98] transition cursor-pointer"
                        >
                            <span class="w-9 h-9 rounded-xl bg-white text-primary ring-1 ring-primary/10 flex items-center justify-center shrink-0">
                                <i data-lucide="image-plus" class="h-4 w-4"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="font-heading text-xs sm:text-sm font-bold text-ink truncate">Galeri</p>
                                <p class="text-[10.5px] text-ink-soft truncate">Pilih foto HP</p>
                            </div>
                        </button>

                        <button
                            type="button"
                            onclick="openCamera()"
                            class="rounded-2xl bg-gradient-to-br from-primary-mid to-primary-dark text-white px-3.5 py-3 text-left flex items-center gap-2.5 shadow-green hover:brightness-105 active:scale-[0.98] transition cursor-pointer"
                        >
                            <span class="w-9 h-9 rounded-xl bg-white/15 ring-1 ring-white/20 flex items-center justify-center shrink-0">
                                <i data-lucide="camera" class="h-4 w-4 text-white"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="font-heading text-xs sm:text-sm font-bold truncate">Kamera</p>
                                <p class="text-[10.5px] text-white/75 truncate">Ambil langsung</p>
                            </div>
                        </button>
                    </div>

                    <input type="file" id="galleryInput" name="foto[]" accept="image/jpeg,image/png" multiple class="hidden" />
                    <div id="photoGrid" class="grid grid-cols-3 gap-2.5 sm:grid-cols-5"></div>

                    @error('foto')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                    @error('foto.*')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </section>
            </div>

            {{-- Kolom Kanan (5 cols): Lokasi Peta & RT --}}
            <div class="lg:col-span-5 space-y-4 sm:space-y-5">
                <section id="section-lokasi" class="rounded-2xl bg-white/95 shadow-soft ring-1 ring-black/[0.04] p-4 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2 pb-3 border-b border-primary/[0.06]">
                        <div class="flex items-center gap-2.5">
                            <span class="w-7 h-7 rounded-xl bg-primary text-white text-xs font-bold flex items-center justify-center">3</span>
                            <h2 class="font-heading text-sm sm:text-base font-bold text-ink">Lokasi Kejadian</h2>
                        </div>
                        <button
                            type="button"
                            id="sigap-btn-gps"
                            class="inline-flex h-8 items-center gap-1.5 rounded-full bg-primary-light/70 px-3 text-xs font-semibold text-primary ring-1 ring-primary/15 hover:bg-primary-light transition cursor-pointer"
                        >
                            <i data-lucide="locate-fixed" class="h-3.5 w-3.5"></i>
                            GPS Saya
                        </button>
                    </div>

                    <div class="overflow-hidden rounded-2xl ring-1 ring-primary/[0.08]">
                        <div id="sigap-laporan-picker-map" class="h-[240px] w-full sm:h-[260px]"></div>
                    </div>

                    <div class="flex items-center gap-2 rounded-full bg-primary-softer px-3.5 py-2 ring-1 ring-primary/[0.06]">
                        <i data-lucide="map-pin" class="h-3.5 w-3.5 shrink-0 text-primary"></i>
                        <span id="coordsDisplay" class="font-mono text-[11px] text-ink-soft truncate">Ketuk peta untuk menandai titik lokasi</span>
                    </div>

                    <input type="hidden" id="latitude" name="latitude" value="{{ old('latitude') }}" required />
                    <input type="hidden" id="longitude" name="longitude" value="{{ old('longitude') }}" required />

                    <div>
                        <label for="rt_id" class="block text-xs font-semibold text-ink mb-1.5">
                            Wilayah RT Tujuan <span class="text-danger">*</span>
                        </label>
                        <div class="relative">
                            <select
                                id="rt_id"
                                name="rt_id"
                                required
                                class="h-10 w-full appearance-none rounded-full border border-primary/15 bg-white pl-4 pr-10 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                            >
                                <option value="">Pilih RT…</option>
                                @foreach ($rtList as $rt)
                                    <option value="{{ $rt->id }}" @selected((string) old('rt_id', $defaultRtId ?? auth()->user()?->warga?->rt_id ?? auth()->user()?->rt_id) === (string) $rt->id)>{{ $rt->nama }}</option>
                                @endforeach
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-muted"></i>
                        </div>
                        @error('rt_id')
                            <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="alamat_lokasi" class="text-xs font-semibold text-ink">
                                Patokan / Alamat <span class="text-ink-muted font-normal">(opsional)</span>
                            </label>
                            <button
                                type="button"
                                id="sigap-btn-alamat-peta"
                                class="text-[11px] font-semibold text-primary hover:underline cursor-pointer"
                            >
                                Isi dari Peta
                            </button>
                        </div>
                        <input
                            id="alamat_lokasi"
                            name="alamat_lokasi"
                            type="text"
                            value="{{ old('alamat_lokasi') }}"
                            placeholder="Nama jalan, gang, atau patokan sekitar"
                            class="h-10 w-full rounded-full border border-primary/15 bg-white px-4 text-sm text-ink placeholder:text-ink-muted focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                        />
                    </div>

                    {{-- Tombol Aksi Kirim Laporan (Selalu Tampil di Mobile & Desktop) --}}
                    <div class="flex items-center gap-2.5 pt-3 border-t border-primary/[0.06]">
                        <x-button :href="route('masyarakat.laporan-saya.index')" :navigate="true" variant="outline" size="md">
                            Batal
                        </x-button>
                        <button
                            type="submit"
                            id="submitBtn"
                            class="flex-1 h-11 px-5 rounded-full bg-gradient-to-r from-primary to-primary-mid text-white text-sm font-semibold shadow-green hover:opacity-95 active:scale-[0.98] transition cursor-pointer inline-flex items-center justify-center gap-2"
                        >
                            <span id="submitLabel">Kirim Laporan</span>
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </button>
                    </div>
                </section>
            </div>
        </div>
    </form>

    {{-- CAMERA MODAL --}}
    <div id="cameraModal" class="fixed inset-0 z-[100] hidden bg-black">
        <div class="relative flex h-full w-full flex-col">

            <div class="absolute inset-x-0 top-0 z-10 flex items-center justify-between bg-gradient-to-b from-black/70 to-transparent px-4 py-3 backdrop-blur-sm">
                <button
                    type="button"
                    onclick="closeCamera()"
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25"
                    aria-label="Tutup kamera"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
                <div class="text-center">
                    <p class="text-[13px] font-semibold text-white">Ambil Foto Bukti</p>
                    <p id="cameraCounter" class="text-[10.5px] text-white/70">0/5 foto</p>
                </div>
                <button
                    type="button"
                    onclick="switchCamera()"
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25"
                    aria-label="Ganti kamera"
                >
                    <i data-lucide="camera" class="h-5 w-5"></i>
                </button>
            </div>

            <video id="cameraVideo" autoplay playsinline muted class="h-full w-full bg-black object-cover"></video>

            <div id="cameraError" class="hidden absolute inset-0 flex-col items-center justify-center gap-3 bg-black/95 p-6 text-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-full bg-danger/20 ring-1 ring-danger/30">
                    <i data-lucide="camera-off" class="h-6 w-6 text-danger"></i>
                </div>
                <p id="cameraErrorText" class="max-w-xs text-[13px] leading-relaxed text-white/90">
                    Kamera tidak dapat diakses.
                </p>
                <button
                    type="button"
                    onclick="closeCamera()"
                    class="mt-2 rounded-full bg-white/15 px-5 py-2 text-[12.5px] font-semibold text-white backdrop-blur ring-1 ring-white/20"
                >
                    Kembali
                </button>
            </div>

            <div class="absolute inset-x-0 bottom-0 z-10 flex flex-col items-center gap-3 bg-gradient-to-t from-black/80 via-black/40 to-transparent px-4 pb-8 pt-16 backdrop-blur-sm">
                <p class="text-[11.5px] text-white/70">Ketuk tombol untuk mengambil foto</p>
                <button
                    type="button"
                    onclick="capturePhoto()"
                    class="flex h-[72px] w-[72px] items-center justify-center rounded-full border-4 border-white/90 bg-white/20 backdrop-blur transition active:scale-95"
                    aria-label="Ambil foto"
                >
                    <span class="block h-[56px] w-[56px] rounded-full bg-white shadow-md"></span>
                </button>
            </div>

        </div>
    </div>

    {{-- LIGHTBOX --}}
    <div id="lightbox" class="fixed inset-0 z-[110] hidden bg-black/95 backdrop-blur-sm">
        <div class="flex h-full flex-col">
            <div class="flex items-center justify-between px-4 py-3">
                <button
                    type="button"
                    onclick="closeLightbox()"
                    class="flex h-10 w-10 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25"
                    aria-label="Tutup"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
                <button
                    type="button"
                    onclick="deleteCurrentPhoto()"
                    class="flex h-10 items-center gap-1.5 rounded-full bg-danger/20 px-4 text-[12.5px] font-semibold text-danger backdrop-blur ring-1 ring-danger/30 transition hover:bg-danger/30"
                >
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                    Hapus
                </button>
            </div>
            <div class="flex flex-1 items-center justify-center p-4">
                <img id="lightboxImage" src="" alt="Preview foto" class="max-h-full max-w-full rounded-2xl object-contain shadow-lift" />
            </div>
        </div>
    </div>

    {{-- TOAST --}}
    <div id="toast" class="pointer-events-none fixed bottom-24 left-1/2 z-[120] hidden -translate-x-1/2 rounded-full bg-ink px-5 py-2.5 text-[13px] font-semibold text-white shadow-lift">
        <span id="toastMsg"></span>
    </div>

@endsection

@push('scripts')
    <x-gis-boundaries />
    <script>
        if (window.lucide) window.lucide.createIcons();

        // ==================== STATE ====================
        const state = {
            photos: [],
            lat: null,
            lng: null,
            cameraStream: null,
            facingMode: 'environment',
            previewPhotoId: null,
            lokasiValid: true,
        };
        const MAX_PHOTOS = 5;

        // ==================== INPUT COUNTERS ====================
        const syncCounters = () => {
            const judulInput = document.getElementById('judul');
            const deskripsiInput = document.getElementById('deskripsi');
            if (judulInput) {
                document.getElementById('judulCount').textContent = `${judulInput.value.length} karakter`;
            }
            if (deskripsiInput) {
                document.getElementById('deskripsiCount').textContent = `${deskripsiInput.value.length} karakter`;
            }
        };

        document.getElementById('judul').addEventListener('input', () => {
            syncCounters();
            updateProgress();
        });

        document.getElementById('deskripsi').addEventListener('input', () => {
            syncCounters();
            updateProgress();
        });

        document.getElementById('kategori_id').addEventListener('change', updateProgress);
        document.getElementById('rt_id').addEventListener('change', updateProgress);

        // ==================== PROGRESS ====================
        function updateProgress() {
            const judul = document.getElementById('judul').value.trim();
            const kategori = document.getElementById('kategori_id').value;
            const deskripsi = document.getElementById('deskripsi').value.trim();
            const detailDone = judul.length > 0 && kategori && deskripsi.length > 0;

            const fotoDone = state.photos.length > 0;
            const lokasiDone = state.lat && state.lng && document.getElementById('rt_id').value;

            const total = 3;
            const done = [detailDone, fotoDone, lokasiDone].filter(Boolean).length;
            const percent = Math.round((done / total) * 100);

            document.getElementById('progressBar').style.width = `${percent}%`;
        }

        // ==================== PHOTO GRID ====================
        function renderPhotoGrid() {
            document.getElementById('photoCount').textContent = state.photos.length;

            const grid = document.getElementById('photoGrid');
            const slots = [];

            for (let i = 0; i < MAX_PHOTOS; i++) {
                if (state.photos[i]) {
                    const photo = state.photos[i];
                    slots.push(`
                        <div class="group relative aspect-square overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
                            <img
                                src="${photo.dataUrl}"
                                alt="Foto ${i + 1}"
                                class="h-full w-full cursor-zoom-in object-cover transition group-hover:scale-105"
                                onclick="openLightbox(${photo.id})"
                            />
                            <button
                                type="button"
                                onclick="event.stopPropagation(); removePhoto(${photo.id})"
                                class="absolute right-1.5 top-1.5 flex h-7 w-7 items-center justify-center rounded-full bg-white/95 text-ink shadow-soft ring-1 ring-primary/[0.06] backdrop-blur transition hover:bg-danger hover:text-white"
                                aria-label="Hapus foto"
                            >
                                <i data-lucide="x" class="h-3.5 w-3.5"></i>
                            </button>
                            <span class="absolute bottom-1.5 left-1.5 rounded-full bg-white/95 px-2 py-0.5 text-[9.5px] font-bold text-primary shadow-soft ring-1 ring-primary/[0.06] backdrop-blur">
                                ${i + 1}
                            </span>
                        </div>
                    `);
                } else if (i === state.photos.length) {
                    slots.push(`
                        <button
                            type="button"
                            onclick="openCamera()"
                            class="flex aspect-square items-center justify-center rounded-2xl border-2 border-dashed border-primary/20 bg-primary-softer/40 transition hover:border-primary/40 hover:bg-primary-light/40"
                            aria-label="Tambah foto"
                        >
                            <i data-lucide="plus" class="h-5 w-5 text-primary"></i>
                        </button>
                    `);
                } else {
                    slots.push(`<div class="aspect-square rounded-2xl border-2 border-dashed border-primary/[0.08] bg-primary-softer/20"></div>`);
                }
            }

            grid.innerHTML = slots.join('');
            lucide.createIcons();
            updateProgress();
        }

        // ==================== GALLERY ====================
        document.getElementById('galleryInput').addEventListener('change', async (e) => {
            const files = Array.from(e.target.files || []);
            for (const file of files) {
                if (state.photos.length >= MAX_PHOTOS) {
                    showToast(`Maksimal ${MAX_PHOTOS} foto`);
                    break;
                }
                if (!file.type.startsWith('image/')) continue;
                try {
                    const dataUrl = await compressImage(file);
                    state.photos.push({ id: Date.now() + Math.random(), dataUrl });
                } catch (err) {
                    showToast('Gagal memproses foto');
                }
            }
            renderPhotoGrid();
            e.target.value = '';
        });

        function compressImage(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (ev) => {
                    const img = new Image();
                    img.onload = () => {
                        const maxDim = 1200;
                        let { width, height } = img;
                        if (width > maxDim || height > maxDim) {
                            const scale = Math.min(maxDim / width, maxDim / height);
                            width = Math.round(width * scale);
                            height = Math.round(height * scale);
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = width;
                        canvas.height = height;
                        canvas.getContext('2d').drawImage(img, 0, 0, width, height);
                        resolve(canvas.toDataURL('image/jpeg', 0.82));
                    };
                    img.onerror = reject;
                    img.src = ev.target.result;
                };
                reader.onerror = reject;
                reader.readAsDataURL(file);
            });
        }

        function removePhoto(id) {
            state.photos = state.photos.filter(p => p.id !== id);
            renderPhotoGrid();
            closeLightbox();
            showToast('Foto dihapus');
        }

        // ==================== CAMERA ====================
        async function openCamera() {
            if (state.photos.length >= MAX_PHOTOS) {
                showToast(`Maksimal ${MAX_PHOTOS} foto`);
                return;
            }

            const modal = document.getElementById('cameraModal');
            const video = document.getElementById('cameraVideo');
            const errorBox = document.getElementById('cameraError');
            const errorText = document.getElementById('cameraErrorText');

            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            errorBox.classList.add('hidden');
            errorBox.classList.remove('flex');
            lucide.createIcons();

            if (!navigator.mediaDevices?.getUserMedia) {
                errorBox.classList.remove('hidden');
                errorBox.classList.add('flex');
                errorText.textContent = 'Browser tidak mendukung akses kamera. Gunakan tombol Galeri untuk upload foto.';
                return;
            }

            try {
                state.cameraStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: state.facingMode },
                        width: { ideal: 1920 },
                        height: { ideal: 1080 },
                    },
                    audio: false,
                });
                video.srcObject = state.cameraStream;
                await video.play();
            } catch (err) {
                console.warn('Camera error:', err);
                errorBox.classList.remove('hidden');
                errorBox.classList.add('flex');
                if (err.name === 'NotAllowedError' || err.name === 'SecurityError') {
                    errorText.textContent = 'Izin kamera ditolak. Aktifkan izin kamera di pengaturan browser, lalu coba lagi.';
                } else if (err.name === 'NotFoundError') {
                    errorText.textContent = 'Kamera tidak ditemukan di perangkat ini.';
                } else {
                    errorText.textContent = 'Kamera tidak dapat diakses. Gunakan tombol Galeri untuk upload foto.';
                }
            }
        }

        function closeCamera() {
            if (state.cameraStream) {
                state.cameraStream.getTracks().forEach(t => t.stop());
                state.cameraStream = null;
            }
            document.getElementById('cameraVideo').srcObject = null;
            document.getElementById('cameraModal').classList.add('hidden');
            document.body.style.overflow = '';
        }

        async function switchCamera() {
            state.facingMode = state.facingMode === 'environment' ? 'user' : 'environment';
            if (state.cameraStream) {
                state.cameraStream.getTracks().forEach(t => t.stop());
            }
            closeCamera();
            openCamera();
        }

        async function capturePhoto() {
            if (state.photos.length >= MAX_PHOTOS) {
                showToast(`Maksimal ${MAX_PHOTOS} foto`);
                return;
            }

            const video = document.getElementById('cameraVideo');
            if (!video.videoWidth) return;

            const maxDim = 1200;
            let { videoWidth: width, videoHeight: height } = video;
            if (width > maxDim || height > maxDim) {
                const scale = Math.min(maxDim / width, maxDim / height);
                width = Math.round(width * scale);
                height = Math.round(height * scale);
            }

            const canvas = document.createElement('canvas');
            canvas.width = width;
            canvas.height = height;
            canvas.getContext('2d').drawImage(video, 0, 0, width, height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.82);

            state.photos.push({ id: Date.now() + Math.random(), dataUrl });
            renderPhotoGrid();

            const flash = document.createElement('div');
            flash.style.cssText = 'position:fixed;inset:0;background:white;opacity:0.9;z-index:200;pointer-events:none;transition:opacity 0.25s';
            document.body.appendChild(flash);
            requestAnimationFrame(() => { flash.style.opacity = '0'; });
            setTimeout(() => flash.remove(), 300);

            closeCamera();
            showToast(`Foto diambil (${state.photos.length}/${MAX_PHOTOS})`);
        }

        // ==================== LIGHTBOX ====================
        function openLightbox(id) {
            const photo = state.photos.find(p => p.id === id);
            if (!photo) return;
            state.previewPhotoId = id;
            document.getElementById('lightboxImage').src = photo.dataUrl;
            document.getElementById('lightbox').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
        }

        function closeLightbox() {
            document.getElementById('lightbox').classList.add('hidden');
            document.body.style.overflow = '';
            state.previewPhotoId = null;
        }

        function deleteCurrentPhoto() {
            if (state.previewPhotoId) {
                removePhoto(state.previewPhotoId);
            }
        }

        // ==================== MAP ====================
        let map, marker, gisOverlay;

        function initMap() {
            const pickerEl = document.getElementById('sigap-laporan-picker-map');
            if (!pickerEl || typeof L === 'undefined') return;
            if (map && pickerEl.contains(map.getContainer())) return;
            if (map) {
                map.remove();
                map = null;
                marker = null;
            }

            const defaultLat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
            const defaultLng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};

            map = L.map(pickerEl, { zoomControl: true }).setView([defaultLat, defaultLng], 15);

            window.SigapMap?.addBaseLayer(map);

            const rtSelect = document.getElementById('rt_id');
            gisOverlay = window.SigapGisBoundaries?.render(map, {
                highlightRtId: rtSelect?.value || null,
                interactive: false,
                fitIfEmpty: true,
            });

            if (rtSelect && !rtSelect.dataset.gisBound) {
                rtSelect.dataset.gisBound = '1';
                rtSelect.addEventListener('change', (e) => {
                    gisOverlay?.highlightRt(e.target.value, !marker);
                    updateProgress();
                });
            }

            map.on('click', (e) => {
                setMarker(e.latlng.lat, e.latlng.lng);
            });

            setTimeout(() => map.invalidateSize(), 200);
        }

        function setMarker(lat, lng) {
            const customIcon = L.divIcon({
                className: 'custom-marker',
                html: '<div class="sigap-pin"></div>',
                iconSize: [28, 28],
                iconAnchor: [14, 28],
            });

            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], { draggable: true, icon: customIcon }).addTo(map);
                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    updateCoords(pos.lat, pos.lng);
                });
            }
            map.setView([lat, lng], Math.max(map.getZoom(), 17));
            updateCoords(lat, lng);

            const matchedRt = gisOverlay?.findRtAt(lat, lng);
            if (matchedRt) {
                const rtSelect = document.getElementById('rt_id');
                if (rtSelect && String(rtSelect.value) !== String(matchedRt.id)) {
                    rtSelect.value = String(matchedRt.id);
                    showToast(`Lokasi terdeteksi di ${matchedRt.nama}`);
                }
                gisOverlay?.highlightRt(matchedRt.id, false);
                updateProgress();
            }
        }

        function updateCoords(lat, lng) {
            state.lat = lat;
            state.lng = lng;
            document.getElementById('coordsDisplay').textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
            document.getElementById('coordsDisplay').classList.remove('text-ink-soft');
            document.getElementById('coordsDisplay').classList.add('text-primary', 'font-semibold');
            document.getElementById('latitude').value = lat.toFixed(7);
            document.getElementById('longitude').value = lng.toFixed(7);
            window.__sigapLokasiValid = true;
            updateProgress();
        }

        function detectLocation() {
            if (!navigator.geolocation) {
                showToast('GPS tidak didukung browser');
                return;
            }
            showToast('Mendeteksi lokasi…');
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    setMarker(pos.coords.latitude, pos.coords.longitude);
                    showToast('Lokasi terdeteksi');
                },
                (err) => {
                    const msg = err.code === 1
                        ? 'Izin lokasi ditolak. Aktifkan GPS di browser.'
                        : 'Gagal mendeteksi lokasi. Klik peta manual.';
                    showToast(msg);
                },
                { enableHighAccuracy: true, timeout: 12000 }
            );
        }

        // ==================== VALIDATION & SUBMIT ====================
        function validate() {
            const judul = document.getElementById('judul').value.trim();
            const kategori = document.getElementById('kategori_id').value;
            const deskripsi = document.getElementById('deskripsi').value.trim();
            const rt = document.getElementById('rt_id').value;

            if (!judul) return { ok: false, msg: 'Judul laporan wajib diisi' };
            if (!kategori) return { ok: false, msg: 'Pilih kategori masalah' };
            if (!deskripsi) return { ok: false, msg: 'Deskripsi masalah wajib diisi' };
            if (state.photos.length === 0) return { ok: false, msg: 'Tambahkan minimal 1 foto bukti' };
            if (!state.lat || !state.lng) return { ok: false, msg: 'Tandai lokasi kejadian di peta' };
            if (!rt) return { ok: false, msg: 'Pilih RT/RW tujuan' };
            if (window.__sigapLokasiValid === false) return { ok: false, msg: 'Lokasi harus berada di dalam batas RT yang ditentukan' };
            return { ok: true };
        }

        document.getElementById('sigap-laporan-form').addEventListener('submit', function(e) {
            const result = validate();
            const alertBox = document.getElementById('validationAlert');
            const alertText = document.getElementById('validationText');

            if (!result.ok) {
                e.preventDefault();
                alertText.textContent = result.msg;
                alertBox.classList.remove('hidden');
                alertBox.classList.add('flex');
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return;
            }

            alertBox.classList.add('hidden');
            alertBox.classList.remove('flex');

            // Konversi data URL ke File secara sinkron agar seluruh foto pasti ikut terkirim saat form submit
            const fotoInput = document.querySelector('input[name="foto[]"]');
            const dataTransfer = new DataTransfer();
            state.photos.forEach((photo, index) => {
                const parts = String(photo.dataUrl || '').split(',');
                if (parts.length < 2) return;
                const mimeMatch = parts[0].match(/:(.*?);/);
                const mime = mimeMatch ? mimeMatch[1] : 'image/jpeg';
                const byteString = atob(parts[1]);
                const ab = new ArrayBuffer(byteString.length);
                const ia = new Uint8Array(ab);
                for (let i = 0; i < byteString.length; i++) {
                    ia[i] = byteString.charCodeAt(i);
                }
                const blob = new Blob([ab], { type: mime });
                dataTransfer.items.add(new File([blob], `foto_${index + 1}.jpg`, { type: mime }));
            });
            fotoInput.files = dataTransfer.files;

            ['submitBtn', 'submitBtnDesktop'].forEach((id) => {
                const b = document.getElementById(id);
                if (b) {
                    b.disabled = true;
                    b.innerHTML = '<i data-lucide="loader-2" class="h-4 w-4 animate-spin"></i><span>Mengirim…</span>';
                }
            });
            if (window.lucide) window.lucide.createIcons();
        });

        // ==================== DRAFT & TOAST ====================
        function saveDraft() {
            const draft = {
                judul: document.getElementById('judul').value,
                kategori: document.getElementById('kategori_id').value,
                deskripsi: document.getElementById('deskripsi').value,
                rt: document.getElementById('rt_id').value,
                alamat: document.getElementById('alamat_lokasi').value,
                lat: state.lat,
                lng: state.lng,
                photosCount: state.photos.length,
            };
            localStorage.setItem('sigap_laporan_draft', JSON.stringify(draft));
            showToast('Draft tersimpan');
        }

        let toastTimer;
        function showToast(msg) {
            const t = document.getElementById('toast');
            document.getElementById('toastMsg').textContent = msg;
            t.classList.remove('hidden');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => t.classList.add('hidden'), 2200);
        }

        // ==================== AMBIL ALAMAT DARI PETA ====================
        const alamatPetaBtn = document.getElementById('sigap-btn-alamat-peta');
        if (alamatPetaBtn) {
            alamatPetaBtn.addEventListener('click', () => {
                const lat = parseFloat(document.getElementById('latitude').value);
                const lng = parseFloat(document.getElementById('longitude').value);
                const alamatInput = document.getElementById('alamat_lokasi');
                if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
                    alamatInput.dataset.userEdited = '';
                    // Reverse geocode via Nominatim dengan timeout cepat 3.5 detik agar tidak menggantung
                    const ctrl = typeof AbortController !== 'undefined' ? new AbortController() : null;
                    const timer = ctrl ? setTimeout(() => ctrl.abort(), 3500) : null;
                    fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`, {
                        headers: { 'Accept': 'application/json' },
                        signal: ctrl ? ctrl.signal : undefined,
                    })
                    .then(res => res.ok ? res.json() : null)
                    .then(data => {
                        if (timer) clearTimeout(timer);
                        if (data && data.display_name) {
                            alamatInput.value = data.display_name.slice(0, 255);
                            showToast('Alamat berhasil diambil dari peta');
                        } else {
                            showToast('Alamat tidak ditemukan');
                        }
                    })
                    .catch(() => {
                        if (timer) clearTimeout(timer);
                        showToast('Gagal mengambil alamat (koneksi lambat)');
                    });
                } else {
                    showToast('Silakan pilih lokasi di peta terlebih dahulu');
                }
            });
        }

        // ==================== INIT ====================
        const initCreateLaporan = () => {
            if (!document.getElementById('sigap-laporan-picker-map')) return;
            initMap();
            renderPhotoGrid();
            syncCounters();
            updateProgress();
            document.getElementById('sigap-btn-gps')?.addEventListener('click', detectLocation);
        };

        document.addEventListener('DOMContentLoaded', initCreateLaporan);
        document.addEventListener('livewire:navigated', initCreateLaporan);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                if (!document.getElementById('lightbox').classList.contains('hidden')) closeLightbox();
                else if (!document.getElementById('cameraModal').classList.contains('hidden')) closeCamera();
            }
        });

        window.addEventListener('beforeunload', () => {
            if (state.cameraStream) {
                state.cameraStream.getTracks().forEach(t => t.stop());
            }
        });
    </script>
@endpush
