@extends('layouts.app')

@section('title', 'Peta Wilayah Desa — SIGAP')

@section('content')
    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6 flex flex-col lg:flex-row lg:items-end justify-between gap-4" data-gsap="fade-up">
            <div>
                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">PEMETAAN SPASIAL</span>
                <h1 class="font-heading text-[28px] font-extrabold tracking-tightest text-ink mt-2">Peta Wilayah &amp; Fasilitas Desa</h1>
                <p class="text-sm text-[#283830] mt-1">
                    Visualisasi spasial batas {{ $desa?->nama ?? 'desa' }} (Dusun, RW, RT) beserta sebaran fasilitas umum desa.
                </p>
            </div>

            {{-- Kontrol Layer Peta Publik --}}
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-primary/18 shadow-soft cursor-pointer font-medium text-[#283830]">
                    <input type="checkbox" id="layer-toggle-dusun" checked class="rounded border-primary/30 text-primary">
                    <span>Dusun ({{ $dusun->count() }})</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-primary/18 shadow-soft cursor-pointer font-medium text-[#283830]">
                    <input type="checkbox" id="layer-toggle-rw" checked class="rounded border-primary/30 text-primary">
                    <span>RW ({{ $rw->count() }})</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-primary/18 shadow-soft cursor-pointer font-medium text-[#283830]">
                    <input type="checkbox" id="layer-toggle-rt" checked class="rounded border-primary/30 text-primary">
                    <span>RT ({{ $rt->count() }})</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-blue-500/25 shadow-soft cursor-pointer font-medium text-[#283830]">
                    <input type="checkbox" id="layer-toggle-fasilitas" checked class="rounded border-blue-500/30 text-blue-600">
                    <span>Fasilitas ({{ $fasilitas->count() }})</span>
                </label>
                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white ring-1 ring-amber-500/30 shadow-soft cursor-pointer font-medium text-[#283830]">
                    <input type="checkbox" id="layer-toggle-laporan" checked class="rounded border-amber-500/35 text-amber-600">
                    <span>Laporan Masalah ({{ ($laporan ?? collect())->count() }})</span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            <div class="lg:col-span-8" data-gsap="fade-up">
                <x-card :flush="true">
                    <div id="sigap-public-map" class="w-full h-[460px] lg:h-[580px] bg-primary-softer"></div>
                </x-card>
            </div>

            <div class="lg:col-span-4" data-gsap="fade-up">
                <x-card title="Daftar Wilayah RT" subtitle="{{ $rt->count() }} wilayah RT terdaftar">
                    @if ($rt->isEmpty())
                        <x-empty-state
                            icon="map-pin"
                            title="Data RT belum tersedia"
                            description="Admin dapat menambahkan wilayah dan data GeoJSON melalui panel Admin."
                        />
                    @else
                        <div class="space-y-2.5 max-h-[480px] overflow-y-auto pr-1">
                            @foreach ($rt as $item)
                                <button
                                    type="button"
                                    onclick="window.focusSigapRt && window.focusSigapRt({{ $item->id }})"
                                    class="w-full text-left p-3.5 rounded-[12px] bg-primary-softer/50 ring-1 ring-primary/[0.06] hover:bg-primary-light/60 hover:-translate-y-0.5 transition-all flex items-center justify-between gap-3 cursor-pointer"
                                >
                                    <div>
                                        <p class="font-heading text-sm font-bold text-ink">{{ $item->nama }}</p>
                                        <p class="text-xs text-ink-soft">
                                            {{ $item->parent?->nama ?? 'Induk belum diatur' }}
                                            @if ($item->dusun) · {{ $item->dusun->nama }} @endif
                                            @if ($item->kode) · {{ $item->kode }} @endif
                                        </p>
                                        <p class="text-[11px] text-primary/80 mt-0.5">
                                            {{ number_format($item->warga_count) }} warga
                                            @if ($item->luas_ha) · {{ number_format((float) $item->luas_ha, 2) }} ha @endif
                                        </p>
                                    </div>
                                    <x-badge :tone="$item->geojson ? 'success' : 'neutral'">
                                        {{ $item->geojson ? 'GeoJSON' : 'Kosong' }}
                                    </x-badge>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </x-card>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const initPublicMap = () => {
                const container = document.getElementById('sigap-public-map');
                if (!container || typeof L === 'undefined') return;
                if (container._leafletMap) {
                    container._leafletMap.remove();
                    container._leafletMap = null;
                }

                const esc = (s) => String(s ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');

                const defaultLat = {{ (float) pengaturan('koordinat_lat', -7.150975) }};
                const defaultLng = {{ (float) pengaturan('koordinat_lng', 110.140259) }};
                const defaultZoom = {{ (int) pengaturan('zoom_default', 14) }};
                const map = L.map(container).setView([defaultLat, defaultLng], defaultZoom);
                container._leafletMap = map;
                window.SigapMap?.addBaseLayer(map);

            const dusunData = @json($dusun ?? []);
            const rwData = @json($rw ?? []);
            const rtData = @json($rt);
            const fasilitasData = @json($fasilitas ?? []);
            const laporanData = @json($laporan ?? []);
            const layersById = {};

            const dusunLayer = L.featureGroup().addTo(map);
            const rwLayer = L.featureGroup().addTo(map);
            const rtLayer = L.featureGroup().addTo(map);
            const fasilitasLayer = L.featureGroup().addTo(map);
            const laporanLayer = L.featureGroup().addTo(map);
            const boundsGroup = L.featureGroup();

            dusunData.forEach((item) => {
                if (!item.geojson) return;
                try {
                    const layer = L.geoJSON(item.geojson, {
                        style: { color: '#0F766E', weight: 2.5, dashArray: '6,4', fillColor: '#14B8A6', fillOpacity: 0.1 }
                    }).bindPopup(`<strong>Dusun: ${esc(item.nama)}</strong>`);
                    layer.addTo(dusunLayer);
                    layer.addTo(boundsGroup);
                } catch (e) {}
            });

            rwData.forEach((item) => {
                if (!item.geojson) return;
                try {
                    const layer = L.geoJSON(item.geojson, {
                        style: { color: '#D97706', weight: 2, dashArray: '3,3', fillColor: '#FBBF24', fillOpacity: 0.12 }
                    }).bindPopup(`<strong>${esc(item.nama)}</strong>`);
                    layer.addTo(rwLayer);
                    layer.addTo(boundsGroup);
                } catch (e) {}
            });

            rtData.forEach((item) => {
                if (!item.geojson) return;
                try {
                    const layer = L.geoJSON(item.geojson, {
                        style: { color: '#1B5E3B', weight: 2, fillColor: '#A7C957', fillOpacity: 0.28 }
                    }).bindPopup(`<strong>${esc(item.nama)}</strong><br><small>${Number(item.warga_count || 0)} warga terdata</small>`);
                    layer.addTo(rtLayer);
                    layer.addTo(boundsGroup);
                    layersById[item.id] = layer;
                } catch (e) {}
            });

            fasilitasData.forEach((f) => {
                if (!f.latitude || !f.longitude) return;
                const marker = L.circleMarker([f.latitude, f.longitude], {
                    radius: 7,
                    color: '#2563EB',
                    fillColor: '#2563EB',
                    fillOpacity: 0.85,
                    weight: 2,
                }).bindPopup(`<strong>${esc(f.nama)}</strong><br><small>${esc(f.kategori_label || f.kategori)} · Kondisi: ${esc(f.kondisi)}</small>`);
                marker.addTo(fasilitasLayer);
                marker.addTo(boundsGroup);
            });

            laporanData.forEach((l) => {
                if (!l.latitude || !l.longitude) return;
                const pinColor = l.warna || '#E08A1E';
                const marker = L.circleMarker([Number(l.latitude), Number(l.longitude)], {
                    radius: 8,
                    color: '#FFFFFF',
                    fillColor: pinColor,
                    fillOpacity: 0.95,
                    weight: 2.5,
                }).bindPopup(
                    `<div style="min-width:220px;font-family:Inter,sans-serif;font-size:12px;line-height:1.45;">
                        ${l.foto_url ? `<div style="margin-bottom:6px;"><img src="${esc(l.foto_url)}" alt="${esc(l.judul)}" style="width:100%;height:88px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;" /></div>` : ''}
                        <div style="font-weight:700;color:${esc(pinColor)};font-size:11px;">${esc(l.kategori)} · ${esc(l.status_label)}</div>
                        <div style="font-weight:700;color:#0F1A14;margin:3px 0;">${esc(l.judul)}</div>
                        <div style="color:#5B6670;font-size:11px;margin-bottom:6px;">${esc(l.lokasi)}</div>
                        <a href="${esc(l.url)}" style="display:inline-block;padding:4px 10px;border-radius:999px;background:#1B5E3B;color:#fff;font-weight:600;text-decoration:none;font-size:11px;">Lihat Detail &rarr;</a>
                    </div>`
                );
                window.SigapMap?.bindIssueTooltip(marker, {
                    fotoUrl: l.foto_url,
                    judul: l.judul,
                    nomor: l.nomor,
                    statusLabel: l.status_label,
                    kategori: l.kategori,
                    rt: l.rt,
                    color: pinColor,
                    poin: l.poin_laporan,
                });
                marker.addTo(laporanLayer);
                marker.addTo(boundsGroup);
            });

            [
                ['layer-toggle-dusun', dusunLayer],
                ['layer-toggle-rw', rwLayer],
                ['layer-toggle-rt', rtLayer],
                ['layer-toggle-fasilitas', fasilitasLayer],
                ['layer-toggle-laporan', laporanLayer],
            ].forEach(([id, grp]) => {
                document.getElementById(id)?.addEventListener('change', (e) => {
                    if (e.target.checked) grp.addTo(map);
                    else map.removeLayer(grp);
                });
            });

            if (boundsGroup.getLayers().length > 0) {
                map.fitBounds(boundsGroup.getBounds(), { padding: [24, 24] });
            }

                window.focusSigapRt = (id) => {
                    const target = layersById[id];
                    if (target) {
                        map.fitBounds(target.getBounds(), { padding: [32, 32] });
                        target.openPopup();
                    }
                };
            };

            document.addEventListener('DOMContentLoaded', initPublicMap);
            document.addEventListener('livewire:navigated', initPublicMap);
        })();
    </script>
@endpush
