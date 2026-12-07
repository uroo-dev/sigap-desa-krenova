<div
    id="sigap-image-lightbox"
    class="fixed inset-0 hidden flex-col backdrop-blur-sm select-none"
    style="display: none; z-index: 99999; background-color: rgba(8, 14, 11, 0.94);"
    role="dialog"
    aria-modal="true"
    aria-label="Pratinjau foto layar penuh"
>
    {{-- Header Bar --}}
    <div class="flex items-center justify-between gap-3 px-4 py-3 text-white shrink-0 border-b border-white/10">
        <div class="flex items-center gap-2.5 min-w-0">
            <span
                id="sigap-lightbox-counter"
                class="hidden rounded-full bg-white/15 px-2.5 py-0.5 text-[11px] font-bold text-white/90 tabular-nums shrink-0"
            ></span>
            <p id="sigap-lightbox-caption" class="min-w-0 truncate text-xs sm:text-sm font-semibold text-white/95"></p>
        </div>

        <div class="flex items-center gap-2 shrink-0">
            <button
                type="button"
                id="sigap-lightbox-zoom"
                class="inline-flex h-9 items-center gap-1.5 rounded-full bg-white/15 px-3.5 text-xs font-semibold text-white transition hover:bg-white/25 cursor-pointer"
                title="Perbesar / Sesuaikan"
            >
                <i data-lucide="zoom-in" class="h-4 w-4"></i>
                <span class="hidden sm:inline" id="sigap-lightbox-zoom-label">Perbesar</span>
            </button>

            <a
                id="sigap-lightbox-open"
                href="#"
                target="_blank"
                rel="noopener"
                class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25"
                title="Buka di tab baru"
                aria-label="Buka gambar di tab baru"
            >
                <i data-lucide="external-link" class="h-4 w-4"></i>
            </a>

            <button
                type="button"
                id="sigap-lightbox-close"
                class="inline-flex h-9 w-9 items-center justify-center rounded-full bg-white/15 text-white transition hover:bg-white/25 cursor-pointer"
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
        class="relative flex flex-1 min-h-0 items-center justify-center overflow-auto p-4 sm:p-6 cursor-zoom-out"
    >
        <button
            type="button"
            id="sigap-lightbox-prev"
            class="hidden fixed left-3 sm:left-5 top-1/2 -translate-y-1/2 z-10 h-10 w-10 items-center justify-center rounded-full bg-black/55 text-white ring-1 ring-white/20 backdrop-blur transition hover:bg-black/80 cursor-pointer"
            aria-label="Foto sebelumnya"
            title="Sebelumnya"
        >
            <i data-lucide="chevron-left" class="h-5 w-5"></i>
        </button>

        <img
            id="sigap-lightbox-img"
            src=""
            alt="Pratinjau foto"
            class="rounded-2xl object-contain shadow-lift transition-transform duration-200 cursor-zoom-in"
            style="max-height: calc(100dvh - 110px); max-width: calc(100vw - 32px);"
        />

        <p
            id="sigap-lightbox-error"
            class="hidden rounded-2xl bg-white/10 px-4 py-3 text-xs sm:text-sm text-white/85 ring-1 ring-white/15"
        >
            Foto tidak dapat dimuat. Silakan coba buka di tab baru.
        </p>

        <button
            type="button"
            id="sigap-lightbox-next"
            class="hidden fixed right-3 sm:right-5 top-1/2 -translate-y-1/2 z-10 h-10 w-10 items-center justify-center rounded-full bg-black/55 text-white ring-1 ring-white/20 backdrop-blur transition hover:bg-black/80 cursor-pointer"
            aria-label="Foto berikutnya"
            title="Berikutnya"
        >
            <i data-lucide="chevron-right" class="h-5 w-5"></i>
        </button>
    </div>
</div>

