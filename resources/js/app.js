import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import './scroll-animations.js';

import L from 'leaflet';
import { MarkerClusterGroup, MarkerCluster } from 'leaflet.markercluster';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import Chart from 'chart.js/auto';

// Pastikan ikon marker default Leaflet selalu ter-resolve benar pada build Vite.
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

L.MarkerClusterGroup = MarkerClusterGroup;
L.MarkerCluster = MarkerCluster;
L.markerClusterGroup = (options) => new MarkerClusterGroup(options);

window.L = L;
window.Chart = Chart;

// Tile grid SVG ringan sebagai fallback terakhir bila koneksi offline atau terblokir firewall
const OFFLINE_GRID_SVG = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
    '<svg xmlns="http://www.w3.org/2000/svg" width="256" height="256" viewBox="0 0 256 256">'
    + '<rect width="256" height="256" fill="#F0F6F1"/>'
    + '<path d="M256 0H0v256" fill="none" stroke="#1B5E3B" stroke-opacity="0.08" stroke-width="1"/>'
    + '<path d="M128 0v256M0 128h256" fill="none" stroke="#1B5E3B" stroke-opacity="0.04" stroke-width="1" stroke-dasharray="4 4"/>'
    + '</svg>'
);

// Seluruh penyedia peta di bawah 100% gratis, legal, & TIDAK memerlukan API Key apa pun.
const TILE_PROVIDERS = {
    osm: {
        url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
        maxNativeZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
    },
    esri_street: {
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
        maxNativeZoom: 19,
        attribution: 'Tiles &copy; Esri &mdash; Open GIS',
    },
    esri_topo: {
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Topo_Map/MapServer/tile/{z}/{y}/{x}',
        maxNativeZoom: 19,
        attribution: 'Tiles &copy; Esri &mdash; Topographic',
    },
    esri_sat: {
        url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        maxNativeZoom: 18,
        attribution: 'Tiles &copy; Esri World Imagery',
    },
};

