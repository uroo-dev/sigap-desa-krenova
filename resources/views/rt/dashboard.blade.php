@extends('layouts.dashboard-rt')

@section('title', "Dashboard Ketua {$rtName} — SIGAP")
@section('page-title', "Dashboard Ketua {$rtName}")
@section('page-subtitle', 'Pantau aduan warga, verifikasi lapangan, penanganan RT, dan pengantar surat dalam satu layar')

@section('content')
    <div
        x-data="{
            mobileTab: 'antrean',
            isDesktop: window.innerWidth >= 768
        }"
        @resize.window="isDesktop = window.innerWidth >= 768"
        x-effect="if (mobileTab === 'analitik') { setTimeout(() => { const mapEl = document.getElementById('rt-dashboard-map'); if (mapEl?._leafletMap) { mapEl._leafletMap.invalidateSize(); if (mapEl._leafletBounds?.length) mapEl._leafletMap.fitBounds(mapEl._leafletBounds, { padding: [30, 30], maxZoom: 17 }); } const c = document.getElementById('rt-dashboard-chart'); if (c?._chart) c._chart.resize(); }, 80); }"
        class="space-y-4 sm:space-y-5"
        data-gsap="fade-up"
    >
        {{-- 1. Hero Ringkas + 2-Side CTA Buttons di Mobile --}}
        <section class="rounded-[22px] bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white p-4 sm:p-6 shadow-green">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="inline-flex items-center gap-1.5 text-[10.5px] font-bold uppercase tracking-[0.08em] text-secondary-light">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                        <span>Wilayah Kerja {{ $rtName }}</span>
                    </div>
                    <h2 class="font-heading text-xl sm:text-2xl font-extrabold tracking-tightest text-white">
                        {{ $sapaan }}, {{ $rtUser->name }}
                    </h2>
                    <p class="text-xs sm:text-sm text-white/80">
                        <span class="font-semibold text-white tabular-nums">{{ number_format($stats['laporan_baru']) }}</span> laporan baru ·
                        <span class="font-semibold text-white tabular-nums">{{ number_format($stats['surat_menunggu']) }}</span> pengantar surat menunggu
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 shrink-0">
                    <x-button :href="route('rt.laporan.index')" :navigate="true" variant="secondary" size="md" icon="clipboard-check" class="justify-center">
                        <span class="hidden sm:inline">Verifikasi Laporan</span>
                        <span class="sm:hidden">Verifikasi</span>
                    </x-button>
                    <x-button :href="route('rt.surat.index')" :navigate="true" variant="outline" size="md" icon="file-check" class="bg-white/95 border-0 justify-center">
                        <span class="hidden sm:inline">Review Pengantar Surat</span>
                        <span class="sm:hidden">Review Surat</span>
                    </x-button>
                </div>
            </div>
        </section>

        {{-- 2. Stat Cards: 2-Side Horizontal Ringkas di Mobile, 4 Kolom di Desktop --}}
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green px-3 py-2.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 transition-all duration-200 hover:-translate-y-0.5">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-white/15 text-white flex items-center justify-center shrink-0">
                    <i data-lucide="inbox" class="w-4 h-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] sm:text-xs font-medium text-white/80 truncate">Laporan Baru</p>
                    <p class="font-heading text-lg sm:text-2xl font-extrabold tracking-tightest tabular-nums text-white leading-tight">
                        {{ number_format($stats['laporan_baru']) }}
                    </p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft px-3 py-2.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-primary-light text-primary flex items-center justify-center shrink-0">
                    <i data-lucide="check-square" class="w-4 h-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] sm:text-xs font-medium text-ink-soft truncate">Diverifikasi</p>
                    <p class="font-heading text-lg sm:text-2xl font-extrabold tracking-tightest tabular-nums text-ink leading-tight">
                        {{ number_format($stats['laporan_diverifikasi']) }}
                    </p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft px-3 py-2.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-warning/10 text-warning flex items-center justify-center shrink-0">
                    <i data-lucide="wrench" class="w-4 h-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] sm:text-xs font-medium text-ink-soft truncate">Dalam Proses</p>
                    <p class="font-heading text-lg sm:text-2xl font-extrabold tracking-tightest tabular-nums text-ink leading-tight">
                        {{ number_format($stats['laporan_dalam_proses']) }}
                    </p>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-black/[0.04] shadow-soft px-3 py-2.5 sm:p-4 flex items-center gap-2.5 sm:gap-3 transition-all duration-200 hover:-translate-y-0.5 hover:shadow-lift">
                <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-success/10 text-success flex items-center justify-center shrink-0">
                    <i data-lucide="badge-check" class="w-4 h-4"></i>
                </div>
                <div class="min-w-0">
                    <p class="text-[11px] sm:text-xs font-medium text-ink-soft truncate">Selesai</p>
                    <p class="font-heading text-lg sm:text-2xl font-extrabold tracking-tightest tabular-nums text-ink leading-tight">
                        {{ number_format($stats['laporan_selesai']) }}
                    </p>
                </div>
            </div>
        </section>

        {{-- 3. Segmented Tab Switcher Mobile (Mencegah layar penuh & scroll panjang) --}}
        <div class="grid md:hidden grid-cols-3 gap-1 p-1 rounded-full bg-white/85 ring-1 ring-primary/[0.08] shadow-soft text-xs font-semibold">
            <button
                type="button"
                @click="mobileTab = 'antrean'"
                :class="mobileTab === 'antrean' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Laporan ({{ $laporanTerbaru->count() }})
            </button>
            <button
                type="button"
                @click="mobileTab = 'surat'"
                :class="mobileTab === 'surat' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Surat ({{ $suratMenunggu->count() }})
            </button>
            <button
                type="button"
                @click="mobileTab = 'analitik'"
                :class="mobileTab === 'analitik' ? 'bg-primary text-white shadow-sm' : 'text-ink-soft'"
                class="py-2 rounded-full transition cursor-pointer"
            >
                Grafik &amp; Peta
            </button>
        </div>

        {{-- 4. Chart Tren 7 Hari + Peta Mini Laporan BARU --}}
        <div x-show="isDesktop || mobileTab === 'analitik'" class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-5">
            <x-card title="Tren Laporan 7 Hari Terakhir" subtitle="Frekuensi aduan warga masuk di {{ $rtName }}" class="lg:col-span-7">
                <div class="h-[200px] lg:h-[290px]">
                    <canvas id="rt-dashboard-chart" role="img" aria-label="Grafik tren laporan warga 7 hari terakhir di {{ $rtName }}"></canvas>
                </div>
            </x-card>

            <x-card title="Peta Aduan Baru" subtitle="Titik laporan berstatus Baru di {{ $rtName }}" class="lg:col-span-5">
                <div class="relative">
                    <div id="rt-dashboard-map" class="w-full h-[260px] md:h-[360px] lg:h-[290px] rounded-2xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
                    <a
                        href="{{ route('rt.laporan.index') }}"
                        wire:navigate
                        class="md:hidden absolute top-2.5 right-2.5 z-[400] min-h-[34px] px-3 rounded-full bg-white/95 text-primary text-xs font-semibold shadow-soft ring-1 ring-primary/15 inline-flex items-center gap-1"
                    >
                        <i data-lucide="list" class="w-3.5 h-3.5"></i>
                        Semua
                    </a>
                </div>
            </x-card>
        </div>

        {{-- 5. Antrean Laporan Baru Menunggu Verifikasi --}}
        <div x-show="isDesktop || mobileTab === 'antrean'">
            <x-card title="Laporan Baru Menunggu Verifikasi" :flush="true">
                <x-slot:actions>
                    <x-button :href="route('rt.laporan.index')" :navigate="true" variant="ghost" size="sm" iconEnd="arrow-right">Semua</x-button>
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

                    {{-- Mobile Ultra-Clean List: Hanya Judul + Nomor + Tombol Verifikasi --}}
                    <div class="md:hidden divide-y divide-primary/[0.06]">
                        @foreach ($laporanTerbaru as $item)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-heading font-bold text-sm text-ink truncate">{{ $item->judul }}</p>
                                    <p class="font-mono text-[11px] font-semibold text-primary mt-0.5">{{ $item->nomor_laporan }}</p>
                                </div>
                                <x-button :href="route('rt.laporan.show', $item)" :navigate="true" variant="primary" size="sm" class="shrink-0">
                                    Verifikasi
                                </x-button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>

        {{-- 6. Antrean Surat Menunggu Pengantar RT --}}
        <div x-show="isDesktop || mobileTab === 'surat'">
            <x-card title="Surat Menunggu Verifikasi Pengantar RT" :flush="true">
                <x-slot:actions>
                    <x-button :href="route('rt.surat.index')" :navigate="true" variant="ghost" size="sm" iconEnd="arrow-right">Semua</x-button>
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

                    {{-- Mobile Ultra-Clean List: Hanya Judul + Status + Tombol Review --}}
                    <div class="md:hidden divide-y divide-primary/[0.06]">
                        @foreach ($suratMenunggu as $s)
                            <div class="px-4 py-3 flex items-center justify-between gap-3">
                                <div class="min-w-0 flex-1">
                                    <p class="font-heading font-bold text-sm text-ink truncate">{{ $s->jenis?->nama ?? 'Surat Keterangan' }}</p>
                                    <div class="mt-1">
                                        <x-badge :status="$s->status" />
                                    </div>
                                </div>
                                <x-button :href="route('rt.surat.show', $s)" :navigate="true" variant="outline" size="sm" class="shrink-0">
                                    Review
                                </x-button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-card>
        </div>
    </div>
