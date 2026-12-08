/*
 * SIGAP — Modern Scroll-Driven Animations (no dependency)
 * ------------------------------------------------------------------
 * - IntersectionObserver untuk reveal section/elemen.
 * - CSS transition `transform` + `opacity`.
 * - Stagger otomatis pada grup card (`data-reveal-stagger`).
 * - Counter statistik (`data-count`) 1000–1800ms, format Indonesia, sekali.
 * - Parallax halus & selektif (`data-parallax`) via transform + rAF + passive.
 * - Kompatibel Livewire (`livewire:navigated`, `morphed`, `livewire:init`).
 * - `prefers-reduced-motion`: nonaktifkan animasi non-esensial.
 * - Tidak ada elemen tertinggal `opacity: 0` (fallback sweep + timeout).
 * - Konten tetap terlihat bila JS tidak tersedia.
 *
 * Markup:
 *   data-reveal="up|fade|left|right|scale"      (default "up")
 *   data-reveal-delay="120"                     (ms, opsional)
 *   data-reveal-stagger                         (container grup)
 *   data-reveal-stagger-step="100"              (ms per item)
 *   data-reveal-skip                            (opt-out)
 *   data-count                                  (angka -> counter; nilai asli dipertahankan)
 *   data-count-duration="1400"                  (ms 1000–1800)
 *   data-parallax                               (elemen parallax)
 *   data-parallax-speed="0.12"                  (0..1; kecil)
 *   data-parallax-scale="1.06"                  (opsional)
 * Legacy `data-gsap="fade-up"` diperlakukan sebagai reveal "up".
 */

const SELECTOR = '[data-reveal], [data-gsap="fade-up"]';
const COUNTER_SELECTOR = '[data-count]';
const PARALLAX_SELECTOR = '[data-parallax]';

const VARIANTS = new Set(['up', 'fade', 'left', 'right', 'scale']);
const REVEAL_VARIANT_CLASSES = ['sigap-reveal-up', 'sigap-reveal-fade', 'sigap-reveal-left', 'sigap-reveal-right', 'sigap-reveal-scale'];

const STAGGER_STEP_DEFAULT = 100;   // 80–120ms
const STAGGER_MAX_ORDER = 8;        // batas agar grup besar tidak terlalu lambat
const REVEAL_THRESHOLD = 0.12;      // sedikit masuk baru muncul
const ROOT_MARGIN = '0px 0px -8% 0px';

const COUNTER_DURATION_DEFAULT = 1400; // 1000–1800ms
const COUNTER_DURATION_MIN = 1000;
const COUNTER_DURATION_MAX = 1800;

const SAFETY_SWEEP_DELAY = 2400;    // revealPassed final sweep
const REVEAL_CLEANUP_GRACE = 120;   // ms setelah durasi+delay

// CSS custom property names (untuk read computed fallback).
const CSS_VARS = ['--sigap-reveal-delay'];

let revealObserver = null;
let counterObserver = null;
let parallaxItems = [];
let parallaxTicking = false;
let scanScheduled = false;
let animReady = false;
let inited = false;

const prefersReducedMotion = () => {
    try {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    } catch (e) {
        return false;
    }
};

const hasIO = () => typeof window.IntersectionObserver === 'function';

/* ------------------------------ variant ------------------------------ */

function normalizeVariant(raw) {
    let v = (raw || '').trim().toLowerCase();
    if (v === '') v = 'up';
    // alias
    if (v === 'fade-up' || v === 'fadeup') v = 'up';
    if (v === 'fade-in' || v === 'fadein') v = 'fade';
    if (v === 'slide-left' || v === 'slide-from-left') v = 'left';
    if (v === 'slide-right' || v === 'slide-from-right') v = 'right';
    if (v === 'scale-in' || v === 'scale-reveal') v = 'scale';
    return VARIANTS.has(v) ? v : 'up';
}

function variantOf(el) {
    if (el.hasAttribute('data-reveal')) {
        return normalizeVariant(el.getAttribute('data-reveal'));
    }
    // legacy data-gsap="fade-up" -> up
    return 'up';
}

/* ------------------------------ reveal ------------------------------ */

