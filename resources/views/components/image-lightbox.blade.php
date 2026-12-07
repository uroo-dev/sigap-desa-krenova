<div
    id="sigap-image-lightbox"
    class="fixed inset-0 z-[1200] hidden bg-black/95 backdrop-blur-sm select-none"
    role="dialog"
    aria-modal="true"
    aria-label="Pratinjau foto layar penuh"
>
    <div class="flex h-full w-full flex-col">
        {{-- Header Bar --}}
        <div class="flex items-center justify-between gap-3 px-4 py-3 text-white">
            <p id="sigap-lightbox-caption" class="min-w-0 truncate text-xs sm:text-sm font-semibold text-white/90"></p>

            <div class="flex items-center gap-2 shrink-0">
                <button
                    type="button"
                    id="sigap-lightbox-zoom"
                    class="inline-flex h-9 items-center gap-1.5 rounded-full bg-white/15 px-3.5 text-xs font-semibold text-white backdrop-blur transition hover:bg-white/25 cursor-pointer"
                    title="Perbesar / Normal"
                >
                    <i data-lucide="zoom-in" class="h-4 w-4"></i>
                    <span class="hidden sm:inline" id="sigap-lightbox-zoom-label">Perbesar</span>
                </button>

                <a
                    id="sigap-lightbox-open"
                    href="#"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25"
                    title="Buka di tab baru"
                    aria-label="Buka gambar di tab baru"
                >
                    <i data-lucide="external-link" class="h-4 w-4"></i>
                </a>

                <button
                    type="button"
                    id="sigap-lightbox-close"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white backdrop-blur transition hover:bg-white/25 cursor-pointer"
                    aria-label="Tutup pratinjau"
                    title="Tutup (Esc)"
                >
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
        </div>

        {{-- Image Stage --}}
        <div
            id="sigap-lightbox-stage"
            class="flex flex-1 items-center justify-center overflow-auto p-4 sm:p-6 cursor-zoom-out"
        >
            <img
                id="sigap-lightbox-img"
                src=""
                alt="Pratinjau foto"
                class="max-h-[86vh] max-w-[94vw] rounded-2xl object-contain shadow-lift transition-transform duration-200 cursor-zoom-in"
            />
        </div>
    </div>
</div>

<script>
    (function () {
        if (window.__sigapLightboxInitialized) return;
        window.__sigapLightboxInitialized = true;

        let zoomed = false;

        const els = () => ({
            modal: document.getElementById('sigap-image-lightbox'),
            img: document.getElementById('sigap-lightbox-img'),
            caption: document.getElementById('sigap-lightbox-caption'),
            openLink: document.getElementById('sigap-lightbox-open'),
            zoomBtn: document.getElementById('sigap-lightbox-zoom'),
            zoomLabel: document.getElementById('sigap-lightbox-zoom-label'),
        });

        const setZoom = (nextZoom) => {
            const { img, zoomLabel } = els();
            if (!img) return;
            zoomed = Boolean(nextZoom);
            if (zoomed) {
                img.classList.remove('max-h-[86vh]', 'max-w-[94vw]', 'cursor-zoom-in');
                img.classList.add('max-h-none', 'max-w-none', 'scale-100', 'cursor-zoom-out');
                if (zoomLabel) zoomLabel.textContent = 'Sesuaikan';
            } else {
                img.classList.add('max-h-[86vh]', 'max-w-[94vw]', 'cursor-zoom-in');
                img.classList.remove('max-h-none', 'max-w-none', 'cursor-zoom-out');
                if (zoomLabel) zoomLabel.textContent = 'Perbesar';
            }
        };

        window.SigapLightbox = {
            open(src, title = '') {
                const { modal, img, caption, openLink } = els();
                if (!modal || !img || !src) return;
                setZoom(false);
                img.src = src;
                img.alt = title || 'Pratinjau foto';
                if (caption) caption.textContent = title || 'Pratinjau Foto';
                if (openLink) openLink.href = src;
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
                if (window.lucide) window.lucide.createIcons();
            },
            close() {
                const { modal, img } = els();
                if (!modal) return;
                modal.classList.add('hidden');
                if (img) img.src = '';
                document.body.style.overflow = '';
                setZoom(false);
            },
        };

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest?.('[data-lightbox]');
            if (trigger) {
                e.preventDefault();
                const src = trigger.getAttribute('data-src') || trigger.getAttribute('src') || trigger.getAttribute('href');
                const title = trigger.getAttribute('data-title') || trigger.getAttribute('alt') || '';
                window.SigapLightbox.open(src, title);
                return;
            }

            const { modal, stage, img } = { ...els(), stage: document.getElementById('sigap-lightbox-stage') };
            if (!modal || modal.classList.contains('hidden')) return;

            if (e.target.closest?.('#sigap-lightbox-close')) {
                window.SigapLightbox.close();
            } else if (e.target.closest?.('#sigap-lightbox-zoom')) {
                setZoom(!zoomed);
            } else if (e.target === img) {
                setZoom(!zoomed);
            } else if (e.target === stage) {
                window.SigapLightbox.close();
            }
        });

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                const modal = document.getElementById('sigap-image-lightbox');
                if (modal && !modal.classList.contains('hidden')) {
                    window.SigapLightbox.close();
                }
            }
        });

        document.addEventListener('livewire:navigated', () => {
            window.SigapLightbox?.close();
        });
    })();
</script>
