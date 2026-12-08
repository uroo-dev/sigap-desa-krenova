@extends('layouts.app')

@section('title', $laporan->judul.' — Detail Laporan Publik SIGAP')

@section('content')
    @php
        use Illuminate\Support\Facades\Storage;

        $fotoAduan = filled($laporan->foto) && Storage::disk('public')->exists($laporan->foto)
            ? Storage::disk('public')->url($laporan->foto)
            : null;
        $fotoSebelum = filled($laporan->foto_sebelum) && Storage::disk('public')->exists($laporan->foto_sebelum)
            ? Storage::disk('public')->url($laporan->foto_sebelum)
            : null;
        $fotoSesudah = filled($laporan->foto_sesudah) && Storage::disk('public')->exists($laporan->foto_sesudah)
            ? Storage::disk('public')->url($laporan->foto_sesudah)
            : null;
        $hasAnyPhoto = (bool) ($fotoAduan || $fotoSebelum || $fotoSesudah);
    @endphp

    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        {{-- Breadcrumb & Navigasi Kembali --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3" data-gsap="fade-up">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-xs text-[#283830]">
                <a href="{{ route('home') }}" class="hover:text-primary font-medium transition-colors">Beranda</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#4A5A52]"></i>
                <a href="{{ route('publik.laporan') }}" class="hover:text-primary font-medium transition-colors">Laporan Publik</a>
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 text-[#4A5A52]"></i>
                <span class="font-mono font-semibold text-ink">{{ $laporan->nomor_laporan }}</span>
            </nav>

            <div class="flex items-center gap-2">
                <x-button :href="route('publik.peta')" variant="ghost" size="sm" icon="map" class="bg-white ring-1 ring-primary/12">
                    Peta Desa
                </x-button>
                <x-button :href="route('publik.laporan')" variant="outline" size="sm" icon="arrow-left" class="bg-white">
                    Kembali ke Laporan Publik
                </x-button>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-5" data-gsap="fade-up">
                {{-- Kartu Detail Utama --}}
                <x-card>
                    <div class="flex flex-wrap items-center justify-between gap-2.5 mb-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-1 rounded-full bg-primary-softer text-xs font-mono font-semibold text-primary ring-1 ring-primary/10 tabular-nums">
                                {{ $laporan->nomor_laporan }}
                            </span>
                            <x-badge :status="$laporan->status" />
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-xs text-primary font-semibold bg-primary-light/60 px-2.5 py-1 rounded-full ring-1 ring-primary/15">
                            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                            <span>Pelapor Anonim</span>
                        </span>
                    </div>

                    <h1 class="font-heading text-2xl sm:text-[28px] font-extrabold tracking-tightest text-ink leading-tight">
                        {{ $laporan->judul }}
                    </h1>

                    <div class="mt-3">
                        <x-laporan-ai-badges :laporan="$laporan" :showSummary="true" :anonymous="true" />
                    </div>

                    {{-- Grid Ringkasan Terstruktur --}}
                    <dl class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                            <dt class="uppercase tracking-[0.06em] text-[10px] font-bold text-primary/65 flex items-center gap-1.5">
                                <i data-lucide="tag" class="w-3.5 h-3.5 text-primary"></i>
                                <span>Kategori Masalah</span>
                            </dt>
                            <dd class="mt-1 text-sm font-semibold text-ink">{{ $laporan->kategori?->nama ?? '-' }}</dd>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                            <dt class="uppercase tracking-[0.06em] text-[10px] font-bold text-primary/65 flex items-center gap-1.5">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary"></i>
                                <span>Wilayah RT</span>
                            </dt>
                            <dd class="mt-1 text-sm font-semibold text-ink">{{ $laporan->rt?->nama ?? '-' }}</dd>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                            <dt class="uppercase tracking-[0.06em] text-[10px] font-bold text-primary/65 flex items-center gap-1.5">
                                <i data-lucide="calendar" class="w-3.5 h-3.5 text-primary"></i>
                                <span>Tanggal Dilaporkan</span>
                            </dt>
                            <dd class="mt-1 text-sm font-semibold text-ink tabular-nums">{{ $laporan->created_at?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</dd>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08]">
                            <dt class="uppercase tracking-[0.06em] text-[10px] font-bold text-primary/65 flex items-center gap-1.5">
                                <i data-lucide="flag" class="w-3.5 h-3.5 text-primary"></i>
                                <span>Prioritas Penanganan</span>
                            </dt>
                            <dd class="mt-1 text-sm font-semibold text-ink capitalize">{{ $laporan->prioritas ?? 'Sedang' }}</dd>
                        </div>
                    </dl>

                    @if ($laporan->alamat_lokasi)
                        <div class="mt-4 p-3.5 rounded-2xl bg-white ring-1 ring-primary/[0.1] text-xs text-ink-soft flex items-start gap-2.5">
                            <i data-lucide="navigation" class="w-4 h-4 text-primary shrink-0 mt-0.5"></i>
                            <div>
                                <p class="font-bold text-ink">Lokasi Kejadian</p>
                                <p class="mt-0.5">{{ $laporan->alamat_lokasi }}</p>
                            </div>
                        </div>
                    @endif

                    <div class="mt-5 pt-5 border-t border-primary/[0.08]">
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/65 mb-2">Deskripsi Kejadian</p>
                        <div class="text-sm sm:text-[15px] text-ink leading-relaxed whitespace-pre-line">
                            {{ $laporan->deskripsi }}
                        </div>
                    </div>
                </x-card>

                {{-- Dokumentasi Foto Aduan & Hasil Penanganan --}}
                @if ($hasAnyPhoto)
                    <x-card title="Dokumentasi Lapangan" subtitle="Klik gambar untuk memperbesar tampilan">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @if ($fotoAduan)
                                <figure class="space-y-1.5">
                                    <img
                                        src="{{ $fotoAduan }}"
                                        alt="Foto laporan {{ $laporan->nomor_laporan }}"
                                        data-lightbox
                                        data-title="Foto Laporan — {{ $laporan->judul }}"
                                        class="w-full h-52 object-cover rounded-2xl ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                    >
                                    <figcaption class="text-[11px] font-semibold text-ink-soft px-1">Foto Awal Kejadian</figcaption>
                                </figure>
                            @endif
                            @if ($fotoSebelum)
                                <figure class="space-y-1.5">
                                    <img
                                        src="{{ $fotoSebelum }}"
                                        alt="Foto sebelum perbaikan"
                                        data-lightbox
                                        data-title="Kondisi Sebelum Penanganan — {{ $laporan->judul }}"
                                        class="w-full h-52 object-cover rounded-2xl ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                    >
                                    <figcaption class="text-[11px] font-semibold text-ink-soft px-1">Kondisi Sebelum Penanganan</figcaption>
                                </figure>
                            @endif
                            @if ($fotoSesudah)
                                <figure class="space-y-1.5">
                                    <img
                                        src="{{ $fotoSesudah }}"
                                        alt="Foto sesudah perbaikan"
                                        data-lightbox
                                        data-title="Hasil Sesudah Penanganan — {{ $laporan->judul }}"
                                        class="w-full h-52 object-cover rounded-2xl ring-1 ring-primary/[0.08] cursor-zoom-in hover:opacity-95 transition"
                                    >
                                    <figcaption class="text-[11px] font-semibold text-success px-1">Hasil Setelah Penanganan</figcaption>
                                </figure>
                            @endif
                        </div>
                    </x-card>
                @endif

                {{-- Catatan Penanganan & Riwayat Progres --}}
                @if ($laporan->catatan_rt || $laporan->catatan_kades || $laporan->catatan_penyelesaian || $laporan->catatan_validasi || $laporan->progress->isNotEmpty())
                    <x-card title="Catatan & Progres Penanganan" subtitle="Transparansi tindak lanjut pemerintah desa & RT">
                        <div class="space-y-3 text-sm">
                            @if ($laporan->catatan_rt)
                                <div class="p-3.5 rounded-2xl bg-primary-softer ring-1 ring-primary/[0.06]">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/65">Catatan Ketua RT</p>
                                    <p class="text-ink mt-1 leading-relaxed">{{ $laporan->catatan_rt }}</p>
                                </div>
                            @endif
                            @if ($laporan->catatan_kades)
                                <div class="p-3.5 rounded-2xl bg-primary-light/60 ring-1 ring-primary/15">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary">Instruksi Kepala Desa</p>
                                    <p class="text-ink mt-1 leading-relaxed">{{ $laporan->catatan_kades }}</p>
                                </div>
                            @endif
                            @if ($laporan->catatan_penyelesaian)
                                <div class="p-3.5 rounded-2xl bg-success/10 ring-1 ring-success/20">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-success">Ringkasan Penyelesaian</p>
                                    <p class="text-ink mt-1 leading-relaxed">{{ $laporan->catatan_penyelesaian }}</p>
                                </div>
                            @endif
                            @if ($laporan->catatan_validasi)
                                <div class="p-3.5 rounded-2xl bg-success/10 ring-1 ring-success/20">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-success">Validasi Penutupan Laporan</p>
                                    <p class="text-ink mt-1 leading-relaxed">{{ $laporan->catatan_validasi }}</p>
                                </div>
                            @endif

                            @if ($laporan->progress->isNotEmpty())
                                <div class="pt-3 border-t border-primary/[0.06] space-y-2.5">
                                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/65">Linimasa Pembaruan</p>
                                    <ol class="space-y-2.5">
                                        @foreach ($laporan->progress as $log)
                                            <li class="p-3 rounded-xl bg-white ring-1 ring-primary/[0.08] text-xs">
                                                <p class="text-[11px] font-semibold text-primary tabular-nums">
                                                    {{ $log->created_at?->translatedFormat('d M Y, H:i') }} WIB
                                                </p>
                                                <p class="text-ink mt-1 leading-relaxed">{{ $log->catatan }}</p>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endif
                        </div>
                    </x-card>
                @endif
            </div>

            <div class="lg:col-span-5 space-y-4 lg:sticky lg:top-24" data-gsap="fade-up">
                <x-card title="Lokasi Kejadian (GIS)" subtitle="Arahkan kursor ke penanda peta untuk melihat pratinjau laporan" :flush="true">
                    <div id="laporan-detail-map" class="w-full h-[380px] bg-primary-softer"></div>
                    <div class="px-5 py-3.5 border-t border-primary/[0.08] bg-white flex flex-wrap items-center justify-between gap-2 text-xs">
                        <span class="font-mono text-ink-soft tabular-nums">
                            {{ number_format((float) $laporan->latitude, 5) }}, {{ number_format((float) $laporan->longitude, 5) }}
                        </span>
                        <a href="{{ route('publik.peta') }}" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
                            <span>Lihat Sebaran di Peta Desa</span>
                            <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                        </a>
                    </div>
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <x-gis-boundaries />
    <script>
        (function () {
            const initLaporanDetailMap = () => {
                const el = document.getElementById('laporan-detail-map');
                if (!el || typeof L === 'undefined') return;
                if (el._leafletMap) {
                    el._leafletMap.remove();
                    el._leafletMap = null;
                }

                const lat = {{ $laporan->latitude }};
                const lng = {{ $laporan->longitude }};
                const map = L.map(el).setView([lat, lng], 16);
                el._leafletMap = map;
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
                const detailMarker = L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->judul));
                window.SigapMap?.bindIssueTooltip(detailMarker, @json($issueHoverPayload));
                detailMarker.openPopup();
            };

            document.addEventListener('DOMContentLoaded', initLaporanDetailMap);
            document.addEventListener('livewire:navigated', initLaporanDetailMap);
        })();
    </script>
@endpush