@endsection

@push('scripts')
    <x-gis-boundaries />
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
                    window.SigapMap?.observeChart(canvas, canvas._chart);
                }

                const mapEl = document.getElementById('rt-dashboard-map');
                if (mapEl && typeof L !== 'undefined') {
                    if (mapEl._leafletMap) mapEl._leafletMap.remove();
                    const lat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
                    const lng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
                    const map = L.map(mapEl).setView([lat, lng], 15);
                    mapEl._leafletMap = map;
                    window.SigapMap?.addBaseLayer(map);

                    const gisOverlay = window.SigapGisBoundaries?.render(map, {
                        highlightRtId: @json($rtUser->rt_id),
                        interactive: true,
                    });

                    const escapeHtml = (s) => String(s || '').replace(/[&<>"']/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
                    const pins = @json($mapPins);
                    const bounds = [];
                    pins.forEach((p) => {
                        if (!p.lat || !p.lng) return;
                        bounds.push([p.lat, p.lng]);
                        const pinColor = p.warna || secondaryColor;
                        const marker = L.circleMarker([p.lat, p.lng], {
                            radius: 8,
                            color: '#FFFFFF',
                            weight: 2,
                            fillColor: pinColor,
                            fillOpacity: 1
                        }).addTo(map).bindPopup(
                            `<div style="min-width:200px;font-family:sans-serif;font-size:12px;line-height:1.45;">
                                ${p.foto_url ? `<div style="margin-bottom:6px;"><img src="${escapeHtml(p.foto_url)}" alt="${escapeHtml(p.judul)}" style="width:100%;height:84px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;" /></div>` : ''}
                                <strong style="color:#0F1A14;">${escapeHtml(p.nomor)}</strong><br>
                                <span style="color:#374151;">${escapeHtml(p.judul)}</span><br>
                                <a href="${escapeHtml(p.url)}" style="display:inline-block;margin-top:6px;color:#1B5E3B;font-weight:600;text-decoration:none;">Buka Detail &rarr;</a>
                            </div>`
                        );
                        window.SigapMap?.bindIssueTooltip(marker, {
                            fotoUrl: p.foto_url,
                            judul: p.judul,
                            nomor: p.nomor,
                            statusLabel: p.status_label || 'Baru Masuk',
                            kategori: p.kategori,
                            color: pinColor,
                            poin: p.poin_laporan,
                        });
                    });
                    if (bounds.length > 0) {
                        mapEl._leafletBounds = bounds;
                        map.fitBounds(bounds, { padding: [30, 30], maxZoom: 17 });
                    } else if (gisOverlay?.layersById?.has(String(@json($rtUser->rt_id)))) {
                        const rtLayer = gisOverlay.layersById.get(String(@json($rtUser->rt_id)))?.layer;
                        if (rtLayer?.getBounds?.().isValid()) {
                            map.fitBounds(rtLayer.getBounds(), { padding: [24, 24], maxZoom: 17 });
                        }
                    } else if (gisOverlay?.group?.getBounds?.().isValid()) {
                        map.fitBounds(gisOverlay.group.getBounds(), { padding: [24, 24], maxZoom: 16 });
                    }
                    setTimeout(() => map.invalidateSize(), 120);
                }
            }

            window.__sigapHooks = window.__sigapHooks || {};
            if (!window.__sigapHooks.rtDashboard) {
                window.__sigapHooks.rtDashboard = initRtDashboard;
                document.addEventListener('DOMContentLoaded', () => window.__sigapHooks.rtDashboard?.());
                document.addEventListener('livewire:navigated', () => window.__sigapHooks.rtDashboard?.());
            } else {
                window.__sigapHooks.rtDashboard = initRtDashboard;
            }
        })();
    </script>
@endpush