<script>
    (function () {
        if (window.__sigapLightboxInitialized) return;
        window.__sigapLightboxInitialized = true;

        let zoomed = false;
        let gallery = [];
        let activeIndex = -1;

        const els = () => ({
            modal: document.getElementById('sigap-image-lightbox'),
            stage: document.getElementById('sigap-lightbox-stage'),
            img: document.getElementById('sigap-lightbox-img'),
            err: document.getElementById('sigap-lightbox-error'),
            caption: document.getElementById('sigap-lightbox-caption'),
            counter: document.getElementById('sigap-lightbox-counter'),
            openLink: document.getElementById('sigap-lightbox-open'),
            zoomBtn: document.getElementById('sigap-lightbox-zoom'),
            zoomLabel: document.getElementById('sigap-lightbox-zoom-label'),
            prevBtn: document.getElementById('sigap-lightbox-prev'),
            nextBtn: document.getElementById('sigap-lightbox-next'),
        });

        const extractMeta = (el) => ({
            src: el.getAttribute('data-src') || el.getAttribute('src') || el.getAttribute('href') || '',
            title: el.getAttribute('data-title') || el.getAttribute('alt') || 'Pratinjau Foto',
        });

        const collectGallery = (currentTrigger) => {
            const nodes = Array.from(document.querySelectorAll('[data-lightbox]'));
            const items = [];
            let foundIndex = 0;

            nodes.forEach((node) => {
                const meta = extractMeta(node);
                if (!meta.src) return;
                if (node === currentTrigger) {
                    foundIndex = items.length;
                }
                items.push(meta);
            });

            return { items, foundIndex };
        };

        const setZoom = (nextZoom) => {
            const { img, zoomLabel } = els();
            if (!img) return;
            zoomed = Boolean(nextZoom);
            if (zoomed) {
                img.style.maxHeight = 'none';
                img.style.maxWidth = 'none';
                img.classList.remove('cursor-zoom-in');
                img.classList.add('cursor-zoom-out');
                if (zoomLabel) zoomLabel.textContent = 'Sesuaikan';
            } else {
                img.style.maxHeight = 'calc(100dvh - 110px)';
                img.style.maxWidth = 'calc(100vw - 32px)';
                img.classList.add('cursor-zoom-in');
                img.classList.remove('cursor-zoom-out');
                if (zoomLabel) zoomLabel.textContent = 'Perbesar';
            }
        };

        const syncControls = () => {
            const { counter, prevBtn, nextBtn } = els();
            const hasMultiple = gallery.length > 1;

            if (counter) {
                if (hasMultiple && activeIndex >= 0) {
                    counter.textContent = `${activeIndex + 1} / ${gallery.length}`;
                    counter.classList.remove('hidden');
                } else {
                    counter.classList.add('hidden');
                }
            }

            if (prevBtn) {
                prevBtn.style.display = hasMultiple ? 'inline-flex' : 'none';
            }
            if (nextBtn) {
                nextBtn.style.display = hasMultiple ? 'inline-flex' : 'none';
            }
        };

        const renderCurrent = (src, title) => {
            const { img, err, caption, openLink } = els();
            if (!img) return;

            setZoom(false);
            if (err) err.classList.add('hidden');
            img.classList.remove('hidden');
            img.onerror = () => {
                img.classList.add('hidden');
                if (err) err.classList.remove('hidden');
            };
            img.src = src;
            img.alt = title || 'Pratinjau foto';
            if (caption) caption.textContent = title || 'Pratinjau Foto';
            if (openLink) openLink.href = src;
            syncControls();
        };

        window.SigapLightbox = {
            open(src, title = '', triggerEl = null) {
                const { modal } = els();
                if (!modal || !src) return;

                if (modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }

                if (triggerEl) {
                    const collected = collectGallery(triggerEl);
                    gallery = collected.items;
                    activeIndex = collected.foundIndex;
                } else {
                    gallery = [{ src, title }];
                    activeIndex = 0;
                }

                renderCurrent(src, title);
                modal.classList.remove('hidden');
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
                if (window.lucide) window.lucide.createIcons();
            },
            step(delta) {
                if (gallery.length <= 1) return;
                activeIndex = (activeIndex + delta + gallery.length) % gallery.length;
                const item = gallery[activeIndex];
                if (item) {
                    renderCurrent(item.src, item.title);
                }
            },
            close() {
                const { modal, img, err } = els();
                if (!modal) return;
                modal.style.display = 'none';
                modal.classList.add('hidden');
                if (img) {
                    img.onerror = null;
                    img.src = '';
                    img.classList.remove('hidden');
                }
                if (err) err.classList.add('hidden');
                gallery = [];
                activeIndex = -1;
                document.body.style.overflow = '';
                setZoom(false);
            },
        };

        document.addEventListener('click', (e) => {
            const trigger = e.target.closest?.('[data-lightbox]');
            if (trigger) {
                e.preventDefault();
                const meta = extractMeta(trigger);
                window.SigapLightbox.open(meta.src, meta.title, trigger);
                return;
            }

            const { modal, stage, img } = els();
            if (!modal || modal.style.display === 'none' || modal.classList.contains('hidden')) return;

            if (e.target.closest?.('#sigap-lightbox-close')) {
                window.SigapLightbox.close();
            } else if (e.target.closest?.('#sigap-lightbox-prev')) {
                window.SigapLightbox.step(-1);
            } else if (e.target.closest?.('#sigap-lightbox-next')) {
                window.SigapLightbox.step(1);
            } else if (e.target.closest?.('#sigap-lightbox-zoom')) {
                setZoom(!zoomed);
            } else if (e.target === img) {
                setZoom(!zoomed);
            } else if (e.target === stage) {
                window.SigapLightbox.close();
            }
        });

        document.addEventListener('keydown', (e) => {
            const { modal } = els();
            if (!modal || modal.style.display === 'none' || modal.classList.contains('hidden')) return;

            if (e.key === 'Escape') {
                window.SigapLightbox.close();
            } else if (e.key === 'ArrowLeft') {
                window.SigapLightbox.step(-1);
            } else if (e.key === 'ArrowRight') {
                window.SigapLightbox.step(1);
            }
        });

        document.addEventListener('livewire:navigated', () => {
            window.SigapLightbox?.close();
        });
    })();
</script>