window.SigapMap = {
    getProviderChain() {
        const preferred = String(window.SigapMapDefaultProvider || 'osm');
        const order = [preferred, 'osm', 'esri_street', 'esri_topo'];
        const unique = [...new Set(order)].filter((key) => TILE_PROVIDERS[key]);

        return unique.map((key) => TILE_PROVIDERS[key]);
    },

    createFastTileLayer(options = {}) {
        const chain = options.url
            ? [{ url: options.url, maxNativeZoom: options.maxNativeZoom ?? 19, attribution: options.attribution ?? '' }, ...this.getProviderChain()]
            : this.getProviderChain();

        let providerIdx = 0;
        let errorCount = 0;
        let hasLoadedTile = false;
        let stallTimer = null;

        const first = chain[0] || TILE_PROVIDERS.osm;

        const layer = L.tileLayer(first.url, {
            maxZoom: 20,
            maxNativeZoom: first.maxNativeZoom,
            detectRetina: false,
            updateWhenIdle: false,
            updateWhenZooming: false,
            keepBuffer: 1,
            attribution: first.attribution,
            ...options,
        });

        const clearStallTimer = () => {
            if (stallTimer) {
                clearTimeout(stallTimer);
                stallTimer = null;
            }
        };

        const switchNextProvider = () => {
            clearStallTimer();
            errorCount = 0;
            providerIdx++;

            if (providerIdx < chain.length) {
                const next = chain[providerIdx];
                layer.options.maxNativeZoom = next.maxNativeZoom;
                layer.setUrl(next.url);
                startStallWatchdog();
            } else {
                // Fallback paling akhir agar UI peta tidak pernah hang atau menampilkan error API key
                layer.options.maxNativeZoom = 20;
                layer.setUrl(OFFLINE_GRID_SVG);
            }
        };

        const startStallWatchdog = () => {
            clearStallTimer();
            if (hasLoadedTile || providerIdx >= chain.length) return;
            stallTimer = setTimeout(() => {
                if (!hasLoadedTile) {
                    switchNextProvider();
                }
            }, 2200);
        };

        layer.on('loading', () => {
            if (!hasLoadedTile) {
                startStallWatchdog();
            }
        });

        layer.on('tileload', () => {
            hasLoadedTile = true;
            errorCount = 0;
            clearStallTimer();
        });

        layer.on('tileerror', () => {
            if (providerIdx >= chain.length) return;
            errorCount++;
            if (errorCount >= 2 || !hasLoadedTile) {
                if (errorCount >= 2) {
                    switchNextProvider();
                }
            }
        });

        layer.on('remove', clearStallTimer);

        return layer;
    },

    addBaseLayer(map, options = {}) {
        if (!map) return null;
        const layer = this.createFastTileLayer(options);
        layer.addTo(map);
        this.observeContainer(map);
        return layer;
    },

    observeContainer(map) {
        const container = map?.getContainer?.();
        if (!container || typeof ResizeObserver === 'undefined') return;

        if (container._sigapResizeObserver) {
            container._sigapResizeObserver.disconnect();
        }

        let rafId = null;
        const observer = new ResizeObserver(() => {
            if (container.offsetWidth === 0 || container.offsetHeight === 0) return;
            if (rafId) cancelAnimationFrame(rafId);
            rafId = requestAnimationFrame(() => {
                map.invalidateSize({ animate: false });
            });
        });

        observer.observe(container);
        container._sigapResizeObserver = observer;

        const originalRemove = map.remove.bind(map);
        map.remove = () => {
            observer.disconnect();
            delete container._sigapResizeObserver;
            return originalRemove();
        };
    },

    observeChart(canvas, chart) {
        if (!canvas || !chart || typeof ResizeObserver === 'undefined') return;
        const wrapper = canvas.parentElement || canvas;
        if (canvas._sigapChartObserver) {
            canvas._sigapChartObserver.disconnect();
        }
        const observer = new ResizeObserver(() => {
            if (wrapper.offsetWidth > 0 && wrapper.offsetHeight > 0) {
                chart.resize();
            }
        });
        observer.observe(wrapper);
        canvas._sigapChartObserver = observer;
    },

    escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    },

    buildIssueHoverHtml({ fotoUrl, judul, nomor, statusLabel, kategori, rt, color, poin } = {}) {
        const esc = this.escapeHtml;
        const badgeColor = esc(color || '#1B5E3B');
        const poinCount = Number(poin || 0);
        const subParts = [kategori, rt, poinCount > 1 ? `${poinCount} Poin` : null]
            .filter((v) => v && String(v).trim() !== '' && v !== '-');
        const mediaHtml = fotoUrl
            ? `<img src="${esc(fotoUrl)}" alt="${esc(judul || 'Foto laporan')}" class="sigap-map-hover-img" loading="eager">`
            : `<div class="sigap-map-hover-empty">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/></svg>
                    <span>Belum ada foto lampiran</span>
               </div>`;

        return `
            <div class="sigap-map-hover-card">
                <div class="sigap-map-hover-media">
                    ${mediaHtml}
                    ${statusLabel ? `<span class="sigap-map-hover-badge" style="background:${badgeColor};">${esc(statusLabel)}</span>` : ''}
                </div>
                <div class="sigap-map-hover-body">
                    ${nomor ? `<div class="sigap-map-hover-meta">${esc(nomor)}</div>` : ''}
                    <div class="sigap-map-hover-title">${esc(judul || 'Laporan Warga')}</div>
                    ${subParts.length ? `<div class="sigap-map-hover-sub">${esc(subParts.join(' · '))}</div>` : ''}
                </div>
            </div>
        `;
    },

    bindIssueTooltip(layer, options = {}) {
        if (!layer || typeof layer.bindTooltip !== 'function') return layer;
        layer.bindTooltip(this.buildIssueHoverHtml(options), {
            direction: 'top',
            offset: [0, -10],
            opacity: 1,
            className: 'sigap-map-photo-tooltip',
            sticky: false,
        });
        return layer;
    },
};