function reveal(el) {
    if (!el || !el.classList.contains('sigap-reveal') || el.classList.contains('is-visible')) {
        return;
    }
    el.classList.add('is-visible');

    // Hitung total durasi untuk cleanup fallback.
    const cs = window.getComputedStyle(el);
    const durMs = parseFloat(cs.transitionDuration) * 1000 || 560;
    const delayMs = parseFloat(cs.transitionDelay) * 1000 || 0;
    const total = Math.max(durMs + delayMs + REVEAL_CLEANUP_GRACE, REVEAL_CLEANUP_GRACE);

    let cleaned = false;
    const cleanup = () => {
        if (cleaned) return;
        cleaned = true;
        el.removeEventListener('transitionend', onEnd);
        el.classList.remove('sigap-reveal', 'is-visible', ...REVEAL_VARIANT_CLASSES);
        CSS_VARS.forEach((name) => el.style.removeProperty(name));
    };
    const onEnd = (ev) => {
        if (ev.target !== el) return;
        if (ev.propertyName !== 'opacity' && ev.propertyName !== 'transform') return;
        cleanup();
    };

    el.addEventListener('transitionend', onEnd);
    // Fallback bila transitionend tidak terpicu (mis. elemen tersembunyi).
    window.setTimeout(cleanup, total + 50);

    if (revealObserver) revealObserver.unobserve(el);

    // Jalankan counter bersamaan (counter punya observer sendiri).
}

function revealAllPending(root = document) {
    const pending = root.querySelectorAll('.sigap-reveal:not(.is-visible)');
    pending.forEach((el) => reveal(el));
}

/*
 * Safety sweep: reveal elemen pending yang sudah masuk viewport ATAU
 * sudah lewat (scroll cepat ke atas) supaya tidak ada opacity:0 nyangkut.
 */
function revealPassed() {
    if (!animReady) return;
    const vh = window.innerHeight || document.documentElement.clientHeight;
    const pending = document.querySelectorAll('.sigap-reveal:not(.is-visible)');
    pending.forEach((el) => {
        const rect = el.getBoundingClientRect();
        // Element kosong/tersembunyi: jangan paksa, tapi jangan tinggal opacity0 kalau sudah "lewat".
        const isIntersecting = rect.top < vh && rect.bottom > 0;
        const passedAbove = rect.bottom <= 0;            // sudah discroll melewati ke atas
        const hasArea = rect.width > 0 || rect.height > 0;
        if ((isIntersecting && hasArea) || passedAbove) {
            reveal(el);
        }
    });
}

/* ------------------------------ scan ------------------------------ */

function markElement(el) {
    if (!el || el.nodeType !== 1) return null;
    if (el.dataset.sigapBound === '1') return null;
    if (el.classList.contains('is-visible')) return null; // sudah tampil, jangan sembunyikan lagi
    if (el.closest('[data-reveal-skip]')) return null;
    // Jangan reveal elemen yang sudah dikelola Livewire/Alpine tersembunyi sampai nanti:
    // tetap observe; kalau display:none, IO akan menunggu sampai terlihat.

    const variant = variantOf(el);
    el.dataset.sigapBound = '1';
    el.dataset.sigapVariant = variant;
    el.classList.add('sigap-reveal', 'sigap-reveal-' + variant);
    return el;
}

function applyStagger(root) {
    const scope = root && root.querySelectorAll ? root : document;
    const containers = [];

    if (scope.matches && scope.matches('[data-reveal-stagger]')) containers.push(scope);
    scope.querySelectorAll('[data-reveal-stagger]').forEach((c) => containers.push(c));

    containers.forEach((container) => {
        const stepRaw = parseFloat(container.getAttribute('data-reveal-stagger-step') || container.getAttribute('data-reveal-stagger') || '');
        const step = Number.isFinite(stepRaw) && stepRaw > 0 ? stepRaw : STAGGER_STEP_DEFAULT;

        // Pilih anak yang menjadi target reveal (di semua kedalaman) berurutan.
        const children = Array.from(container.querySelectorAll(SELECTOR))
            .filter((el) => el !== container && !el.closest('[data-reveal-skip]'));

        children.forEach((el, index) => {
            const order = Math.min(index, STAGGER_MAX_ORDER);
            const base = parseFloat(el.getAttribute('data-reveal-delay') || '0') || 0;
            const total = base + order * step;
            // Gabungkan dengan delay eksplisit elemen.
            el.style.setProperty('--sigap-reveal-delay', total + 'ms');
        });
    });

    // Elemen dengan data-reveal-delay eksplisit di luar stagger.
    scope.querySelectorAll(SELECTOR).forEach((el) => {
        if (el.style.getPropertyValue('--sigap-reveal-delay')) return;
        const base = parseFloat(el.getAttribute('data-reveal-delay') || '0') || 0;
        if (base > 0) el.style.setProperty('--sigap-reveal-delay', base + 'ms');
    });
}

