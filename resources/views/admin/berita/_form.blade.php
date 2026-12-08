@php
    $isEdit = isset($berita);
    $currentTipe = old('tipe', $isEdit ? $berita->tipe : 'berita');
    $publishedValue = old('published_at', ($isEdit && $berita->published_at) ? $berita->published_at->format('Y-m-d\TH:i') : '');
    $existingFotoUrl = ($isEdit && $berita->foto && \Illuminate\Support\Facades\Storage::disk('public')->exists($berita->foto))
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($berita->foto)
        : null;
@endphp

<div
    x-data="{
        coverPreview: @js($existingFotoUrl),
        pubAt: @js($publishedValue),
        setPublishNow() {
            const d = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            this.pubAt = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
        },
        setDraft() {
            this.pubAt = '';
        },
        onCoverChange(e) {
            const file = e.target.files?.[0];
            if (file) {
                this.coverPreview = URL.createObjectURL(file);
            }
        }
    }"
    class="space-y-5"
>
    {{-- Top Studio Action Header --}}
    <div class="rounded-[22px] bg-white/90 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2.5">
            <x-button :href="route('admin.berita.index')" :navigate="true" variant="ghost" size="sm" icon="arrow-left">
                Semua Artikel
            </x-button>

            <span class="hidden sm:inline-block w-px h-5 bg-primary/15"></span>

            <span
                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold"
                :class="pubAt ? 'bg-primary-light text-primary' : 'bg-amber-100 text-amber-800'"
            >
                <span class="w-1.5 h-1.5 rounded-full" :class="pubAt ? 'bg-primary' : 'bg-amber-500'"></span>
                <span x-text="pubAt ? 'Siap Terbit / Terpublikasi' : 'Mode Draf'"></span>
            </span>

            @if ($isEdit)
                <span class="hidden md:inline-flex items-center text-[11px] font-mono text-ink-muted bg-primary-softer/80 px-2.5 py-1 rounded-full">
                    /{{ $berita->slug }}
                </span>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if ($isEdit && $berita->published_at)
                <x-button :href="route('publik.informasi.detail', $berita->slug)" target="_blank" variant="outline" size="sm" icon="external-link">
                    Lihat di Blog Publik
                </x-button>
            @endif
            <x-button type="submit" variant="primary" size="sm" icon="save">
                {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Artikel' }}
            </x-button>
        </div>
    </div>

    {{-- Main Full-Width Blog Studio Grid (8/9 Kanvas Penulisan + 4/3 Sidebar Pengaturan) --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        {{-- Kolom Kiri: Kanvas Menulis Artikel Blog --}}
        <div class="lg:col-span-8 xl:col-span-9 space-y-5">
            <div class="rounded-[24px] bg-white ring-1 ring-primary/[0.08] shadow-soft p-5 sm:p-8 space-y-6">
                {{-- Headline Artikel Besar seperti Editor Blog Real --}}
                <div class="space-y-2">
                    <label for="judul" class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 block">
                        Judul Artikel Blog / Pengumuman <span class="text-danger">*</span>
                    </label>
                    <input
                        id="judul"
                        type="text"
                        name="judul"
                        value="{{ old('judul', $berita->judul ?? '') }}"
                        placeholder="Tulis judul artikel atau pengumuman desa yang jelas..."
                        required
                        class="w-full px-0 py-2 bg-transparent border-0 border-b-2 border-primary/[0.12] focus:border-primary focus:outline-none font-heading text-xl sm:text-3xl font-extrabold tracking-tightest text-ink placeholder-ink-muted/60 transition-colors"
                    >
                    @error('judul')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Lead / Ringkasan Artikel --}}
                <div class="space-y-1.5">
                    <label for="ringkasan" class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 block">
                        Ringkasan / Kutipan Pembuka (Opsional)
                    </label>
                    <textarea
                        id="ringkasan"
                        name="ringkasan"
                        rows="2"
                        placeholder="Tulis 1–2 kalimat ringkasan yang muncul di halaman daftar blog dan beranda desa..."
                        class="w-full px-4 py-3 rounded-2xl bg-primary-softer/45 ring-1 ring-primary/[0.08] focus:ring-2 focus:ring-primary/30 focus:bg-white focus:outline-none text-sm text-ink-soft italic placeholder-ink-muted transition"
                    >{{ old('ringkasan', $berita->ringkasan ?? '') }}</textarea>
                    @error('ringkasan')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Kanvas Editor Teks WYSIWYG Penuh --}}
                <div>
                    <x-wysiwyg-editor
                        name="isi"
                        label="Konten Artikel Lengkap"
                        :value="old('isi', $berita->isi ?? '')"
                        minHeight="460px"
                        placeholder="Mulai menulis berita, liputan kegiatan desa, program pembangunan, atau pengumuman resmi di sini..."
                        required
                    />
                </div>
            </div>
        </div>

        {{-- Kolom Kanan: Sidebar Publikasi, Sampul & Metadata Blog --}}
        <div class="lg:col-span-4 xl:col-span-3 space-y-5 lg:sticky lg:top-24">
            {{-- Panel Publikasi --}}
            <x-card title="Pengaturan Publikasi" subtitle="Kategori dan jadwal tayang di Blog Desa">
                <div class="space-y-4">
                    <x-select label="Kategori / Jenis Konten" name="tipe" required :searchable="false">
                        @foreach (['berita' => 'Berita Desa', 'pengumuman' => 'Pengumuman Resmi', 'agenda' => 'Agenda Kegiatan'] as $val => $label)
                            <option value="{{ $val }}" @selected($currentTipe === $val)>{{ $label }}</option>
                        @endforeach
                    </x-select>

                    <div>
                        <label for="published_at" class="block text-xs font-semibold text-ink mb-1.5">
                            Waktu Publikasi (Opsional)
                        </label>
                        <input
                            id="published_at"
                            type="datetime-local"
                            name="published_at"
                            x-model="pubAt"
                            class="w-full h-10 px-3.5 rounded-full bg-white ring-1 ring-primary/[0.14] text-xs font-mono text-ink focus:outline-none focus:ring-2 focus:ring-primary/30"
                        >
                        @error('published_at')
                            <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p>
                        @enderror

                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <button
                                type="button"
                                @click="setPublishNow()"
                                class="px-2.5 py-1 rounded-full bg-primary-light/80 text-primary text-[11px] font-semibold hover:bg-primary hover:text-white transition cursor-pointer"
                            >
                                Terbitkan Sekarang
                            </button>
                            <button
                                type="button"
                                @click="setDraft()"
                                class="px-2.5 py-1 rounded-full bg-primary-softer text-ink-soft text-[11px] font-semibold hover:bg-amber-100 hover:text-amber-800 transition cursor-pointer"
                            >
                                Simpan Draf
                            </button>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-primary/[0.08] flex flex-col gap-2">
                        <x-button type="submit" variant="primary" size="md" icon="save" class="w-full justify-center">
                            {{ $isEdit ? 'Simpan Perubahan' : 'Terbitkan Konten' }}
                        </x-button>
                        <x-button :href="route('admin.berita.index')" :navigate="true" variant="outline" size="sm" class="w-full justify-center">
                            Batal
                        </x-button>
                    </div>
                </div>
            </x-card>

            {{-- Panel Foto Sampul (Featured Image) dengan Live Preview --}}
            <x-card title="Foto Sampul Artikel" subtitle="Gambar utama di header artikel blog (JPG/PNG/WEBP maks. 2 MB)">
                <div class="space-y-3">
                    <template x-if="coverPreview">
                        <div class="overflow-hidden rounded-2xl ring-1 ring-primary/15 bg-primary-softer aspect-video">
                            <img :src="coverPreview" alt="Pratinjau sampul artikel" class="w-full h-full object-cover">
                        </div>
                    </template>
                    <template x-if="!coverPreview">
                        <div class="rounded-2xl border-2 border-dashed border-primary/20 bg-primary-softer/45 aspect-video flex flex-col items-center justify-center text-center p-4">
                            <i data-lucide="image" class="w-7 h-7 text-primary/45 mb-1.5"></i>
                            <p class="text-xs font-medium text-ink-soft">Belum ada foto sampul</p>
                            <p class="text-[11px] text-ink-muted">Rekomendasi rasio 16:9</p>
                        </div>
                    </template>

                    <input
                        id="foto"
                        type="file"
                        name="foto"
                        accept="image/jpeg,image/png,image/webp"
                        @change="onCoverChange($event)"
                        class="block w-full text-xs text-ink-soft file:mr-3 file:py-2 file:px-4 file:rounded-full file:border-0 file:ring-1 file:ring-primary/15 file:text-xs file:font-semibold file:bg-primary-light/70 file:text-primary hover:file:bg-primary-light cursor-pointer"
                    >
                    @error('foto')
                        <p class="text-xs text-danger font-medium">{{ $message }}</p>
                    @enderror
                </div>
            </x-card>

            @if ($isEdit)
                <x-card title="Info Artikel" subtitle="Metadata pencatatan sistem">
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-ink-soft">Penulis</dt>
                            <dd class="font-semibold text-ink text-right">{{ $berita->user?->name ?? auth()->user()?->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-ink-soft">Dibuat</dt>
                            <dd class="font-mono text-ink-soft">{{ $berita->created_at?->format('d/m/Y H:i') }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-ink-soft">Diperbarui</dt>
                            <dd class="font-mono text-ink-soft">{{ $berita->updated_at?->format('d/m/Y H:i') }}</dd>
                        </div>
                    </dl>
                </x-card>
            @endif
        </div>
    </div>
</div>
