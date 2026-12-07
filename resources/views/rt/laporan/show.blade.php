@extends('layouts.dashboard-rt')

@php
    use App\Enums\LaporanStatus;
    use Illuminate\Support\Facades\Storage;

    $canProgressOrFinish = ($laporan->status === LaporanStatus::DIVERIFIKASI_RT && $laporan->jalur_penanganan === 'mandiri')
        || $laporan->status === LaporanStatus::DALAM_PROSES
        || $laporan->status === LaporanStatus::DIINSTRUKSIKAN;

    $canForwardKades = $laporan->status === LaporanStatus::DIVERIFIKASI_RT && $laporan->jalur_penanganan === 'kades';
@endphp

@section('title', "Detail Laporan {$laporan->nomor_laporan} — Ketua RT")
@section('page-title', $laporan->nomor_laporan)
@section('page-subtitle', $laporan->judul)

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <div class="space-y-5 pb-16 md:pb-0" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('rt.laporan.index')" :navigate="true" variant="ghost" size="sm" icon="arrow-left" class="min-h-[44px]">
                Kembali ke Daftar Laporan
            </x-button>
            <div class="flex flex-wrap items-center gap-2">
                @if ($laporan->urgensi)
                    <x-badge :tone="$laporan->urgensi === 'tinggi' ? 'danger' : ($laporan->urgensi === 'sedang' ? 'warning' : 'neutral')">
                        Urgensi: {{ ucfirst($laporan->urgensi) }}
                    </x-badge>
                @endif
                <x-badge :status="$laporan->status" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kolom Kiri (60%): Detail Aduan + Foto + Timeline Progress & Audit --}}
            <div class="lg:col-span-7 space-y-5">
                <x-card title="{{ $laporan->judul }}" subtitle="Dilaporkan {{ $laporan->created_at?->format('d M Y H:i') }} · Kategori {{ $laporan->kategori?->nama ?? '-' }}">
                    <div class="space-y-4 text-sm">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-2xl bg-primary-softer/60">
                            <div>
                                <p class="text-[10.5px] uppercase font-bold tracking-[0.06em] text-primary/60">Pelapor</p>
                                <p class="font-semibold text-ink mt-0.5">{{ $laporan->user?->name ?? '-' }}</p>
                                <p class="text-xs font-mono text-ink-soft">NIK: {{ $laporan->user?->warga?->masked_nik ?? 'Belum terhubung' }}</p>
                            </div>
                            <div>
                                <p class="text-[10.5px] uppercase font-bold tracking-[0.06em] text-primary/60">Lokasi &amp; Jalur</p>
                                <p class="font-semibold text-ink mt-0.5">{{ $laporan->alamat_lokasi ?? ($laporan->rt?->nama ?? '-') }}</p>
                                <p class="text-xs text-ink-soft">Jalur: {{ $laporan->jalur_penanganan ? ucfirst($laporan->jalur_penanganan) : 'Belum ditentukan' }}</p>
                            </div>
                        </div>

                        <div>
                            <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-primary/60 mb-1">Deskripsi Aduan Warga</p>
                            <p class="text-ink leading-relaxed whitespace-pre-line">{{ $laporan->deskripsi }}</p>
                        </div>

                        @if ($laporan->catatan_rt)
                            <div class="p-3.5 rounded-2xl bg-primary-light/60 ring-1 ring-primary/15 text-xs space-y-1">
                                <p class="font-bold text-primary uppercase tracking-[0.06em]">Catatan Verifikasi RT</p>
                                <p class="text-ink">{{ $laporan->catatan_rt }}</p>
                            </div>
                        @endif

                        @if ($laporan->rekomendasi_kades)
                            <div class="p-3.5 rounded-2xl bg-secondary/20 ring-1 ring-primary/15 text-xs space-y-1">
                                <p class="font-bold text-primary-dark uppercase tracking-[0.06em]">Rekomendasi ke Kepala Desa</p>
                                <p class="text-ink whitespace-pre-line">{{ $laporan->rekomendasi_kades }}</p>
                            </div>
                        @endif

                        @if ($laporan->foto)
                            <div>
                                <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-primary/60 mb-1.5">Foto Awal Warga</p>
                                <img src="{{ Storage::disk('public')->url($laporan->foto) }}" alt="Foto Aduan {{ $laporan->nomor_laporan }}" class="rounded-2xl max-h-72 object-cover ring-1 ring-primary/[0.08]">
                            </div>
                        @endif

                        @if (is_array($laporan->foto_verifikasi) && count($laporan->foto_verifikasi) > 0)
                            <div>
                                <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-primary/60 mb-1.5">Dokumentasi Cek Lapangan RT</p>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    @foreach ($laporan->foto_verifikasi as $path)
                                        <img src="{{ Storage::disk('public')->url($path) }}" alt="Foto Verifikasi RT" class="rounded-xl h-28 w-full object-cover ring-1 ring-primary/[0.08]">
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($laporan->foto_sebelum || $laporan->foto_sesudah)
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @if ($laporan->foto_sebelum)
                                    <div>
                                        <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-ink-soft mb-1">Foto Sebelum</p>
                                        <img src="{{ Storage::disk('public')->url($laporan->foto_sebelum) }}" alt="Foto Sebelum" class="rounded-xl h-40 w-full object-cover ring-1 ring-primary/[0.08]">
                                    </div>
                                @endif
                                @if ($laporan->foto_sesudah)
                                    <div>
                                        <p class="text-[10.5px] uppercase font-bold tracking-[0.08em] text-primary mb-1">Foto Sesudah Selesai</p>
                                        <img src="{{ Storage::disk('public')->url($laporan->foto_sesudah) }}" alt="Foto Sesudah" class="rounded-xl h-40 w-full object-cover ring-1 ring-primary/[0.08]">
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- Timeline Penanganan RT & Audit Trail --}}
                <x-card title="Timeline Penanganan &amp; Audit" subtitle="Riwayat progres pekerjaan dan aktivitas tercatat">
                    <div class="space-y-3 text-xs">
                        @forelse ($laporan->progress as $prog)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-primary">{{ $prog->user?->name ?? 'Ketua RT' }}</span>
                                    <span class="font-mono text-ink-muted">{{ $prog->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <p class="text-ink leading-relaxed">{{ $prog->catatan }}</p>
                                @if (is_array($prog->foto) && count($prog->foto) > 0)
                                    <div class="flex flex-wrap gap-2 pt-1">
                                        @foreach ($prog->foto as $fPath)
                                            <img src="{{ Storage::disk('public')->url($fPath) }}" alt="Bukti Progres" class="h-16 w-24 rounded-lg object-cover ring-1 ring-primary/[0.08]">
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-ink-soft">Belum ada catatan progres pengerjaan tambahan.</p>
                        @endforelse

                        @foreach ($logs as $log)
                            <div class="p-3 rounded-xl bg-white ring-1 ring-primary/[0.06] flex items-center justify-between gap-2">
                                <span class="text-ink font-medium">{{ $log->description }}</span>
                                <span class="font-mono text-ink-muted shrink-0">{{ $log->created_at?->format('d M Y H:i') }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            {{-- Kolom Kanan (40%): Peta Leaflet + Panel Aksi RT --}}
            <div class="lg:col-span-5 space-y-5" id="panel-aksi-rt">
                <x-card title="Titik Lokasi GIS" subtitle="Koordinat: {{ $laporan->latitude }}, {{ $laporan->longitude }}">
                    <div id="rt-detail-map" class="w-full h-[300px] md:h-[400px] lg:h-[280px] rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
                </x-card>

                @if ($laporan->status === LaporanStatus::BARU)
                    <x-card title="Verifikasi Lapangan RT" subtitle="Cek kondisi lapangan, unggah foto bukti, lalu tentukan jalur penanganan">
                        <form method="POST" action="{{ route('rt.laporan.verifikasi', $laporan) }}" enctype="multipart/form-data" class="space-y-4 pb-5 border-b border-primary/[0.08]">
                            @csrf
                            <div>
                                <label for="jalur_penanganan" class="block text-xs font-semibold text-ink mb-1.5">Jalur Penanganan <span class="text-danger">*</span></label>
                                <select id="jalur_penanganan" name="jalur_penanganan" required class="w-full min-h-[44px] px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-base sm:text-sm text-ink">
                                    <option value="mandiri" @selected(old('jalur_penanganan', 'mandiri') === 'mandiri')>Tangani Mandiri di Tingkat RT</option>
                                    <option value="kades" @selected(old('jalur_penanganan') === 'kades')>Ajukan ke Kepala Desa (Butuh Kebijakan/Anggaran Desa)</option>
                                </select>
                                @error('jalur_penanganan') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="foto_verifikasi" class="block text-xs font-semibold text-ink mb-1.5">Foto Hasil Cek Lapangan (1–3 foto) <span class="text-danger">*</span></label>
                                <input id="foto_verifikasi" type="file" name="foto_verifikasi[]" multiple accept="image/png,image/jpeg,image/webp" required class="block w-full min-h-[44px] text-sm text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                @error('foto_verifikasi') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                @error('foto_verifikasi.*') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <x-textarea label="Catatan Verifikasi Lapangan (min. 20 karakter)" name="catatan_rt" rows="3" class="text-base sm:text-sm" placeholder="Jelaskan kondisi aktual yang ditemukan saat pengecekan di lokasi..." required />

                            <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full min-h-[44px]">
                                Setujui &amp; Verifikasi Laporan
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('rt.laporan.tolak', $laporan) }}" class="space-y-3 pt-4">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-danger">Tolak Laporan</p>
                            <x-textarea label="Alasan Penolakan (min. 20 karakter)" name="catatan_rt" rows="2" class="text-base sm:text-sm" placeholder="Sampaikan alasan penolakan yang jelas kepada pelapor..." required />
                            <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full min-h-[44px]">
                                Tolak Laporan
                            </x-button>
                        </form>
                    </x-card>
                @elseif ($canProgressOrFinish)
                    <x-card title="Penanganan Mandiri RT" subtitle="Catat perkembangan pengerjaan atau tandai selesai beserta foto sebelum &amp; sesudah">
                        <form method="POST" action="{{ route('rt.laporan.progress', $laporan) }}" enctype="multipart/form-data" class="space-y-3.5 pb-5 border-b border-primary/[0.08]">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-primary">Update Progres Lapangan</p>
                            <x-textarea label="Catatan Progres (min. 10 karakter)" name="catatan" rows="2" class="text-base sm:text-sm" placeholder="Contoh: Penggantian pipa selesai 60%, tinggal pengecoran ulang..." required />
                            <div>
                                <label for="foto_progress" class="block text-xs font-semibold text-ink mb-1">Foto Dokumentasi (Opsional, maks. 3)</label>
                                <input id="foto_progress" type="file" name="foto[]" multiple accept="image/png,image/jpeg,image/webp" class="block w-full text-sm text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                            </div>
                            <x-button type="submit" variant="secondary" size="md" icon="refresh-cw" class="w-full min-h-[44px]">
                                Simpan Progres
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('rt.laporan.selesai', $laporan) }}" enctype="multipart/form-data" class="space-y-3.5 pt-4">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-primary-dark">Tandai Selesai Penanganan</p>
                            <div>
                                <label for="foto_sebelum" class="block text-xs font-semibold text-ink mb-1">Foto Sebelum Penanganan <span class="text-danger">*</span></label>
                                <input id="foto_sebelum" type="file" name="foto_sebelum" accept="image/png,image/jpeg,image/webp" required class="block w-full text-sm text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                @error('foto_sebelum') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="foto_sesudah" class="block text-xs font-semibold text-ink mb-1">Foto Sesudah Selesai <span class="text-danger">*</span></label>
                                <input id="foto_sesudah" type="file" name="foto_sesudah" accept="image/png,image/jpeg,image/webp" required class="block w-full text-sm text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                @error('foto_sesudah') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>
                            <x-textarea label="Catatan Penyelesaian (Opsional)" name="catatan_penyelesaian" rows="2" class="text-base sm:text-sm" placeholder="Ringkasan hasil pekerjaan di lapangan..." />
                            <label class="inline-flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                                <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 rounded border-primary/30 text-primary">
                                <span>Saya memastikan pekerjaan di lokasi telah selesai dengan baik.</span>
                            </label>
                            <x-button type="submit" variant="primary" size="md" icon="check-circle-2" class="w-full min-h-[44px]">
                                Tandai Selesai RT
                            </x-button>
                        </form>
                    </x-card>
                @elseif ($canForwardKades)
                    <x-card title="Ajukan ke Kepala Desa" subtitle="Laporan telah diverifikasi jalur Kades; kirim rekomendasi resmi &amp; tingkat urgensi">
                        <form method="POST" action="{{ route('rt.laporan.ajukan-kades', $laporan) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div>
                                <label for="urgensi" class="block text-xs font-semibold text-ink mb-1.5">Tingkat Urgensi <span class="text-danger">*</span></label>
                                <select id="urgensi" name="urgensi" required class="w-full min-h-[44px] px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-base sm:text-sm text-ink">
                                    <option value="sedang" @selected(old('urgensi', 'sedang') === 'sedang')>Sedang</option>
                                    <option value="tinggi" @selected(old('urgensi') === 'tinggi')>Tinggi (Prioritas)</option>
                                    <option value="rendah" @selected(old('urgensi') === 'rendah')>Rendah</option>
                                </select>
                            </div>

                            <x-textarea label="Rekomendasi Penanganan untuk Kades (min. 20 karakter)" name="rekomendasi_kades" rows="3" class="text-base sm:text-sm" placeholder="Jelaskan kebutuhan material, tenaga, atau koordinasi lintas wilayah yang diusulkan ke Kepala Desa..." required />

                            <x-textarea label="Catatan Tambahan (Opsional)" name="catatan_tambahan" rows="2" class="text-base sm:text-sm" placeholder="Informasi akses lokasi atau kontak warga..." />

                            <div>
                                <label for="bukti_foto" class="block text-xs font-semibold text-ink mb-1">Tambahan Foto Bukti (Opsional bila sudah diunggah saat verifikasi)</label>
                                <input id="bukti_foto" type="file" name="bukti_foto" accept="image/png,image/jpeg,image/webp" class="block w-full text-sm text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-primary-light file:text-primary file:font-semibold">
                                @error('bukti_foto') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                            </div>

                            <x-button type="submit" variant="primary" size="md" icon="send" class="w-full min-h-[44px]">
                                Kirim Pengajuan ke Kepala Desa
                            </x-button>
                        </form>
                    </x-card>
                @else
                    <x-card title="Status Penanganan" subtitle="Informasi status terkini">
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Laporan ini berstatus <strong>{{ $laporan->status->label() }}</strong>. Pantau perkembangan pada timeline di sebelah kiri.
                        </p>
                    </x-card>
                @endif
            </div>
        </div>

        @if ($laporan->status === LaporanStatus::BARU || $canProgressOrFinish || $canForwardKades)
            <div class="md:hidden fixed bottom-3 inset-x-4 z-30">
                <a href="#panel-aksi-rt" class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-gradient-to-r from-primary to-primary-mid text-white text-sm font-semibold shadow-green">
                    <i data-lucide="arrow-down-circle" class="w-4 h-4"></i>
                    Buka Form Aksi Ketua RT
                </a>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <x-gis-boundaries />
    <script>
        (function () {
            function initRtDetailMap() {
                const container = document.getElementById('rt-detail-map');
                if (!container || typeof L === 'undefined') return;
                if (container._leafletMap) container._leafletMap.remove();

                const lat = {{ (float) $laporan->latitude }};
                const lng = {{ (float) $laporan->longitude }};
                const map = L.map(container).setView([lat, lng], 17);
                container._leafletMap = map;
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(map);

                window.SigapGisBoundaries?.render(map, {
                    highlightRtId: @json($laporan->rt_id),
                    interactive: true,
                });

                L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->nomor_laporan)).openPopup();
                setTimeout(() => map.invalidateSize(), 200);
            }

            document.addEventListener('DOMContentLoaded', initRtDetailMap);
            document.addEventListener('livewire:navigated', initRtDetailMap);
        })();
    </script>
@endpush
