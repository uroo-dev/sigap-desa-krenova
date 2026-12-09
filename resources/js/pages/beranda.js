/*
 * Beranda — peta GIS showcase & coverflow Kabar/Agenda Desa.
 * Data dari server dibaca dari <script type="application/json" id="beranda-page-data">.
 */

function readJsonScript(id) {
    var node = document.getElementById(id);
    if (!node) return null;

    try {
        return JSON.parse(node.textContent || 'null');
    } catch (error) {
        return null;
    }
}

function initGisShowcase() {
    var el = document.getElementById('gis-showcase-map');
    var fallback = document.getElementById('gis-showcase-fallback');

    if (!el || el.dataset.gisReady === '1' || typeof L === 'undefined') return;

    var data = readJsonScript('beranda-page-data') || {};
    var koordinat = data.koordinat || {};
    var desaNama = data.desaNama || '';
    var defaultLat = parseFloat(koordinat.lat);
    var defaultLng = parseFloat(koordinat.lng);
    var defaultZoom = parseInt(koordinat.zoom, 10);

    if (!isFinite(defaultLat)) defaultLat = -7.150975;
    if (!isFinite(defaultLng)) defaultLng = 110.140259;
    if (!isFinite(defaultZoom)) defaultZoom = 14;

    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    try {
        if (el._leafletMap) {
            el._leafletMap.remove();
        }

        var map = L.map(el, {
            scrollWheelZoom: false,
            zoomControl: true,
            attributionControl: true
        }).setView([defaultLat, defaultLng], defaultZoom);

        el._leafletMap = map;

        if (window.SigapMap && typeof window.SigapMap.addBaseLayer === 'function') {
            window.SigapMap.addBaseLayer(map);
        } else {
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        var group = L.featureGroup().addTo(map);

        var desaGeo = data.desaGeojson;
        var rtData = data.rt || [];
        var fasilitasData = data.fasilitas || [];
        var laporanData = data.laporan || [];

        function addBoundary(geojson, style, popup) {
            try {
                L.geoJSON(geojson, { style: style }).bindPopup(popup).addTo(group);
            } catch (error) {
                /* abaikan error */
            }
        }

        if (desaGeo) {
            addBoundary(desaGeo, { color: '#1B5E3B', weight: 3, fillColor: '#A7C957', fillOpacity: 0.10 },
                '<strong>' + (desaNama || 'Desa') + '</strong>');
        }

        rtData.forEach(function (item) {
            if (!item.geojson) return;
            addBoundary(item.geojson, { color: '#1B5E3B', weight: 2, fillColor: '#A7C957', fillOpacity: 0.22 },
                '<strong>' + (item.nama || 'RT') + '</strong>');
        });

        fasilitasData.forEach(function (fasilitas) {
            if (fasilitas.latitude == null || fasilitas.longitude == null) return;
            L.circleMarker([fasilitas.latitude, fasilitas.longitude], {
                radius: 6, color: '#2563EB', fillColor: '#2563EB', fillOpacity: 0.85, weight: 2
            }).bindPopup('<strong>' + (fasilitas.nama || 'Fasilitas') + '</strong>' +
                (fasilitas.kategori ? '<br><small>' + fasilitas.kategori + '</small>' : '')).addTo(group);
        });

        laporanData.forEach(function (lap) {
            if (lap.latitude == null || lap.longitude == null) return;
            var pinColor = lap.warna || '#E08A1E';
            var marker = L.circleMarker([lap.latitude, lap.longitude], {
                radius: 7,
                color: '#FFFFFF',
                fillColor: pinColor,
                fillOpacity: 0.95,
                weight: 2,
            }).bindPopup(
                '<strong>' + (lap.judul || 'Laporan Warga') + '</strong>' +
                (lap.status_label ? '<br><small>' + lap.status_label + '</small>' : '') +
                (lap.url ? '<br><a href="' + lap.url + '" style="color:#1B5E3B;font-weight:600;">Lihat Detail &rarr;</a>' : '')
            ).addTo(group);

            if (window.SigapMap && typeof window.SigapMap.bindIssueTooltip === 'function') {
                window.SigapMap.bindIssueTooltip(marker, {
                    fotoUrl: lap.foto_url || null,
                    judul: lap.judul,
                    nomor: lap.nomor,
                    statusLabel: lap.status_label,
                    kategori: lap.kategori,
                    rt: lap.rt,
                    color: pinColor,
                    poin: lap.poin_laporan,
                });
            }
        });

        L.circleMarker([defaultLat, defaultLng], {
            radius: 7, color: '#0F3D26', fillColor: '#1B5E3B', fillOpacity: 0.95, weight: 2
        }).bindPopup('<strong>Kantor Desa' + (desaNama ? ' ' + desaNama : '') + '</strong>').addTo(map);

        if (group.getLayers().length > 0) {
            try {
                map.fitBounds(group.getBounds(), { padding: [24, 24], animate: !reduced, maxZoom: 16 });
            } catch (error) {
                /* ignore */
            }
        }

        function refreshSize() {
            try {
                map.invalidateSize();
            } catch (error) {
                /* ignore */
            }
        }

        window.requestAnimationFrame(refreshSize);
        window.setTimeout(refreshSize, reduced ? 0 : 850);
        window.addEventListener('resize', refreshSize, { passive: true });

        window.__gisShowcaseMap = map;
        el.dataset.gisReady = '1';

        if (fallback) {
            fallback.hidden = true;
            fallback.setAttribute('aria-hidden', 'true');
        }

        refreshSize();
    } catch (error) {
        if (fallback) fallback.hidden = false;
    }
}

/*
 * Coverflow Kabar & Agenda.
 */
function initKabarAgendaCoverflow() {
    var root = document.getElementById('kabar-agenda-coverflow');
    if (!root || root.dataset.coverflowReady === '1') return;

    var track = root.querySelector('[data-coverflow-track]');
    var cards = Array.prototype.slice.call(root.querySelectorAll('[data-coverflow-card]'));
    var prevBtn = document.getElementById('kabar-agenda-prev');
    var nextBtn = document.getElementById('kabar-agenda-next');
    if (!track || cards.length === 0) return;

    root.dataset.coverflowReady = '1';

    var total = cards.length;
    var currentIndex = 0;
    var visibleSides = total >= 5 ? 2 : (total >= 2 ? 1 : 0);

    function wrapIndex(index) {
        return ((index % total) + total) % total;
    }

    function targetPosFor(index, activeIndex) {
        if (total <= 1) return 0;

        var diff = wrapIndex(index - activeIndex);
        if (diff > total / 2) {
            diff -= total;
        }

        if (total === 2) {
            return diff === 0 ? 0 : 1;
        }

        if (total % 2 === 0 && Math.abs(diff) === total / 2) {
            return 3;
        }

        if (Math.abs(diff) > visibleSides) {
            return diff < 0 ? -3 : 3;
        }

        return diff;
    }

    function snapOffstage(card, stagePos) {
        card.style.transition = 'none';
        card.dataset.pos = String(stagePos);
        void card.offsetWidth;
        card.style.transition = '';
    }

    function update(dir) {
        var stepDir = dir || 0;

        cards.forEach(function (card, index) {
            var prevRaw = card.dataset.pos;
            var prevPos = prevRaw !== undefined && prevRaw !== '' ? parseInt(prevRaw, 10) : null;
            var pos = targetPosFor(index, currentIndex);

            if (stepDir !== 0 && prevPos !== null && !Number.isNaN(prevPos) && total > 2) {
                if (stepDir > 0) {
                    if (prevPos <= -visibleSides && pos === 3) {
                        pos = -3;
                    } else if (pos > 0 && pos < 3 && prevPos < 0) {
                        snapOffstage(card, 3);
                    }
                } else {
                    if (prevPos >= visibleSides && pos === 3) {
                        pos = 3;
                    } else if (pos < 0 && pos > -3 && prevPos > 0) {
                        snapOffstage(card, -3);
                    }
                }
            }

            card.dataset.pos = String(pos);
            card.classList.toggle('active', pos === 0);

            if (pos === 0) {
                card.setAttribute('aria-current', 'true');
                card.removeAttribute('tabindex');
            } else {
                card.removeAttribute('aria-current');
                card.setAttribute('tabindex', Math.abs(pos) <= visibleSides ? '0' : '-1');
            }
        });

        if (prevBtn) prevBtn.disabled = total <= 1;
        if (nextBtn) nextBtn.disabled = total <= 1;
    }

    function go(index, explicitDir) {
        if (total <= 1) return;
        var next = wrapIndex(index);
        if (next === currentIndex) return;

        var dir = explicitDir;
        if (!dir) {
            var forwardDist = wrapIndex(next - currentIndex);
            dir = forwardDist <= total / 2 ? 1 : -1;
        }

        currentIndex = next;
        update(dir);
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function (event) {
            event.preventDefault();
            go(currentIndex - 1, -1);
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function (event) {
            event.preventDefault();
            go(currentIndex + 1, 1);
        });
    }

    var startX = 0;
    var startY = 0;
    var dragging = false;
    var dragged = false;

    root.addEventListener('pointerdown', function (event) {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        if (event.target.closest && event.target.closest('.kabar-nav')) return;
        startX = event.clientX;
        startY = event.clientY;
        dragging = true;
        dragged = false;
    });

    root.addEventListener('pointerup', function (event) {
        if (!dragging) return;
        dragging = false;

        var dx = event.clientX - startX;
        var dy = event.clientY - startY;

        if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) {
            dragged = true;
            var step = dx < 0 ? 1 : -1;
            go(currentIndex + step, step);
        }
    });

    root.addEventListener('pointercancel', function () {
        dragging = false;
    });

    root.addEventListener('dragstart', function (event) {
        event.preventDefault();
    });

    cards.forEach(function (card, index) {
        card.addEventListener('click', function (event) {
            if (dragged) {
                event.preventDefault();
                dragged = false;
                return;
            }
            if (index !== currentIndex) {
                event.preventDefault();
                var cardPos = parseInt(card.dataset.pos || '0', 10);
                go(index, cardPos < 0 ? -1 : 1);
            }
        });
    });

    root.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowLeft') {
            event.preventDefault();
            go(currentIndex - 1, -1);
        } else if (event.key === 'ArrowRight') {
            event.preventDefault();
            go(currentIndex + 1, 1);
        }
    });

    update(0);
}

function initBeranda() {
    initGisShowcase();
    initKabarAgendaCoverflow();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initBeranda);
} else {
    initBeranda();
}

window.addEventListener('load', initBeranda);
document.addEventListener('livewire:navigated', initBeranda);
