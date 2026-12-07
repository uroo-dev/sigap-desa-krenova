@props([
    'features' => null,
])

@php
    $gisFeatures = $features ?? \App\Models\Wilayah::gisBoundaryFeatures();
@endphp

<script>
    window.__sigapGisFeatures = @json($gisFeatures);

    if (!window.SigapGisBoundaries) {
        window.SigapGisBoundaries = {
            styles: {
                desa: { color: '#0F3D26', weight: 2.2, opacity: 0.75, dashArray: '8 5', fillColor: '#1B5E3B', fillOpacity: 0.03 },
                dusun: { color: '#0F766E', weight: 2, opacity: 0.7, dashArray: '6 4', fillColor: '#14B8A6', fillOpacity: 0.05 },
                rw: { color: '#D97706', weight: 1.8, opacity: 0.7, dashArray: '3 3', fillColor: '#FBBF24', fillOpacity: 0.06 },
                rt: { color: '#1B5E3B', weight: 2, opacity: 0.72, dashArray: '5 5', fillColor: '#A7C957', fillOpacity: 0.10 },
                rtHighlight: { color: '#1B5E3B', weight: 2.8, opacity: 0.95, dashArray: '', fillColor: '#1B5E3B', fillOpacity: 0.18 },
            },

            esc(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            },

            pointInRing(lng, lat, ring) {
                if (!Array.isArray(ring) || ring.length < 3) return false;
                let inside = false;
                for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
                    const xi = Number(ring[i][0]), yi = Number(ring[i][1]);
                    const xj = Number(ring[j][0]), yj = Number(ring[j][1]);
                    if ((yi > lat) !== (yj > lat)) {
                        const intersectX = ((xj - xi) * (lat - yi)) / ((yj - yi) || 1e-12) + xi;
                        if (lng < intersectX) inside = !inside;
                    }
                }
                return inside;
            },

            pointInPolygonCoords(lng, lat, rings) {
                if (!Array.isArray(rings) || rings.length === 0) return false;
                if (!this.pointInRing(lng, lat, rings[0])) return false;
                for (let h = 1; h < rings.length; h++) {
                    if (this.pointInRing(lng, lat, rings[h])) return false;
                }
                return true;
            },

            geometryContains(geojson, lat, lng) {
                if (!geojson) return false;
                const geom = geojson.type === 'Feature' ? geojson.geometry : geojson;
                if (!geom || !geom.type || !Array.isArray(geom.coordinates)) return false;

                if (geom.type === 'Polygon') {
                    return this.pointInPolygonCoords(lng, lat, geom.coordinates);
                }
                if (geom.type === 'MultiPolygon') {
                    return geom.coordinates.some((poly) => this.pointInPolygonCoords(lng, lat, poly));
                }
                if (geom.type === 'FeatureCollection' && Array.isArray(geom.features)) {
                    return geom.features.some((f) => this.geometryContains(f, lat, lng));
                }
                return false;
            },

            render(map, options = {}) {
                if (!map || typeof L === 'undefined') return null;

                const features = Array.isArray(options.features)
                    ? options.features
                    : (window.__sigapGisFeatures || []);
                const highlightId = options.highlightRtId ? String(options.highlightRtId) : null;
                const interactive = options.interactive !== false;

                const group = L.featureGroup().addTo(map);
                const layersById = new Map();
                const rtFeatures = [];

                const tipeLabel = { desa: 'Desa', dusun: 'Dusun', rw: 'RW', rt: 'RT' };

                features.forEach((area) => {
                    if (!area || !area.geojson) return;
                    const tipe = String(area.tipe || 'rt').toLowerCase();
                    const isHighlighted = highlightId && String(area.id) === highlightId;
                    const baseStyle = isHighlighted
                        ? this.styles.rtHighlight
                        : (this.styles[tipe] || this.styles.rt);

                    try {
                        const layer = L.geoJSON(area.geojson, {
                            style: { ...baseStyle },
                            interactive,
                        });

                        if (interactive) {
                            const label = `${tipeLabel[tipe] || tipe.toUpperCase()}: ${this.esc(area.nama)}`;
                            layer.bindTooltip(label, { sticky: true, direction: 'top' });
                        }

                        layer.addTo(group);
                        layersById.set(String(area.id), { area, layer, tipe });
                        if (tipe === 'rt') {
                            rtFeatures.push(area);
                        }
                    } catch (_) {}
                });

                if (options.fitIfEmpty && group.getLayers().length > 0 && group.getBounds().isValid()) {
                    map.fitBounds(group.getBounds(), { padding: [24, 24], maxZoom: 16 });
                }

                const self = this;

                return {
                    group,
                    layersById,
                    rtFeatures,
                    highlightRt(rtId, panTo = false) {
                        const targetId = rtId ? String(rtId) : null;
                        layersById.forEach(({ area, layer, tipe }, id) => {
                            if (tipe !== 'rt') return;
                            const isTarget = targetId && id === targetId;
                            layer.setStyle(isTarget ? self.styles.rtHighlight : self.styles.rt);
                            if (isTarget && panTo && layer.getBounds && layer.getBounds().isValid()) {
                                map.fitBounds(layer.getBounds(), { padding: [24, 24], maxZoom: 17 });
                            }
                        });
                    },
                    findRtAt(lat, lng) {
                        return rtFeatures.find((area) => self.geometryContains(area.geojson, lat, lng)) || null;
                    },
                };
            },
        };
    }
</script>