function scan(root = document) {
    if (!animReady) return;

    const scope = root && root.querySelectorAll ? root : document;
    const els = [];

    if (scope.matches && scope.matches(SELECTOR)) els.push(scope);
    scope.querySelectorAll(SELECTOR).forEach((el) => els.push(el));

    els.forEach((el) => {
        const marked = markElement(el);
        if (marked && revealObserver) revealObserver.observe(marked);
    });

    // Stagger setelah semua elemen ditandai.
    applyStagger(scope);

    // Counter.
    scanCounters(scope);

    // Parallax (re-koleksi).
    collectParallax();

    // Reveal elemen yang sudah in-view segera.
    window.requestAnimationFrame(revealPassed);
}

function scheduleScan(root = document) {
    if (!animReady) return;
    if (scanScheduled) return;
    scanScheduled = true;
    window.requestAnimationFrame(() => {
        scanScheduled = false;
        try {
            scan(root);
        } catch (e) {
            // Jangan pernah biarkan konten tertinggal tersembunyi.
            revealAllPending(document);
        }
    });
}

/* ------------------------------ counter ------------------------------ */

const numberFormatCache = new Map();

function getFormatter(fracLen) {
    if (!numberFormatCache.has(fracLen)) {
        numberFormatCache.set(
            fracLen,
            new Intl.NumberFormat('id-ID', {
                minimumFractionDigits: fracLen,
                maximumFractionDigits: fracLen,
            })
        );
    }
    return numberFormatCache.get(fracLen);
}

/*
 * Parse angka berformat Indonesia ("1.234,56") maupun Inggris ("1,234.56")
 * atau polos. Kembalikan { value, fracLen } atau null bila bukan angka.
 */
function parseLocalizedNumber(input) {
    if (typeof input !== 'string') return null;
    const trimmed = input.trim();
    if (trimmed === '') return null;

    const match = trimmed.match(/-?\d[\d.,]*\d|-?\d/);
    if (!match) return null;

    const num = match[0];
    const lastComma = num.lastIndexOf(',');
    const lastDot = num.lastIndexOf('.');
    let decSep = null;
    let fracLen = 0;

    if (lastComma !== -1 || lastDot !== -1) {
        const lastSep = Math.max(lastComma, lastDot);
        const after = num.slice(lastSep + 1);
        // Pemisah desimal bila diikuti tepat 1–2 digit di akhir.
        if (/^\d{1,2}$/.test(after)) {
            decSep = lastComma > lastDot ? ',' : '.';
            fracLen = after.length;
        }
    }

    let intPart = decSep ? num.slice(0, num.length - (fracLen + 1)) : num;
    intPart = intPart.replace(/[.,]/g, '');
    const fracPart = decSep ? num.slice(num.length - fracLen) : '';

    const sign = intPart.startsWith('-') ? -1 : 1;
    intPart = intPart.replace(/-/g, '');

    const intVal = parseInt(intPart === '' ? '0' : intPart, 10);
    const fracVal = fracPart === '' ? 0 : parseInt(fracPart, 10);
    if (!Number.isFinite(intVal) || !Number.isFinite(fracVal)) return null;

    let value = (intVal + fracVal / Math.pow(10, fracLen)) * sign;
    if (!Number.isFinite(value)) return null;

    return { value, fracLen };
}

function easeOutCubic(t) {
    return 1 - Math.pow(1 - t, 3);
}

