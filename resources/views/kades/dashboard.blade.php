@extends('layouts.kades')

@section('title', 'Dashboard Kepala Desa — SIGAP')
@section('page-title', 'Dashboard Kepala Desa')
@section('page-subtitle', 'Ringkasan pengajuan laporan, validasi lapangan, persetujuan surat digital, dan kinerja pelayanan desa')

@section('content')
    <div class="space-y-6" data-gsap="fade-up">
        {{-- Command Hero --}}
        <div class="relative overflow-hidden rounded-[22px] bg-gradient-to-br from-primary-dark via-primary to-primary-mid text-white p-6 sm:p-8 shadow-green">
            <div class="pointer-events-none absolute -top-20 -right-20 w-72 h-72 rounded-full bg-white/10 blur-2xl"></div>
            <div class="pointer-events-none absolute -bottom-24 left-1/3 w-64 h-64 rounded-full bg-accent/15 blur-2xl"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center justify-between gap-6">
                <div class="space-y-2.5 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/15 backdrop-blur-xl text-[11px] font-bold uppercase tracking-[0.08em]">
                        <i data-lucide="crown" class="w-3.5 h-3.5 text-accent"></i>
                        <span>Panel Pimpinan • {{ $identitasDesa['nama_desa'] ?? pengaturan('nama_desa', 'Desa Contoh') }}</span>
                    </div>
                    <h2 class="font-heading text-2xl sm:text-3xl font-extrabold tracking-tightest">
                        {{ $sapaan }}, Bapak/Ibu Kepala Desa
                    </h2>
                    <p class="text-sm text-white/85 leading-relaxed">
                        Saat ini terdapat
                        <strong class="tabular-nums text-white">{{ number_format($stats['menunggu_keputusan']) }} laporan</strong> menunggu instruksi,
                        <strong class="tabular-nums text-white">{{ number_format($stats['perlu_validasi'] ?? 0) }} penyelesaian RT</strong> siap divalidasi, dan
                        <strong class="tabular-nums text-white">{{ number_format($stats['surat_menunggu']) }} surat</strong> menunggu persetujuan.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <x-button :href="route('kades.laporan.index', ['tab' => 'menunggu'])" :navigate="true" variant="secondary" size="md" icon="clipboard-check">
                        Tinjau Laporan
                    </x-button>
                    <x-button :href="route('kades.laporan.index', ['view' => 'map'])" :navigate="true" variant="outline" size="md" icon="map" class="bg-white/95 border-0">
                        Peta Laporan Desa
                    </x-button>
                    <x-button :href="route('kades.surat.index', ['tab' => 'menunggu'])" :navigate="true" variant="outline" size="md" icon="file-signature" class="bg-white/95 border-0">
                        Persetujuan Surat
                    </x-button>
                </div>
            </div>
        </div>

        {{-- 4 KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
            {{-- KPI 1: Menunggu Keputusan (Hero Hijau) --}}
            <a href="{{ route('kades.laporan.index', ['tab' => 'menunggu']) }}" wire:navigate class="group block rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-6 shadow-green transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-white/15 flex items-center justify-center">
                        <i data-lucide="clock-alert" class="w-5 h-5 text-white"></i>
                    </div>
                    <x-sparkline :values="[1, 2, 1, 3, 2, 4, max($stats['menunggu_keputusan'], 1)]" tone="white" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">MENUNGGU KEPUTUSAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums">{{ number_format($stats['menunggu_keputusan']) }}</p>
                    <span class="text-xs text-white/85 group-hover:translate-x-0.5 transition">Dari RT &rarr;</span>
                </div>
            </a>

            {{-- KPI 2: Total & Validasi Laporan --}}
            <a href="{{ route('kades.laporan.index', ['tab' => ($stats['perlu_validasi'] ?? 0) > 0 ? 'validasi' : 'semua']) }}" wire:navigate class="group block rounded-2xl bg-white/90 backdrop-blur-2xl ring-1 ring-black/[0.04] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-secondary-light text-primary flex items-center justify-center">
                        <i data-lucide="map-pin" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[2, 3, 4, 3, 5, 4, max($stats['total_laporan'], 1)]" tone="primary" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">TOTAL LAPORAN MASUK</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['total_laporan']) }}</p>
                    <span class="text-xs text-primary font-semibold tabular-nums">
                        {{ number_format($stats['perlu_validasi'] ?? 0) }} siap validasi
                    </span>
                </div>
            </a>

            {{-- KPI 3: Dalam Penanganan --}}
            <a href="{{ route('kades.laporan.index', ['tab' => 'proses']) }}" wire:navigate class="group block rounded-2xl bg-white/90 backdrop-blur-2xl ring-1 ring-black/[0.04] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-info/10 text-info flex items-center justify-center">
                        <i data-lucide="wrench" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[1, 1, 2, 2, 3, 2, max($stats['dalam_penanganan'], 1)]" tone="info" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">DALAM PENANGANAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['dalam_penanganan']) }}</p>
                    <span class="text-xs text-ink-soft tabular-nums">{{ number_format($stats['total_penduduk']) }} Penduduk</span>
                </div>
            </a>

            {{-- KPI 4: Persetujuan & Penerbitan Surat --}}
            <a href="{{ route('kades.surat.index', ['tab' => 'menunggu']) }}" wire:navigate class="group block rounded-2xl bg-white/90 backdrop-blur-2xl ring-1 ring-black/[0.04] shadow-soft p-6 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="flex items-start justify-between gap-3">
                    <div class="w-11 h-11 rounded-[14px] bg-success/10 text-success flex items-center justify-center">
                        <i data-lucide="file-check-2" class="w-5 h-5"></i>
                    </div>
                    <x-sparkline :values="[1, 2, 2, 3, 3, 4, max($stats['surat_menunggu'] + $stats['selesai'], 1)]" tone="success" />
                </div>
                <p class="mt-4 uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/55">SURAT &amp; PENYELESAIAN</p>
                <div class="mt-1 flex items-baseline justify-between gap-2">
                    <p class="font-heading text-[28px] font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($stats['surat_menunggu']) }}</p>
                    <span class="text-xs text-success font-semibold tabular-nums">{{ number_format($stats['selesai']) }} laporan valid ({{ $rasioSelesai ?? 0 }}%)</span>
                </div>
            </a>
        </div>

        {{-- Action Attention Bar --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            <a href="{{ route('kades.laporan.index', ['tab' => 'validasi']) }}" wire:navigate class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.08] px-4 py-3 flex items-center justify-between gap-3 hover:ring-primary/25 transition">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-ink-soft truncate">Validasi Penyelesaian</p>
                    <p class="font-heading text-lg font-extrabold text-primary tabular-nums">{{ number_format($stats['perlu_validasi'] ?? 0) }}</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="badge-check" class="w-4 h-4"></i>
                </span>
            </a>

            <a href="{{ route('kades.peninjauan.index') }}" wire:navigate class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.08] px-4 py-3 flex items-center justify-between gap-3 hover:ring-warning/30 transition">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-ink-soft truncate">Peninjauan Ulang</p>
                    <p class="font-heading text-lg font-extrabold text-warning tabular-nums">{{ number_format($stats['peninjauan_ulang'] ?? 0) }}</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-warning/10 text-warning flex items-center justify-center shrink-0">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                </span>
            </a>

            <a href="{{ route('kades.surat.index', ['tab' => 'disetujui']) }}" wire:navigate class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.08] px-4 py-3 flex items-center justify-between gap-3 hover:ring-primary/25 transition">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-ink-soft truncate">Surat Siap Terbit</p>
                    <p class="font-heading text-lg font-extrabold text-ink tabular-nums">{{ number_format($stats['surat_siap_terbit'] ?? 0) }}</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-info/10 text-info flex items-center justify-center shrink-0">
                    <i data-lucide="stamp" class="w-4 h-4"></i>
                </span>
            </a>

            <a href="{{ route('kades.pengumuman.index') }}" wire:navigate class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.08] px-4 py-3 flex items-center justify-between gap-3 hover:ring-primary/25 transition">
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold text-ink-soft truncate">Pengumuman Aktif</p>
                    <p class="font-heading text-lg font-extrabold text-ink tabular-nums">{{ number_format($stats['pengumuman_aktif'] ?? 0) }}</p>
                </div>
                <span class="w-9 h-9 rounded-xl bg-accent/25 text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="megaphone" class="w-4 h-4"></i>
                </span>
            </a>
        </div>

        {{-- Analitik Chart: Tren 7 Hari + Kategori Laporan --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <x-card class="lg:col-span-7" title="Tren Pengajuan 7 Hari Terakhir" subtitle="Perbandingan laporan warga dan permohonan surat harian">
                <div class="h-64">
                    <canvas id="kades-tren-chart"></canvas>
                </div>
            </x-card>

            <x-card class="lg:col-span-5" title="Distribusi Kategori Laporan" subtitle="Sebaran aspirasi berdasarkan bidang">
                @if ($chartKategori->isEmpty())
                    <x-empty-state icon="pie-chart" title="Belum ada data kategori" description="Kategori laporan akan tampil setelah laporan warga tercatat." />
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                        <div class="sm:col-span-6 h-48 flex items-center justify-center">
                            <canvas id="kades-kategori-chart"></canvas>
                        </div>
                        <div class="sm:col-span-6 space-y-2 text-xs">
                            @php
                                $palette = ['#1B5E3B', '#2C7A52', '#3D9668', '#A7C957', '#0F3D26'];
                            @endphp
                            @foreach ($chartKategori as $idx => $kat)
                                <div class="flex items-center justify-between gap-2 py-1 border-b border-primary/[0.06] last:border-b-0">
                                    <span class="inline-flex items-center gap-2 text-ink truncate">
                                        <span class="w-2.5 h-2.5 rounded-full shrink-0" style="background-color: {{ $palette[$idx % count($palette)] }}"></span>
                                        <span class="truncate">{{ $kat->kategori?->nama ?? 'Lainnya' }}</span>
                                    </span>
                                    <span class="font-mono font-bold text-primary tabular-nums">{{ $kat->total }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Antrean Keputusan & Validasi Kepala Desa --}}
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-5">
            {{-- Antrean 1: Pengajuan Laporan dari RT --}}
            <x-card title="Pengajuan dari RT" subtitle="Menunggu instruksi &amp; persetujuan Kades" :padding="false">
                <x-slot:actions>
                    <x-button :href="route('kades.laporan.index', ['tab' => 'menunggu'])" :navigate="true" variant="ghost" size="sm">Semua</x-button>
                </x-slot:actions>
                @if ($laporanTerbaru->isEmpty())
                    <x-empty-state icon="check-circle" title="Antrean kosong" description="Belum ada pengajuan laporan baru dari RT." />
                @else
                    <div class="divide-y divide-primary/[0.06]">
                        @foreach ($laporanTerbaru as $lap)
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-primary-light/30 transition-colors">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-primary">{{ $lap->nomor_laporan }}</span>
                                        <span class="text-[11px] text-ink-soft">{{ $lap->rt?->nama ?? '-' }}</span>
                                    </div>
                                    <p class="font-semibold text-sm text-ink truncate mt-0.5">{{ $lap->judul }}</p>
                                    <p class="text-[11px] text-ink-soft mt-0.5">{{ $lap->kategori?->nama ?? '-' }} · {{ $lap->created_at?->diffForHumans() }}</p>
                                </div>
                                <x-button :href="route('kades.laporan.show', $lap)" :navigate="true" variant="secondary" size="sm">Putuskan</x-button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Antrean 2: Validasi Penyelesaian RT --}}
            <x-card title="Validasi Penyelesaian" subtitle="Bukti penanganan lapangan siap diverifikasi" :padding="false">
                <x-slot:actions>
                    <x-button :href="route('kades.laporan.index', ['tab' => 'validasi'])" :navigate="true" variant="ghost" size="sm">Antrean</x-button>
                </x-slot:actions>
                @if ($laporanValidasi->isEmpty())
                    <x-empty-state icon="shield-check" title="Belum ada antrean validasi" description="Laporan yang diselesaikan RT akan muncul di sini untuk validasi akhir." />
                @else
                    <div class="divide-y divide-primary/[0.06]">
                        @foreach ($laporanValidasi as $val)
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-primary-light/30 transition-colors">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="font-mono text-[11px] font-bold text-success">{{ $val->nomor_laporan }}</span>
                                        <span class="text-[11px] text-ink-soft">{{ $val->rt?->nama ?? '-' }}</span>
                                    </div>
                                    <p class="font-semibold text-sm text-ink truncate mt-0.5">{{ $val->judul }}</p>
                                    <p class="text-[11px] text-ink-soft mt-0.5">{{ $val->kategori?->nama ?? '-' }} · Selesai {{ $val->updated_at?->diffForHumans() }}</p>
                                </div>
                                <x-button :href="route('kades.laporan.show', $val)" :navigate="true" variant="primary" size="sm">Validasi</x-button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>

            {{-- Antrean 3: Surat Menunggu Persetujuan --}}
            <x-card title="Surat Menunggu Persetujuan" subtitle="Verifikasi permohonan surat digital" :padding="false">
                <x-slot:actions>
                    <x-button :href="route('kades.surat.index', ['tab' => 'menunggu'])" :navigate="true" variant="ghost" size="sm">Semua</x-button>
                </x-slot:actions>
                @if ($suratMenunggu->isEmpty())
                    <x-empty-state icon="file-check" title="Antrean surat bersih" description="Belum ada surat berstatus menunggu persetujuan Kepala Desa." />
                @else
                    <div class="divide-y divide-primary/[0.06]">
                        @foreach ($suratMenunggu as $srt)
                            <div class="px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-primary-light/30 transition-colors">
                                <div class="min-w-0">
                                    <p class="font-semibold text-sm text-ink truncate">{{ $srt->jenis?->nama ?? 'Surat Keterangan' }}</p>
                                    <p class="text-xs text-ink-soft mt-0.5 truncate">
                                        {{ $srt->user?->name ?? '-' }} · {{ $srt->rt?->nama ?? '-' }}
                                    </p>
                                    <p class="text-[11px] text-ink-muted mt-0.5">{{ $srt->tanggal_pengajuan?->format('d M Y') ?? '-' }}</p>
                                </div>
                                <x-button :href="route('kades.surat.show', $srt)" :navigate="true" variant="secondary" size="sm">Review</x-button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- Pusat Akses Cepat Seluruh Modul Kepala Desa --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
            <x-card :interactive="true">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">PENGELOLAAN LAPORAN</p>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Pengajuan Laporan &amp; Peninjauan Ulang</h3>
                        <p class="text-xs text-ink-soft mt-1">Monitor laporan desa, peta lokasi, instruksi penanganan, hingga peninjauan ulang warga.</p>
                    </div>
                    <div class="flex flex-col gap-2 shrink-0">
                        <x-button :href="route('kades.laporan.index')" :navigate="true" variant="primary" size="sm" iconEnd="arrow-right">
                            Laporan
                        </x-button>
                        <x-button :href="route('kades.peninjauan.index')" :navigate="true" variant="outline" size="sm">
                            Peninjauan
                        </x-button>
                    </div>
                </div>
            </x-card>

            <x-card :interactive="true">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">ANALITIK &amp; SLA PELAYANAN</p>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Lihat Statistik Desa &amp; Kinerja</h3>
                        <p class="text-xs text-ink-soft mt-1">Pantau rasio penyelesaian, durasi respons RT, dan ekspor laporan kinerja pelayanan.</p>
                    </div>
                    <x-button :href="route('kades.statistik.index')" :navigate="true" variant="primary" size="md" iconEnd="arrow-right" class="shrink-0">
                        Lihat Statistik
                    </x-button>
                </div>
            </x-card>

            <x-card :interactive="true">
                <div class="flex items-center justify-between gap-4">
                    <div>
                        <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">KOMUNIKASI &amp; KEWARGAAN</p>
                        <h3 class="font-heading text-base font-bold tracking-tightest text-ink mt-1">Pengumuman &amp; Informasi Desa</h3>
                        <p class="text-xs text-ink-soft mt-1">Terbitkan pengumuman resmi ke seluruh desa atau RT tertentu serta pantau data penduduk.</p>
                    </div>
                    <div class="flex flex-col gap-2 shrink-0">
                        <x-button :href="route('kades.pengumuman.index')" :navigate="true" variant="outline" size="sm" icon="megaphone">
                            Pengumuman
                        </x-button>
                        <x-button :href="route('kades.masyarakat.index')" :navigate="true" variant="ghost" size="sm" icon="users">
                            Penduduk
                        </x-button>
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            function initKadesDashboardCharts() {
                if (typeof Chart === 'undefined') return;

                const trendCanvas = document.getElementById('kades-tren-chart');
                if (trendCanvas) {
                    if (trendCanvas._chartInstance) trendCanvas._chartInstance.destroy();
                    const chartDays = @json($chartLaporan);
                    trendCanvas._chartInstance = new Chart(trendCanvas, {
                        type: 'bar',
                        data: {
                            labels: chartDays.map(d => d.day),
                            datasets: [
                                {
                                    label: 'Laporan Masuk',
                                    data: chartDays.map(d => d.val),
                                    backgroundColor: '#1B5E3B',
                                    borderRadius: 8,
                                    barPercentage: 0.55,
                                },
                                {
                                    label: 'Pengajuan Surat',
                                    data: chartDays.map(d => d.surat_val ?? 0),
                                    backgroundColor: '#A7C957',
                                    borderRadius: 8,
                                    barPercentage: 0.55,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: { usePointStyle: true, boxWidth: 8, font: { size: 11 } },
                                },
                            },
                            scales: {
                                x: { grid: { display: false } },
                                y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: 'rgba(27,94,59,0.06)' } },
                            },
                        },
                    });
                    window.SigapMap?.observeChart(trendCanvas, trendCanvas._chartInstance);
                }

                const katCanvas = document.getElementById('kades-kategori-chart');
                if (katCanvas) {
                    if (katCanvas._chartInstance) katCanvas._chartInstance.destroy();
                    const labels = @json($chartKategori->map(fn ($r) => $r->kategori?->nama ?? 'Lainnya')->values());
                    const totals = @json($chartKategori->map(fn ($r) => (int) $r->total)->values());
                    if (labels.length) {
                        katCanvas._chartInstance = new Chart(katCanvas, {
                            type: 'doughnut',
                            data: {
                                labels,
                                datasets: [{
                                    data: totals,
                                    backgroundColor: ['#1B5E3B', '#2C7A52', '#3D9668', '#A7C957', '#0F3D26'],
                                    borderWidth: 0,
                                }],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '66%',
                                plugins: { legend: { display: false } },
                            },
                        });
                        window.SigapMap?.observeChart(katCanvas, katCanvas._chartInstance);
                    }
                }
            }

            window.__sigapHooks = window.__sigapHooks || {};
            window.__sigapHooks.kadesDashboard = initKadesDashboardCharts;
            if (!window.__sigapHooks.kadesDashboardBound) {
                window.__sigapHooks.kadesDashboardBound = true;
                document.addEventListener('DOMContentLoaded', () => window.__sigapHooks.kadesDashboard?.());
                document.addEventListener('livewire:navigated', () => window.__sigapHooks.kadesDashboard?.());
            }
            if (document.readyState !== 'loading') {
                initKadesDashboardCharts();
            }
        })();
    </script>
@endpush
