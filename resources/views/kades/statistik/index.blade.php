@extends('layouts.kades')

@section('title', 'Statistik & Laporan Kinerja — Kepala Desa')
@section('page-title', 'Statistik Desa &amp; Kinerja Pelayanan')
@section('page-subtitle', 'Rekap kinerja penanganan laporan, SLA penerbitan surat digital, dan profil demografi desa')

@section('content')
    <div class="space-y-6" data-gsap="fade-up">
        {{-- Filter Periode & Ekspor / Cetak --}}
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <div class="inline-flex flex-wrap max-w-full p-1 rounded-full bg-white/80 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft gap-1">
                @foreach ([7 => '7 Hari', 30 => '30 Hari', 90 => '90 Hari'] as $pVal => $pLabel)
                    <a
                        href="{{ route('kades.statistik.index', ['periode' => $pVal]) }}"
                        wire:navigate
                        @if ($periode === $pVal) aria-current="page" @endif
                        @class([
                            'px-4 py-2 rounded-full text-xs font-semibold transition-all',
                            'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green' => $periode === $pVal,
                            'text-ink-soft hover:text-primary' => $periode !== $pVal,
                        ])
                    >
                        {{ $pLabel }}
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                <button
                    type="button"
                    onclick="window.print()"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-full text-xs font-semibold bg-white ring-1 ring-primary/[0.12] text-primary hover:bg-primary-light/50 transition cursor-pointer"
                >
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    <span>Cetak Laporan Kinerja</span>
                </button>
                <x-button :href="route('kades.statistik.export', ['periode' => $periode])" variant="primary" size="md" icon="download" class="w-full sm:w-auto">
                    Ekspor Rekap CSV
                </x-button>
            </div>
        </div>

        {{-- Kop Print Only --}}
        <div class="hidden print:block border-b-2 border-ink pb-3 mb-4">
            <p class="text-xs uppercase tracking-widest font-bold text-ink-soft">Laporan Kinerja Pelayanan Publik</p>
            <h2 class="font-heading text-xl font-bold text-ink">
                Pemerintah {{ $identitasDesa['nama_desa'] ?? pengaturan('nama_desa', 'Desa Contoh') }}
            </h2>
            <p class="text-xs text-ink-soft">Periode Analitik: {{ $periode }} Hari Terakhir • Dicetak {{ now()->translatedFormat('d F Y H:i') }}</p>
        </div>

        {{-- Section 1: Laporan Kinerja Pelayanan (SLA & KPI) --}}
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/70">EVALUASI PEMERINTAHAN DESA</p>
                    <h2 class="font-heading text-lg font-extrabold tracking-tightest text-ink">Laporan Kinerja Pelayanan</h2>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-primary-light text-primary text-[11px] font-semibold">
                    <i data-lucide="activity" class="w-3.5 h-3.5"></i>
                    Periode {{ $periode }} Hari
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-5 shadow-green">
                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-white/75">RASIO PENYELESAIAN LAPORAN</p>
                    <div class="mt-2 flex items-baseline justify-between">
                        <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums">{{ number_format($kinerja['laporan_rate'], 1) }}%</p>
                        <span class="text-xs text-white/80 tabular-nums">{{ $kinerja['laporan_selesai'] }} / {{ $laporanTotal }}</span>
                    </div>
                    <div class="mt-3 h-1.5 w-full rounded-full bg-white/20 overflow-hidden">
                        <div class="h-full rounded-full bg-accent" style="width: {{ min(100, (float) $kinerja['laporan_rate']) }}%"></div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-5">
                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">PENERBITAN SURAT DIGITAL</p>
                    <div class="mt-2 flex items-baseline justify-between">
                        <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($kinerja['surat_rate'], 1) }}%</p>
                        <span class="text-xs text-success font-semibold tabular-nums">{{ $kinerja['surat_terbit'] }} / {{ $suratTotal }} terbit</span>
                    </div>
                    <div class="mt-3 h-1.5 w-full rounded-full bg-primary/10 overflow-hidden">
                        <div class="h-full rounded-full bg-primary" style="width: {{ min(100, (float) $kinerja['surat_rate']) }}%"></div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-5">
                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">RATA-RATA PENANGANAN LAPORAN</p>
                    <div class="mt-2 flex items-baseline justify-between">
                        <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">
                            {{ number_format($kinerja['avg_laporan_jam'], 1) }} <span class="text-sm font-semibold text-ink-soft">jam</span>
                        </p>
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-success/10 text-success">
                            {{ $kinerja['tepat_target'] }} tepat target
                        </span>
                    </div>
                    <p class="mt-2.5 text-[11px] text-ink-soft">
                        Tervalidasi Kades: <strong class="text-ink">{{ $kinerja['laporan_tervalidasi'] }}</strong> • Lewat target: <strong class="text-ink">{{ $kinerja['terlambat'] }}</strong>
                    </p>
                </div>

                <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.08] shadow-soft p-5">
                    <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">KECEPATAN TERBIT SURAT</p>
                    <div class="mt-2 flex items-baseline justify-between">
                        <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">
                            {{ number_format($kinerja['avg_surat_jam'], 1) }} <span class="text-sm font-semibold text-ink-soft">jam</span>
                        </p>
                        <span class="text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-warning/15 text-warning">
                            {{ $kinerja['peninjauan_count'] }} peninjauan
                        </span>
                    </div>
                    <p class="mt-2.5 text-[11px] text-ink-soft">
                        Rata-rata durasi sejak diajukan warga hingga diterbitkan PDF QR.
                    </p>
                </div>
            </div>
        </section>

        {{-- Ringkasan Angka Statistik Desa --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <x-card title="Total Laporan" subtitle="Seluruh pengaduan masyarakat">
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-primary">{{ number_format($laporanTotal) }}</p>
            </x-card>
            <x-card title="Penduduk Aktif" subtitle="Total warga terdata di desa">
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($totalPenduduk) }}</p>
            </x-card>
            <x-card title="Layanan Surat" subtitle="Total permohonan administrasi surat">
                <p class="font-heading text-3xl font-extrabold tracking-tightest tabular-nums text-ink">{{ number_format($suratTotal) }}</p>
            </x-card>
        </div>

        {{-- Chart Tren & Performa per Wilayah RT --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <x-card class="lg:col-span-7" title="Tren Laporan &amp; Surat ({{ $periode }} Hari Terakhir)" subtitle="Perbandingan aktivitas aspirasi dan persuratan harian">
                <div class="h-64">
                    <canvas id="kades-statistik-tren"></canvas>
                </div>
            </x-card>

            <x-card class="lg:col-span-5" title="Perbandingan Kinerja Wilayah RT" subtitle="Laporan masuk vs selesai per RT">
                <div class="h-64">
                    <canvas id="kades-rt-kinerja-chart"></canvas>
                </div>
            </x-card>
        </div>

        {{-- Tabel Matriks Kinerja Pelayanan Per RT --}}
        <x-card title="Matriks Kinerja Pelayanan per Wilayah RT" subtitle="Evaluasi beban laporan, persentase penyelesaian, dan penerbitan surat tiap RT" :padding="false">
            <div class="overflow-x-auto scrollbar-thin">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left border-b border-primary/[0.08] bg-primary-softer/60">
                            <th class="px-5 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70">Wilayah RT</th>
                            <th class="px-4 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70 text-right">Penduduk</th>
                            <th class="px-4 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70 text-right">Laporan Masuk</th>
                            <th class="px-4 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70 text-right">Selesai</th>
                            <th class="px-4 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70 text-right">Dalam Proses</th>
                            <th class="px-4 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70">Rasio Laporan</th>
                            <th class="px-4 py-3 uppercase tracking-[0.06em] text-[10.5px] font-bold text-primary/70 text-right">Surat (Terbit)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06]">
                        @forelse ($rtPerformance as $rtRow)
                            <tr class="hover:bg-primary-light/25 transition-colors">
                                <td class="px-5 py-3 font-semibold text-ink">{{ $rtRow['nama'] }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-ink-soft">{{ number_format($rtRow['penduduk_aktif']) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums font-semibold text-ink">{{ number_format($rtRow['laporan_total']) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-success font-semibold">{{ number_format($rtRow['laporan_selesai']) }}</td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-info">{{ number_format($rtRow['laporan_proses']) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <div class="flex-1 h-1.5 rounded-full bg-primary/10 overflow-hidden min-w-[64px]">
                                            <div class="h-full rounded-full bg-primary" style="width: {{ min(100, (float) $rtRow['rasio_laporan']) }}%"></div>
                                        </div>
                                        <span class="font-mono text-xs font-bold text-primary tabular-nums w-12 text-right">{{ number_format($rtRow['rasio_laporan'], 1) }}%</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-right font-mono tabular-nums text-ink">
                                    {{ number_format($rtRow['surat_terbit']) }} <span class="text-ink-muted">/ {{ number_format($rtRow['surat_total']) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-xs text-ink-soft">Belum ada wilayah RT terdaftar.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-card>

        {{-- Rincian Statistik Laporan, Kependudukan, & Surat --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
            <x-card title="Statistik Laporan" subtitle="Distribusi per status dan kategori">
                <div class="space-y-4">
                    <div class="space-y-1.5 text-xs">
                        @foreach ($laporanByStatus as $row)
                            <div class="flex items-center justify-between py-1 border-b border-primary/[0.06] last:border-b-0">
                                <x-badge :status="$row['status']" />
                                <span class="font-mono font-bold text-ink tabular-nums">{{ $row['total'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-primary/[0.08] space-y-1.5 text-xs">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Per Kategori</p>
                        @foreach ($laporanByKategori as $kat)
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink">{{ $kat->nama }}</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ $kat->laporan_count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>

            <x-card title="Statistik Kependudukan" subtitle="Per wilayah RT, gender, dan kelompok umur">
                <div class="space-y-4 text-xs">
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($genderStats as $label => $total)
                            <div class="p-3 rounded-xl bg-primary-softer/70 text-center">
                                <p class="text-ink-soft">{{ $label }}</p>
                                <p class="font-mono text-lg font-bold text-ink tabular-nums">{{ $total }}</p>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-1.5 pt-2 border-t border-primary/[0.08]">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Per Wilayah RT</p>
                        @foreach ($pendudukByRt as $rt)
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink">{{ $rt->nama }}</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ $rt->warga_count }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-3 gap-1.5 pt-2 border-t border-primary/[0.08]">
                        @foreach ($ageGroups as $bucket => $count)
                            <div class="p-2 rounded-lg bg-primary-softer/50 text-center">
                                <span class="text-ink-soft block">{{ $bucket }}</span>
                                <span class="font-mono font-bold text-ink tabular-nums">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>

            <x-card title="Statistik Surat" subtitle="Distribusi per status dan jenis layanan">
                <div class="space-y-4">
                    <div class="space-y-1.5 text-xs">
                        @foreach ($suratByStatus as $row)
                            <div class="flex items-center justify-between py-1 border-b border-primary/[0.06] last:border-b-0">
                                <x-badge :status="$row['status']" />
                                <span class="font-mono font-bold text-ink tabular-nums">{{ $row['total'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    <div class="pt-3 border-t border-primary/[0.08] space-y-1.5 text-xs">
                        <p class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/60">Per Jenis Surat</p>
                        @foreach ($suratByJenis as $jenis)
                            <div class="flex items-center justify-between py-1">
                                <span class="text-ink truncate">{{ $jenis->nama }}</span>
                                <span class="font-mono font-bold text-primary tabular-nums">{{ $jenis->surat_count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            function initKadesStatistikCharts() {
                if (typeof Chart === 'undefined') return;

                const trenCanvas = document.getElementById('kades-statistik-tren');
                if (trenCanvas) {
                    if (trenCanvas._chartInstance) trenCanvas._chartInstance.destroy();
                    trenCanvas._chartInstance = new Chart(trenCanvas, {
                        type: 'line',
                        data: {
                            labels: @json($trendLabels),
                            datasets: [
                                {
                                    label: 'Laporan Warga',
                                    data: @json($trendLaporan),
                                    borderColor: '#1B5E3B',
                                    backgroundColor: 'rgba(27, 94, 59, 0.12)',
                                    fill: true,
                                    tension: 0.35,
                                },
                                {
                                    label: 'Pengajuan Surat',
                                    data: @json($trendSurat),
                                    borderColor: '#A7C957',
                                    backgroundColor: 'rgba(167, 201, 87, 0.15)',
                                    fill: true,
                                    tension: 0.35,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                        }
                    });
                    window.SigapMap?.observeChart(trenCanvas, trenCanvas._chartInstance);
                }

                const rtCanvas = document.getElementById('kades-rt-kinerja-chart');
                if (rtCanvas) {
                    if (rtCanvas._chartInstance) rtCanvas._chartInstance.destroy();
                    const rtRows = @json($rtPerformance);
                    if (rtRows.length) {
                        rtCanvas._chartInstance = new Chart(rtCanvas, {
                            type: 'bar',
                            data: {
                                labels: rtRows.map(r => r.nama),
                                datasets: [
                                    {
                                        label: 'Total Laporan',
                                        data: rtRows.map(r => r.laporan_total),
                                        backgroundColor: '#2C7A52',
                                        borderRadius: 6,
                                    },
                                    {
                                        label: 'Laporan Selesai',
                                        data: rtRows.map(r => r.laporan_selesai),
                                        backgroundColor: '#A7C957',
                                        borderRadius: 6,
                                    },
                                ],
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 11 } } } },
                                scales: { y: { beginAtZero: true, ticks: { precision: 0 } } },
                            },
                        });
                        window.SigapMap?.observeChart(rtCanvas, rtCanvas._chartInstance);
                    }
                }
            }

            window.__sigapHooks = window.__sigapHooks || {};
            window.__sigapHooks.kadesStatistik = initKadesStatistikCharts;
            if (!window.__sigapHooks.kadesStatistikBound) {
                window.__sigapHooks.kadesStatistikBound = true;
                document.addEventListener('DOMContentLoaded', () => window.__sigapHooks.kadesStatistik?.());
                document.addEventListener('livewire:navigated', () => window.__sigapHooks.kadesStatistik?.());
            }
            if (document.readyState !== 'loading') {
                initKadesStatistikCharts();
            }
        })();
    </script>
@endpush