function animateCounter(el) {
    if (el.dataset.countDone === '1') return;

    const originalRaw = el.textContent;
    const original = originalRaw.trim();
    const parsed = parseLocalizedNumber(original);

    // Selalu simpan nilai asli agar bisa dipulihkan persis.
    el.dataset.countOriginal = original;

    if (!parsed) {
        el.dataset.countDone = '1';
        return; // bukan angka: biarkan apa adanya
    }

    // Reduced motion: jangan animasikan, pastikan nilai final.
    if (prefersReducedMotion()) {
        el.dataset.countDone = '1';
        el.textContent = original;
        return;
    }

    el.dataset.countDone = '1';

    const target = parsed.value;
    const fracLen = parsed.fracLen;
    const formatter = getFormatter(fracLen);
    const factor = Math.pow(10, fracLen);

    let duration = parseFloat(el.getAttribute('data-count-duration') || '') || COUNTER_DURATION_DEFAULT;
    duration = Math.min(Math.max(duration, COUNTER_DURATION_MIN), COUNTER_DURATION_MAX);

    const startValue = 0;
    const start = performance.now();

    // Selama menghitung, tampilkan 0 terformat sebagai titik awal.
    el.textContent = formatter.format(startValue);

    function frame(now) {
        const p = Math.min((now - start) / duration, 1);
        const eased = easeOutCubic(p);
        let value = startValue + (target - startValue) * eased;
        value = Math.round(value * factor) / factor;
        if (p < 1) {
            el.textContent = formatter.format(value);
            window.requestAnimationFrame(frame);
        } else {
            // Pulihkan string asli persis (format Indonesia dari server).
            el.textContent = original;
        }
    }

    window.requestAnimationFrame(frame);
}

function scanCounters(root) {
    if (!counterObserver) return;
    const scope = root && root.querySelectorAll ? root : document;
    const els = [];

    if (scope.matches && scope.matches(COUNTER_SELECTOR)) els.push(scope);
    scope.querySelectorAll(COUNTER_SELECTOR).forEach((el) => els.push(el));

    els.forEach((el) => {
        if (el.dataset.countDone === '1' || el.dataset.countBound === '1') return;
        el.dataset.countBound = '1';
        // Simpan nilai asli lebih awal (mis. sebelum Livewire morph).
        if (!el.dataset.countOriginal) el.dataset.countOriginal = el.textContent.trim();

        if (prefersReducedMotion() || !hasIO()) {
            // Pastikan nilai final; jangan pernah tinggal kosong.
            el.textContent = el.dataset.countOriginal;
            el.dataset.countDone = '1';
            return;
        }
        counterObserver.observe(el);
    });
}

/* ------------------------------ parallax ------------------------------ */

function collectParallax() {
    parallaxItems = Array.from(document.querySelectorAll(PARALLAX_SELECTOR))
        .filter((el) => !el.closest('[data-reveal-skip]'))
        .map((el) => {
            const speed = parseFloat(el.getAttribute('data-parallax-speed') || '0.12');
            const scale = parseFloat(el.getAttribute('data-parallax-scale') || el.dataset.parallaxScale || '1');
            const rect = el.getBoundingClientRect();
            return {
                el,
                speed: Number.isFinite(speed) ? Math.max(0, Math.min(speed, 0.5)) : 0.12,
                scale: Number.isFinite(scale) && scale > 0 ? scale : 1,
                // cache ukuran & offset
                height: rect.height || 1,
            };
        });
    updateParallax();
}

function updateParallax() {
    parallaxTicking = false;
    if (!animReady) return;
    if (prefersReducedMotion()) return;
    if (parallaxItems.length === 0) return;

    const vh = window.innerHeight || document.documentElement.clientHeight;
    const isMobile = window.innerWidth <= 768;

    for (const item of parallaxItems) {
        const rect = item.el.getBoundingClientRect();
        // -1..1 relatif ke viewport (0 saat center == center viewport)
        const center = rect.top + rect.height / 2;
        const progress = (center - vh / 2) / (vh / 2 + rect.height / 2);
        const clamped = Math.max(-1, Math.min(1, progress));

        // Amplitudo kecil; diperkecil di mobile. Batasi agar tidak bocor di pinggir.
        const intensity = isMobile ? 0.5 : 1;
        const maxShift = Math.min(rect.height * 0.25, 40) * intensity;
        const baseShift = -clamped * item.speed * vh * intensity; // background bergerak lebih lambat
        const y = Math.max(-maxShift, Math.min(maxShift, baseShift));

        const scale = item.scale;
        item.el.style.transform = 'translate3d(0,' + y.toFixed(2) + 'px,0) scale(' + scale + ')';
    }
}

function requestParallax() {
    if (!animReady) return;
    if (prefersReducedMotion()) return;
    if (parallaxTicking) return;
    parallaxTicking = true;
    window.requestAnimationFrame(updateParallax);
}

