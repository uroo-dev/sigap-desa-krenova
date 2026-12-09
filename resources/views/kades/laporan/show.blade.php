@extends('layouts.kades')

@section('title', 'Detail Laporan ' . $laporan->nomor_laporan . ' — Kepala Desa')
@section('page-title', 'Detail Laporan: ' . $laporan->nomor_laporan)
@section('page-subtitle', $laporan->judul)

@section('content')
    @php
        use App\Enums\LaporanStatus;
        use Illuminate\Support\Facades\Storage;

        $fotoVerifikasi = collect($laporan->foto_verifikasi ?? [])->filter(
            fn ($path) => is_string($path) && Storage::disk('public')->exists($path)
        );
        $hasFotoSebelum = filled($laporan->foto_sebelum) && Storage::disk('public')->exists($laporan->foto_sebelum);
        $hasFotoSesudah = filled($laporan->foto_sesudah) && Storage::disk('public')->exists($laporan->foto_sesudah);
    @endphp

    <div class="space-y-5" data-gsap="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('kades.laporan.index')" :navigate="true" variant="outline" size="md" icon="arrow-left">
                Kembali ke Daftar Laporan
            </x-button>

            <div class="flex flex-wrap items-center gap-2">
                @if ($laporan->urgensi)
                    <x-badge :tone="$laporan->urgensi === 'darurat' ? 'danger' : ($laporan->urgensi === 'tinggi' ? 'warning' : 'neutral')">
                        Urgensi {{ ucfirst($laporan->urgensi) }}
                    </x-badge>
                @endif
                <x-badge :status="$laporan->status" />
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Kolom Kiri: Detail Laporan, Pelapor (Non-NIK), Bukti RT, Sebelum/Sesudah, Progres, Timeline --}}
            <div class="lg:col-span-7 space-y-5">
                <x-card title="Informasi Laporan Masalah" subtitle="Data laporan dan hasil verifikasi lapangan dari Ketua RT">
                    <dl class="space-y-3 text-sm">
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Nomor Laporan</dt>
                            <dd class="font-mono font-bold text-ink">{{ $laporan->nomor_laporan }}</dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Kategori &amp; Prioritas</dt>
                            <dd class="flex items-center gap-2">
                                <span class="font-semibold text-ink">{{ $laporan->kategori?->nama ?? '-' }}</span>
                                <x-badge :tone="$laporan->prioritasEnum()->tone()">
                                    {{ $laporan->prioritasBadgeLabel() }}
                                </x-badge>
                            </dd>
                        </div>
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Pelapor &amp; Wilayah</dt>
                            <dd class="font-medium text-ink">{{ $laporan->user?->name ?? 'Warga' }} · {{ $laporan->rt?->nama ?? '-' }}</dd>
                        </div>
                        @if ($laporan->jalur_penanganan)
                            <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                                <dt class="text-ink-soft">Jalur Penanganan</dt>
                                <dd class="font-semibold text-primary">{{ ucwords(str_replace('_', ' ', $laporan->jalur_penanganan)) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4 py-1.5 border-b border-primary/[0.06]">
                            <dt class="text-ink-soft">Lokasi</dt>
                            <dd class="text-ink text-right">{{ $laporan->alamat_lokasi ?? '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-4 space-y-3">
                        <x-laporan-ai-badges :laporan="$laporan" :showSummary="true" />

                        <div>
                            <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1">Deskripsi Permasalahan</p>
                            <p class="text-sm text-ink leading-relaxed">{{ $laporan->deskripsi }}</p>
                        </div>

                        @if ($laporan->pendukung->isNotEmpty())
                            <div class="p-3.5 rounded-2xl bg-warning/10 ring-1 ring-warning/20 text-xs space-y-2">
                                <p class="font-bold text-ink uppercase tracking-[0.06em]">
                                    Laporan Serupa Tergabung ({{ $laporan->poin_laporan }} Poin Pelapor)
                                </p>
                                <div class="space-y-2">
                                    @foreach ($laporan->pendukung as $pendukung)
                                        <div class="rounded-xl bg-white/90 ring-1 ring-primary/[0.08] p-2.5 space-y-0.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <span class="font-bold text-ink">{{ $pendukung->user?->name ?? 'Warga' }}</span>
                                                <span class="text-[11px] text-primary font-semibold tabular-nums">Radius {{ $pendukung->jarak_meter ?? 0 }} m</span>
                                            </div>
                                            <p class="font-semibold text-ink-soft">{{ $pendukung->judul }}</p>
                                            <p class="text-ink-soft">{{ $pendukung->deskripsi }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($laporan->catatan_rt || $laporan->rekomendasi_kades)
                            <div class="p-3.5 rounded-2xl bg-primary-softer/80 ring-1 ring-primary/[0.08] text-xs space-y-1.5">
                                <p class="font-bold text-primary uppercase tracking-[0.06em]">Catatan &amp; Bukti Verifikasi RT</p>
                                @if ($laporan->catatan_rt)
                                    <p class="text-ink leading-relaxed">{{ $laporan->catatan_rt }}</p>
                                @endif
                                @if ($laporan->rekomendasi_kades)
                                    <p class="text-ink-soft pt-1 border-t border-primary/10">
                                        <strong class="text-primary">Rekomendasi ke Kades:</strong> {{ $laporan->rekomendasi_kades }}
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if ($laporan->catatan_kades)
                            <div class="p-3.5 rounded-2xl bg-secondary-light/60 ring-1 ring-primary/[0.08] text-xs space-y-1">
                                <p class="font-bold text-primary-dark uppercase tracking-[0.06em]">Keputusan / Instruksi Kepala Desa</p>
                                <p class="text-ink leading-relaxed">{{ $laporan->catatan_kades }}</p>
                                @if ($laporan->instruksi_penanggung_jawab)
                                    <p class="text-ink-soft pt-1">
                                        Penanggung Jawab: <strong>{{ $laporan->instruksi_penanggung_jawab }}</strong> · Target: <strong>{{ $laporan->instruksi_target_selesai?->format('d M Y') ?? '-' }}</strong>
                                    </p>
                                @endif
                            </div>
                        @endif

                        @if ($laporan->catatan_penyelesaian || $laporan->catatan_validasi)
                            <div class="p-3.5 rounded-2xl bg-success/10 ring-1 ring-success/20 text-xs space-y-1.5">
                                <p class="font-bold text-success uppercase tracking-[0.06em]">Berita Acara Penyelesaian</p>
                                @if ($laporan->catatan_penyelesaian)
                                    <p class="text-ink"><strong>Laporan Penyelesaian:</strong> {{ $laporan->catatan_penyelesaian }}</p>
                                @endif
                                @if ($laporan->catatan_validasi)
                                    <p class="text-ink"><strong>Validasi Kepala Desa:</strong> {{ $laporan->catatan_validasi }}</p>
                                @endif
                            </div>
                        @endif

                        @if ($laporan->foto && Storage::disk('public')->exists($laporan->foto))
                            <div>
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1.5">Foto Bukti Laporan Warga</p>
                                <img src="{{ Storage::disk('public')->url($laporan->foto) }}" data-lightbox data-title="Foto Bukti {{ $laporan->nomor_laporan }}" alt="Foto Bukti {{ $laporan->nomor_laporan }}" class="rounded-2xl max-h-72 object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition">
                            </div>
                        @endif

                        @if ($fotoVerifikasi->isNotEmpty())
                            <div>
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1.5">Galeri Bukti Verifikasi RT</p>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                    @foreach ($fotoVerifikasi as $idx => $path)
                                        <img
                                            src="{{ Storage::disk('public')->url($path) }}"
                                            data-lightbox
                                            data-title="Bukti Verifikasi RT #{{ $idx + 1 }} — {{ $laporan->nomor_laporan }}"
                                            alt="Bukti Verifikasi RT {{ $idx + 1 }}"
                                            class="w-full h-32 rounded-xl object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                        >
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($hasFotoSebelum || $hasFotoSesudah)
                            <div>
                                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-1.5">Dokumentasi Penanganan (Sebelum &amp; Sesudah)</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    @if ($hasFotoSebelum)
                                        <div class="space-y-1">
                                            <span class="inline-block px-2 py-0.5 rounded-full bg-warning/15 text-warning text-[10px] font-bold uppercase">Sebelum Ditangani</span>
                                            <img
                                                src="{{ Storage::disk('public')->url($laporan->foto_sebelum) }}"
                                                data-lightbox
                                                data-title="Kondisi Sebelum — {{ $laporan->nomor_laporan }}"
                                                alt="Kondisi Sebelum Penanganan"
                                                class="w-full h-44 rounded-xl object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                            >
                                        </div>
                                    @endif
                                    @if ($hasFotoSesudah)
                                        <div class="space-y-1">
                                            <span class="inline-block px-2 py-0.5 rounded-full bg-success/15 text-success text-[10px] font-bold uppercase">Sesudah Ditangani</span>
                                            <img
                                                src="{{ Storage::disk('public')->url($laporan->foto_sesudah) }}"
                                                data-lightbox
                                                data-title="Kondisi Sesudah — {{ $laporan->nomor_laporan }}"
                                                alt="Kondisi Sesudah Penanganan"
                                                class="w-full h-44 rounded-xl object-cover ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                            >
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- Catatan Progres Lapangan --}}
                @if ($laporan->progress->isNotEmpty())
                    <x-card title="Progres Penanganan Lapangan" subtitle="Catatan perkembangan dari tim pelaksana dan Ketua RT">
                        <div class="space-y-3 text-xs">
                            @foreach ($laporan->progress as $prog)
                                <div class="p-3.5 rounded-xl bg-primary-softer/60 ring-1 ring-primary/[0.08] space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-bold text-primary">{{ $prog->user?->name ?? 'Petugas Lapangan' }}</span>
                                        <span class="font-mono text-ink-soft">{{ $prog->created_at?->format('d M Y H:i') }}</span>
                                    </div>
                                    <p class="text-ink leading-relaxed">{{ $prog->catatan }}</p>
                                    @php
                                        $progFotos = collect($prog->foto ?? [])->filter(
                                            fn ($p) => is_string($p) && Storage::disk('public')->exists($p)
                                        );
                                    @endphp
                                    @if ($progFotos->isNotEmpty())
                                        <div class="flex flex-wrap gap-2 pt-1">
                                            @foreach ($progFotos as $pPath)
                                                <img
                                                    src="{{ Storage::disk('public')->url($pPath) }}"
                                                    data-lightbox
                                                    data-title="Progres {{ $laporan->nomor_laporan }}"
                                                    alt="Foto Progres"
                                                    class="w-20 h-20 rounded-lg object-cover ring-1 ring-primary/[0.1] cursor-zoom-in"
                                                >
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </x-card>
                @endif

                <x-card title="Timeline Riwayat &amp; Audit Aktivitas" subtitle="Kronologi keputusan serta pembaruan status laporan">
                    <div class="space-y-3 text-xs">
                        <div class="p-3 rounded-xl bg-primary-softer/60 flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink">Laporan dikirim warga</span>
                            <span class="font-mono text-ink-soft">{{ $laporan->created_at?->format('d M Y H:i') }}</span>
                        </div>

                        @foreach ($logs as $log)
                            <div class="p-3 rounded-xl bg-white ring-1 ring-primary/[0.06] space-y-0.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-ink">{{ $log->description }}</span>
                                    <span class="font-mono text-ink-muted">{{ $log->created_at?->format('d M Y H:i') }}</span>
                                </div>
                                <p class="text-ink-soft">Oleh: {{ $log->causer?->name ?? 'Sistem' }}</p>
                            </div>
                        @endforeach
                    </div>
                </x-card>
            </div>

            {{-- Kolom Kanan: Mini Peta Leaflet + Panel Keputusan Kades --}}
            <div class="lg:col-span-5 space-y-5">
                <x-card title="Titik Lokasi GIS" subtitle="Koordinat laporan {{ $laporan->latitude }}, {{ $laporan->longitude }}">
                    <div id="kades-detail-map" class="isolate relative z-0 w-full h-56 rounded-2xl overflow-hidden ring-1 ring-primary/[0.1]"></div>
                </x-card>

                @if ($laporan->isEditableByKadesForPrioritas())
                    <x-laporan-prioritas-form
                        :laporan="$laporan"
                        :action="route('kades.laporan.prioritas', $laporan)"
                        title="Peringkat Prioritas Kepala Desa"
                        subtitle="Tetapkan tingkat &amp; urutan peringkat prioritas untuk laporan yang diteruskan ke Kepala Desa"
                    />
                @endif

                @if ($laporan->status === LaporanStatus::DIAJUKAN_KE_KADES)
                    <x-card title="Keputusan Kepala Desa" subtitle="Setujui laporan dengan instruksi penanganan atau tolak dengan alasan jelas">
                        <form method="POST" action="{{ route('kades.laporan.approve', $laporan) }}" class="space-y-3.5 pb-5 border-b border-primary/[0.08]">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-primary">Setujui &amp; Beri Instruksi</p>

                            <x-select label="Penanggung Jawab" name="instruksi_penanggung_jawab" :required="true" placeholder="Cari penanggung jawab...">
                                <option value="Ketua RT" @selected(old('instruksi_penanggung_jawab') === 'Ketua RT')>Ketua RT</option>
                                <option value="Tim Desa" @selected(old('instruksi_penanggung_jawab', 'Tim Desa') === 'Tim Desa')>Tim Desa</option>
                                <option value="Vendor" @selected(old('instruksi_penanggung_jawab') === 'Vendor')>Vendor</option>
                            </x-select>

                            <x-input label="Target Selesai" name="instruksi_target_selesai" type="date" :value="old('instruksi_target_selesai', now()->addDays(7)->toDateString())" required />
                            <x-textarea label="Instruksi Penanganan (min. 20 karakter)" name="catatan_kades" rows="3" placeholder="Tuliskan arahan kerja dan koordinasi lapangan..." required />

                            <x-button type="submit" variant="primary" size="md" icon="check-circle" class="w-full">
                                Setujui &amp; Beri Instruksi
                            </x-button>
                        </form>

                        <form method="POST" action="{{ route('kades.laporan.reject', $laporan) }}" class="space-y-3 pt-4">
                            @csrf
                            <p class="text-xs font-bold uppercase tracking-[0.08em] text-danger">Tolak Pengajuan</p>
                            <x-textarea label="Alasan Penolakan (min. 20 karakter)" name="catatan_kades" rows="2" placeholder="Jelaskan alasan penolakan agar dapat ditindaklanjuti..." required />
                            <x-button type="submit" variant="danger" size="md" icon="x-circle" class="w-full">
                                Tolak Laporan
                            </x-button>
                        </form>
                    </x-card>
                @elseif ($laporan->status === LaporanStatus::SELESAI_RT)
                    <x-card title="Validasi Penyelesaian" subtitle="RT melaporkan penanganan telah selesai; verifikasi bukti foto dan tutup laporan">
                        <form method="POST" action="{{ route('kades.laporan.validasi', $laporan) }}" class="space-y-4">
                            @csrf
                            <label class="inline-flex items-start gap-2.5 text-xs text-ink cursor-pointer">
                                <input type="checkbox" name="konfirmasi" value="1" class="mt-0.5 rounded border-primary/30 text-primary" required>
                                <span>Saya telah memverifikasi bukti penyelesaian laporan di lapangan.</span>
                            </label>
                            <x-textarea label="Catatan Validasi (Opsional)" name="catatan_validasi" rows="2" placeholder="Tambahkan catatan penutup bila diperlukan..." />
                            <x-button type="submit" variant="primary" size="md" icon="shield-check" class="w-full">
                                Validasi Penyelesaian
                            </x-button>
                        </form>
                    </x-card>
                @else
                    <x-card title="Status Penanganan" subtitle="Tidak ada aksi keputusan langsung pada status ini">
                        <p class="text-xs text-ink-soft leading-relaxed">
                            Laporan saat ini berstatus <strong>{{ $laporan->status->label() }}</strong>.
                            Tombol persetujuan hanya aktif saat laporan berstatus <em>Diajukan ke Kepala Desa</em>, sedangkan validasi aktif saat status <em>Selesai oleh RT</em>.
                        </p>
                    </x-card>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <x-gis-boundaries />
    <script>
        (function () {
            function initKadesDetailMap() {
                const container = document.getElementById('kades-detail-map');
                if (!container || typeof L === 'undefined') return;
                if (container._leafletMap) container._leafletMap.remove();

                const lat = {{ (float) $laporan->latitude }};
                const lng = {{ (float) $laporan->longitude }};

                const map = L.map(container).setView([lat, lng], 16);
                container._leafletMap = map;

                window.SigapMap?.addBaseLayer(map);

                window.SigapGisBoundaries?.render(map, {
                    highlightRtId: @json($laporan->rt_id),
                    interactive: true,
                });

                @php
                    $issueHoverPayload = [
                        'fotoUrl' => $laporan->resolvedFotoUrl(),
                        'judul' => $laporan->judul,
                        'nomor' => $laporan->nomor_laporan,
                        'statusLabel' => $laporan->status->label(),
                        'kategori' => $laporan->kategori?->nama,
                        'rt' => $laporan->rt?->nama,
                        'color' => $laporan->status->mapColor(),
                    ];
                @endphp
                const detailMarker = L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->nomor_laporan . ' — ' . $laporan->judul));
                window.SigapMap?.bindIssueTooltip(detailMarker, @json($issueHoverPayload));
            }

            window.__sigapHooks = window.__sigapHooks || {};
            window.__sigapHooks.kadesDetailMap = initKadesDetailMap;
            if (!window.__sigapHooks.kadesDetailMapBound) {
                window.__sigapHooks.kadesDetailMapBound = true;
                document.addEventListener('DOMContentLoaded', () => window.__sigapHooks.kadesDetailMap?.());
                document.addEventListener('livewire:navigated', () => window.__sigapHooks.kadesDetailMap?.());
            }
            if (document.readyState !== 'loading') {
                initKadesDetailMap();
            }
        })();
    </script>
@endpush
