@extends('layouts.dashboard-rt')

@section('title', "Dashboard Ketua {$rtName} — SIGAP")
@section('page-title', "Dashboard Ketua {$rtName}")
@section('page-subtitle', 'Pantau aduan warga, verifikasi lapangan, penanganan RT, dan pengantar surat dalam satu layar')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
@endpush

@section('content')
    <div class="space-y-6" data-gsap="fade-up">
        {{-- Hero Panel Ketua RT --}}
        <div class="rounded-[22px] bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-5 sm:p-7 shadow-green flex flex-col lg:flex-row lg:items-center justify-between gap-5">
            <div class="space-y-1.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/15 text-xs font-semibold">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                    Wilayah Kerja {{ $rtName }}
                </span>
                <h2 class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest">
                    {{ $sapaan }}, {{ $rtUser->name }}
                </h2>
                <p class="text-sm text-white/85 max-w-2xl">
                    Saat ini terdapat <strong>{{ $stats['laporan_baru'] }}</strong> laporan baru menunggu verifikasi lapangan dan <strong>{{ $stats['surat_menunggu'] }}</strong> permohonan pengantar surat warga.
                </p>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5 shrink-0">
                <a
                    href="{{ route('rt.laporan.index') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] w-full sm:w-auto px-5 rounded-full bg-white text-primary font-semibold text-sm shadow-soft hover:bg-primary-softer transition-colors"
                >
                    <i data-lucide="clipboard-check" class="w-4 h-4"></i>
                    Verifikasi Laporan
                </a>
                <a
                    href="{{ route('rt.surat.index') }}"
                    wire:navigate
                    class="inline-flex items-center justify-center gap-2 min-h-[44px] w-full sm:w-auto px-5 rounded-full bg-white/15 text-white ring-1 ring-white/25 font-semibold text-sm hover:bg-white/25 transition-colors"
                >
                    <i data-lucide="file-check" class="w-4 h-4"></i>
                    Review Pengantar Surat
                </a>
            </div>
        </div>

        {{-- 4 Stat Cards (Mobile 1 col, Tablet 2 col, Desktop 4 col) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-5 shadow-green">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-[0.06em] text-white/80">Laporan Baru</span>
                    <span class="w-9 h-9 rounded-xl bg-white/15 flex items-center justify-center">
                        <i data-lucide="inbox" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="text-3xl font-extrabold font-heading mt-3 tabular-nums">{{ $stats['laporan_baru'] }}</p>
                <p class="text-xs text-white/80 mt-1">Menunggu verifikasi lapangan RT</p>
            </div>

            <div class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-[0.06em] text-primary/70">Diverifikasi</span>
                    <span class="w-9 h-9 rounded-xl bg-primary-light text-primary flex items-center justify-center">
                        <i data-lucide="check-square" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="text-3xl font-extrabold font-heading text-ink mt-3 tabular-nums">{{ $stats['laporan_diverifikasi'] }}</p>
                <p class="text-xs text-ink-soft mt-1">Siap ditangani atau diteruskan Kades</p>
            </div>

            <div class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-[0.06em] text-primary/70">Dalam Proses</span>
                    <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                        <i data-lucide="wrench" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="text-3xl font-extrabold font-heading text-ink mt-3 tabular-nums">{{ $stats['laporan_dalam_proses'] }}</p>
                <p class="text-xs text-ink-soft mt-1">Sedang dalam penanganan lapangan</p>
            </div>

            <div class="rounded-2xl bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.06] shadow-soft p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold uppercase tracking-[0.06em] text-primary/70">Selesai</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <i data-lucide="badge-check" class="w-4 h-4"></i>
                    </span>
                </div>
                <p class="text-3xl font-extrabold font-heading text-ink mt-3 tabular-nums">{{ $stats['laporan_selesai'] }}</p>
                <p class="text-xs text-ink-soft mt-1">Tuntas RT / tervalidasi Kades</p>
            </div>
        </div>

        {{-- Chart Tren 7 Hari (60%) + Peta Mini Laporan BARU (40%) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <x-card title="Tren Laporan 7 Hari Terakhir" subtitle="Frekuensi aduan warga masuk di {{ $rtName }}" class="lg:col-span-7">
                <div class="h-[200px] lg:h-[290px]">
                    <canvas id="rt-dashboard-chart" role="img" aria-label="Grafik tren laporan warga 7 hari terakhir di {{ $rtName }}"></canvas>
                </div>
            </x-card>

            <x-card title="Peta Aduan Baru" subtitle="Titik laporan berstatus Baru di {{ $rtName }}" class="lg:col-span-5">
                <div class="relative">
                    <div id="rt-dashboard-map" class="w-full h-[300px] md:h-[400px] lg:h-[290px] rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
                    <a
                        href="{{ route('rt.laporan.index') }}"
                        wire:navigate
                        class="md:hidden absolute top-2.5 right-2.5 z-[400] min-h-[36px] px-3 rounded-full bg-white/90 text-primary text-xs font-semibold shadow-soft ring-1 ring-primary/15 inline-flex items-center gap-1"
                    >
                        <i data-lucide="filter" class="w-3.5 h-3.5"></i>
                        Lihat Semua
                    </a>
                </div>
            </x-card>
        </div>

        {{-- Tabel Laporan Baru Terbaru --}}
        <x-card title="Laporan Baru Menunggu Verifikasi" subtitle="Maksimal 5 laporan terbaru berstatus Baru Masuk" :flush="true">
            <x-slot:actions>
                <x-button :href="route('rt.laporan.index')" :navigate="true" variant="ghost" size="sm" iconEnd="arrow-right">Semua Laporan</x-button>
            </x-slot:actions>

            @if ($laporanTerbaru->isEmpty())
                <x-empty-state icon="check-circle" title="Antrean laporan baru kosong" description="Semua laporan warga di {{ $rtName }} telah diverifikasi." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-[720px] w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3">Nomor</th>
                                <th class="px-6 py-3">Judul Aduan</th>
                                <th class="px-6 py-3">Kategori</th>
                                <th class="px-6 py-3">Pelapor</th>
                                <th class="px-6 py-3">Tanggal</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($laporanTerbaru as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-3.5 font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</td>
                                    <td class="px-6 py-3.5 font-semibold text-ink">{{ $item->judul }}</td>
                                    <td class="px-6 py-3.5 text-xs text-ink-soft">{{ $item->kategori?->nama ?? '-' }}</td>
                                    <td class="px-6 py-3.5 text-xs text-ink-soft">{{ $item->user?->name ?? '-' }}</td>
                                    <td class="px-6 py-3.5 text-xs text-ink-soft tabular-nums">{{ $item->created_at?->format('d M Y') }}</td>
                                    <td class="px-6 py-3.5 text-right">
                                        <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="primary" size="sm" icon="clipboard-check">Verifikasi</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden space-y-3 p-4">
                    @foreach ($laporanTerbaru as $item)
                        <div class="rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono text-xs font-bold text-primary">{{ $item->nomor_laporan }}</span>
                                <span class="text-[11px] text-ink-muted">{{ $item->created_at?->format('d M Y') }}</span>
                            </div>
                            <p class="font-semibold text-sm text-ink">{{ $item->judul }}</p>
                            <div class="grid grid-cols-2 gap-2 text-xs text-ink-soft">
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Kategori</span>{{ $item->kategori?->nama ?? '-' }}</div>
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Pelapor</span>{{ $item->user?->name ?? '-' }}</div>
                            </div>
                            <a href="{{ route('rt.laporan.show', $item) }}" wire:navigate class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-primary text-white text-sm font-semibold">
                                Verifikasi Laporan
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>

        {{-- Tabel Surat Menunggu Pengantar RT --}}
        <x-card title="Surat Menunggu Verifikasi Pengantar RT" subtitle="Total {{ $stats['surat_menunggu'] }} pengajuan warga siap ditinjau" :flush="true">
            <x-slot:actions>
                <x-button :href="route('rt.surat.index')" :navigate="true" variant="ghost" size="sm" iconEnd="arrow-right">Semua Surat</x-button>
            </x-slot:actions>

            @if ($suratMenunggu->isEmpty())
                <x-empty-state icon="file-check" title="Antrean pengantar surat bersih" description="Belum ada permohonan surat baru yang perlu ditinjau di {{ $rtName }}." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="min-w-[720px] w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3">Jenis Surat</th>
                                <th class="px-6 py-3">Pemohon</th>
                                <th class="px-6 py-3">Tanggal Ajuan</th>
                                <th class="px-6 py-3">Status</th>
                                <th class="px-6 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($suratMenunggu as $s)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-3.5 font-semibold text-ink">{{ $s->jenis?->nama ?? 'Surat Keterangan' }}</td>
                                    <td class="px-6 py-3.5 text-xs text-ink-soft">{{ $s->user?->name ?? ($s->data_isian['nama_pemohon'] ?? '-') }}</td>
                                    <td class="px-6 py-3.5 text-xs text-ink-soft tabular-nums">{{ ($s->tanggal_pengajuan ?? $s->created_at)?->format('d M Y') }}</td>
                                    <td class="px-6 py-3.5"><x-badge :status="$s->status" /></td>
                                    <td class="px-6 py-3.5 text-right">
                                        <x-button :href="route('rt.surat.show', $s)" :navigate="true" variant="outline" size="sm" icon="eye">Review</x-button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="md:hidden space-y-3 p-4">
                    @foreach ($suratMenunggu as $s)
                        <div class="rounded-2xl bg-primary-softer/60 ring-1 ring-primary/[0.08] p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-sm text-ink">{{ $s->jenis?->nama ?? 'Surat Keterangan' }}</span>
                                <x-badge :status="$s->status" />
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs text-ink-soft">
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Pemohon</span>{{ $s->user?->name ?? ($s->data_isian['nama_pemohon'] ?? '-') }}</div>
                                <div><span class="block text-[10.5px] uppercase text-ink-muted">Tanggal</span>{{ ($s->tanggal_pengajuan ?? $s->created_at)?->format('d M Y') }}</div>
                            </div>
                            <a href="{{ route('rt.surat.show', $s) }}" wire:navigate class="w-full min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-white ring-1 ring-primary/20 text-primary text-sm font-semibold">
                                Review Surat
                            </a>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script>
        (function () {
            function initRtDashboard() {
                const styles = getComputedStyle(document.documentElement);
                const primaryColor = styles.getPropertyValue('--color-primary').trim() || '#1B5E3B';
                const secondaryColor = styles.getPropertyValue('--color-secondary').trim() || '#A7C957';

                const canvas = document.getElementById('rt-dashboard-chart');
                if (canvas && typeof Chart !== 'undefined') {
                    if (canvas._chart) canvas._chart.destroy();
                    canvas._chart = new Chart(canvas, {
                        type: 'bar',
                        data: {
                            labels: @json($chartLabels),
                            datasets: [{
                                label: 'Laporan Masuk',
                                data: @json($chartValues),
                                backgroundColor: primaryColor,
                                borderRadius: 8,
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: { legend: { display: true, position: 'bottom' } },
                            scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                        }
                    });
                }

                const mapEl = document.getElementById('rt-dashboard-map');
                if (mapEl && typeof L !== 'undefined') {
                    if (mapEl._leafletMap) mapEl._leafletMap.remove();
                    const lat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
                    const lng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
                    const map = L.map(mapEl).setView([lat, lng], 15);
                    mapEl._leafletMap = map;
                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);

                    const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    const pins = @json($mapPins);
                    const bounds = [];
                    pins.forEach((p) => {
                        if (!p.lat || !p.lng) return;
                        bounds.push([p.lat, p.lng]);
                        L.circleMarker([p.lat, p.lng], {
                            radius: 8,
                            color: '#FFFFFF',
                            weight: 2,
                            fillColor: secondaryColor,
                            fillOpacity: 1
                        }).addTo(map).bindPopup(`<strong>${escapeHtml(p.nomor)}</strong><br>${escapeHtml(p.judul)}<br><a href="${p.url}">Buka Detail &rarr;</a>`);
                    });
                    if (bounds.length > 0) {
                        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
                    }
                    setTimeout(() => map.invalidateSize(), 200);
                }
            }

            document.addEventListener('DOMContentLoaded', initRtDashboard);
            document.addEventListener('livewire:navigated', initRtDashboard);
        })();
    </script>
@endpush
