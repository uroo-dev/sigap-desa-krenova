import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';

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

const FAST_TILE_URL = 'https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png';
const FALLBACK_TILE_URL = 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';

window.SigapMap = {
    createFastTileLayer(options = {}) {
        let errorCount = 0;
        let switchedToFallback = false;

        const layer = L.tileLayer(FAST_TILE_URL, {
            subdomains: 'abcd',
            maxZoom: 20,
            updateWhenIdle: false,
            keepBuffer: 4,
            attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
            ...options,
        });

        layer.on('tileerror', () => {
            if (switchedToFallback) return;
            errorCount++;
            if (errorCount >= 3) {
                switchedToFallback = true;
                layer.setUrl(FALLBACK_TILE_URL);
            }
        });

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
};