/* ------------------------------ events ------------------------------ */

let sweepTimer = null;
let scrollRaf = false;

function onScrollSweep() {
    requestParallax();
    if (scrollRaf) return;
    scrollRaf = true;
    window.requestAnimationFrame(() => {
        scrollRaf = false;
        revealPassed();
    });
}

/* ------------------------------ reduced motion ------------------------------ */

function applyReducedMotion() {
    // Bersihkan transform parallax bila reduced-motion diaktifkan.
    if (prefersReducedMotion()) {
        document.querySelectorAll(PARALLAX_SELECTOR).forEach((el) => {
            el.style.transform = '';
        });
    }
}

/* ------------------------------ public API ------------------------------ */

function rescan(root = document) {
    scheduleScan(root && root.querySelectorAll ? root : document);
}

function init() {
    if (inited) return;
    inited = true;

    // Bila JS tidak bisa berjalan / IO tak tersedia / reduced motion:
    // jangan sembunyikan konten sama sekali.
    if (!hasIO() || prefersReducedMotion()) {
        // Counter tetap nilai final; reveal tidak dipakai.
        scanCountersWithoutObserver();
        return;
    }

    try {
        revealObserver = new window.IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting || entry.intersectionRatio > 0) {
                        reveal(entry.target);
                    }
                });
                revealPassed();
            },
            { threshold: REVEAL_THRESHOLD, rootMargin: ROOT_MARGIN }
        );

        counterObserver = new window.IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting || entry.intersectionRatio > 0) {
                        if (counterObserver) counterObserver.unobserve(entry.target);
                        animateCounter(entry.target);
                    }
                });
            },
            { threshold: 0.25, rootMargin: '0px 0px -10% 0px' }
        );

        animReady = true;
        document.documentElement.classList.add('anim-ready');

        scan(document);

        // Scroll listener passive + rAF (untuk parallax + safety sweep).
        window.addEventListener('scroll', onScrollSweep, { passive: true });
        window.addEventListener('resize', onScrollSweep, { passive: true });
        window.addEventListener('load', () => { revealPassed(); collectParallax(); }, { once: true });

        // Safety final sweep.
        sweepTimer = window.setTimeout(() => { revealPassed(); }, SAFETY_SWEEP_DELAY);

        // Susulan konten yang dimuat async.
        scheduleScan(document);

        // Livewire integration.
        document.addEventListener('livewire:navigated', () => { scheduleScan(document); revealPassed(); });
        document.addEventListener('livewire:navigated', () => applyReducedMotion());
        document.addEventListener('livewire:init', () => {
            if (window.Livewire && typeof window.Livewire.hook === 'function') {
                try {
                    window.Livewire.hook('morphed', () => { scheduleScan(document); revealPassed(); });
                } catch (e) { /* ignore */ }
            }
        });
        // SigapUI.init() dipanggil head-assets juga; idempoten via dataset.
    } catch (e) {
        // Kalau apa pun gagal, pastikan konten terlihat.
        try { document.documentElement.classList.remove('anim-ready'); } catch (_) {}
        revealAllPending(document);
    }

    // Reduced motion berubah saat runtime.
    try {
        const mq = window.matchMedia('(prefers-reduced-motion: reduce)');
        const handler = () => {
            if (mq.matches) {
                revealAllPending(document);
                applyReducedMotion();
            }
        };
        if (mq.addEventListener) mq.addEventListener('change', handler);
        else if (mq.addListener) mq.addListener(handler);
    } catch (e) { /* ignore */ }
}

function scanCountersWithoutObserver() {
    const els = Array.from(document.querySelectorAll(COUNTER_SELECTOR));
    els.forEach((el) => {
        el.dataset.countDone = '1';
        // Nilai asli sudah di-render server; jangan ubah.
    });
}

/* Jalankan setelah DOM siap. */
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
} else {
    init();
}

// Safety net kalau ada error tak terduga di modul ini.
window.addEventListener('error', () => {
    if (!animReady) {
        try { document.documentElement.classList.remove('anim-ready'); } catch (e) {}
    }
});

/* Expose untuk dipakai SigapUI / Livewire / debugging. */
window.SigapScroll = {
    rescan,
    scan,
    revealAllPending,
    revealPassed,
    init,
    get ready() { return animReady; },
};
