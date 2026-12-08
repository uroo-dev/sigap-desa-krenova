@extends('layouts.dashboard')

@section('sidebar')
    @include('layouts.partials.sidebar-masyarakat')
@endsection

@section('title', 'Detail Laporan ' . $laporan->nomor_laporan . ' — SIGAP')
@section('page-title', 'Detail Laporan: ' . $laporan->nomor_laporan)
@section('page-subtitle', 'Ringkasan laporan, progres penanganan, dan lokasi')

@php
    use Illuminate\Support\Facades\Storage;
@endphp

@section('content')
    <div class="space-y-4" data-gsap="fade-up">
        <div class="flex items-center justify-between gap-3">
            <x-button :href="route('masyarakat.laporan-saya.index')" :navigate="true" variant="outline" size="sm" icon="arrow-left">
                Kembali
            </x-button>

            <x-badge :status="$laporan->status" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Kolom Kiri: Ringkasan Laporan, Progres Penanganan, Riwayat Status --}}
            <div class="lg:col-span-7 space-y-4">
                {{-- Ringkasan Laporan --}}
                <x-card>
                    <div class="space-y-3.5">
                        <div>
                            <h3 class="font-heading text-lg sm:text-xl font-extrabold text-ink leading-snug">
                                {{ $laporan->judul }}
                            </h3>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-soft tabular-nums">
                                <span>{{ $laporan->kategori?->nama ?? '-' }}</span>
                                <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                <span>{{ $laporan->rt?->nama ?? '-' }}</span>
                                <span aria-hidden="true" class="text-primary/25">&bull;</span>
                                <span>{{ $laporan->created_at?->format('d M Y, H:i') }}</span>
                            </div>
                            <div class="mt-2">
                                <x-laporan-ai-badges :laporan="$laporan" :showSummary="true" :anonymous="true" />
                            </div>
                        </div>

                        <p class="text-sm text-ink-soft leading-relaxed whitespace-pre-line">{{ $laporan->deskripsi }}</p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-3 border-t border-primary/[0.06] text-xs">
                            <div>
                                <span class="text-ink-muted">Penanggung Jawab</span>
                                <p class="mt-0.5 font-semibold text-ink">{{ $laporan->instruksi_penanggung_jawab ?? 'Menunggu penugasan' }}</p>
                            </div>
                            @if ($laporan->alamat_lokasi)
                                <div>
                                    <span class="text-ink-muted">Alamat Lokasi</span>
                                    <p class="mt-0.5 font-semibold text-ink">{{ $laporan->alamat_lokasi }}</p>
                                </div>
                            @endif
                        </div>

                        @if ($fotoPaths->isNotEmpty())
                            <div class="pt-1">
                                <p class="text-xs font-semibold text-ink-soft mb-2">Foto Bukti</p>
                                <div class="grid grid-cols-1 {{ $fotoPaths->count() > 1 ? 'sm:grid-cols-2' : '' }} gap-2.5">
                                    @foreach ($fotoPaths as $fotoPath)
                                        @if (Storage::disk('public')->exists($fotoPath))
                                            <img src="{{ Storage::disk('public')->url($fotoPath) }}" data-lightbox data-title="Foto Bukti — {{ $laporan->nomor_laporan }}" alt="Bukti laporan {{ $laporan->nomor_laporan }}" class="w-full rounded-xl ring-1 ring-primary/[0.1] object-cover max-h-[280px] cursor-zoom-in hover:opacity-95 transition">
                                        @else
                                            <p class="text-xs text-ink-soft">Lampiran foto ({{ basename($fotoPath) }}).</p>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- FR-SAYA-04: Progres Penanganan --}}
                <x-card title="Progres Penanganan">
                    <x-slot:actions>
                        <span class="text-xs font-bold tabular-nums {{ $progres['is_rejected'] ? 'text-danger' : 'text-primary' }}">
                            {{ $progres['persentase'] }}%
                        </span>
                    </x-slot:actions>

                    <div class="space-y-4">
                        <div class="w-full h-2 rounded-full bg-primary-softer overflow-hidden ring-1 ring-primary/[0.08]">
                            <div
                                class="h-full rounded-full transition-all duration-300 {{ $progres['is_rejected'] ? 'bg-danger' : ($progres['is_review'] ? 'bg-warning' : 'bg-gradient-to-r from-primary to-secondary') }}"
                                style="width: {{ $progres['persentase'] }}%;"
                            ></div>
                        </div>

                        {{-- Stepper Ringkas --}}
                        <div class="grid grid-cols-3 sm:grid-cols-6 gap-1.5">
                            @foreach ($progres['steps'] as $step)
                                @php
                                    $stepClass = match ($step['state']) {
                                        'done' => 'bg-success/10 text-success ring-success/20',
                                        'current' => 'bg-primary-light text-primary ring-primary/25',
                                        'rejected' => 'bg-danger/10 text-danger ring-danger/25',
                                        default => 'bg-primary-softer/50 text-ink-muted ring-primary/[0.06]',
                                    };
                                    $stepIcon = match ($step['state']) {
                                        'done' => 'check-circle-2',
                                        'current' => 'loader',
                                        'rejected' => 'x-circle',
                                        default => 'circle',
                                    };
                                @endphp
                                <div class="px-2 py-2 rounded-xl ring-1 {{ $stepClass }} flex flex-col items-center text-center gap-1">
                                    <i data-lucide="{{ $stepIcon }}" class="w-3.5 h-3.5 shrink-0"></i>
                                    <span class="text-[10.5px] font-semibold leading-tight">{{ $step['label'] }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if ($laporan->instruksi_target_selesai)
                            <div class="flex items-center justify-between text-xs px-3 py-2 rounded-xl bg-primary-softer/70 ring-1 ring-primary/[0.06]">
                                <span class="text-ink-soft">Target Selesai</span>
                                <strong class="text-ink tabular-nums">{{ $laporan->instruksi_target_selesai->format('d M Y') }}</strong>
                            </div>
                        @endif

                        {{-- Catatan Perkembangan Petugas --}}
                        @if (count($progres['catatan_perkembangan']) > 0)
                            <div class="space-y-2 pt-1">
                                <p class="text-xs font-semibold text-ink-soft">Catatan Petugas</p>
                                @foreach ($progres['catatan_perkembangan'] as $catatan)
                                    <div class="border-l-2 border-primary/25 pl-3 py-0.5 text-xs space-y-0.5">
                                        <p class="font-semibold text-primary">{{ $catatan['label'] }}</p>
                                        <p class="text-ink-soft leading-relaxed">{{ $catatan['isi'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        {{-- Foto Bukti Penanganan / Peninjauan --}}
                        @if ($laporan->bukti_peninjauan && Storage::disk('public')->exists($laporan->bukti_peninjauan))
                            <div>
                                <p class="text-xs font-semibold text-ink-soft mb-2">Foto Lampiran Penanganan</p>
                                <img src="{{ Storage::disk('public')->url($laporan->bukti_peninjauan) }}" data-lightbox data-title="Foto Lampiran — {{ $laporan->nomor_laporan }}" alt="Bukti tambahan {{ $laporan->nomor_laporan }}" class="w-full rounded-xl ring-1 ring-primary/[0.1] object-cover max-h-[240px] cursor-zoom-in hover:opacity-95 transition">
                            </div>
                        @endif
                    </div>
                </x-card>

                {{-- FR-SAYA-03: Riwayat Status Kronologis --}}
                <x-card title="Riwayat Status">
                    <ol class="relative border-s border-primary/15 ml-2 space-y-4">
                        @foreach ($riwayatStatus as $item)
                            <li class="ms-4">
                                <span class="absolute -start-1.5 mt-1.5 w-3 h-3 rounded-full bg-white ring-2 ring-primary"></span>
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <x-badge :tone="$item['tone']">{{ $item['status_label'] }}</x-badge>
                                        <span class="text-[11px] font-mono text-ink-muted tabular-nums">
                                            {{ $item['waktu']?->format('d M Y, H:i') ?? '-' }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-semibold text-ink">{{ $item['judul'] }}</p>
                                    @if ($item['catatan'])
                                        <p class="text-xs text-ink-soft leading-relaxed">{{ $item['catatan'] }}</p>
                                    @endif
                                    <p class="text-[11px] text-ink-muted">{{ $item['oleh'] }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </x-card>
            </div>

            {{-- Kolom Kanan: Peta Mini Lokasi & Peninjauan Ulang (FR-SAYA-05) --}}
            <div class="lg:col-span-5 space-y-4">
                <x-card title="Lokasi Kejadian">
                    <div id="masyarakat-laporan-map" class="isolate w-full h-48 rounded-xl overflow-hidden ring-1 ring-primary/[0.1] bg-primary-softer"></div>
                    <p class="mt-2 text-[11px] text-ink-muted font-mono tabular-nums">
                        {{ $laporan->latitude }}, {{ $laporan->longitude }}
                    </p>
                </x-card>

                {{-- FR-SAYA-05: Peninjauan Ulang --}}
                @if ($peninjauan['can_submit'])
                    <x-card title="Peninjauan Ulang">
                        <p class="mb-3 text-xs text-ink-soft leading-relaxed">
                            Dapat diajukan 1 kali hingga <strong class="text-ink tabular-nums">{{ $peninjauan['deadline']->format('d M Y, H:i') }}</strong> jika hasil penanganan belum sesuai.
                        </p>

                        <form
                            method="POST"
                            action="{{ route('masyarakat.laporan-saya.peninjauan', $laporan) }}"
                            enctype="multipart/form-data"
                            class="space-y-3.5"
                            x-data="{ submitting: false }"
                            @submit="submitting = true"
                        >
                            @csrf

                            <x-textarea
                                label="Alasan Peninjauan Ulang"
                                name="alasan_peninjauan"
                                rows="3"
                                placeholder="Jelaskan kondisi lapangan terbaru..."
                                required
                            />

                            <div>
                                <label for="bukti_peninjauan" class="block text-xs font-semibold text-ink mb-1.5">
                                    Foto Bukti Baru (Opsional)
                                </label>
                                <input
                                    id="bukti_peninjauan"
                                    name="bukti_peninjauan"
                                    type="file"
                                    accept="image/jpeg,image/png"
                                    class="w-full text-xs text-ink file:mr-3 file:rounded-full file:border-0 file:bg-primary-light/80 file:px-3.5 file:py-1.5 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary-light"
                                />
                                @error('bukti_peninjauan')
                                    <p class="mt-1.5 text-xs text-danger font-medium">{{ $message }}</p>
                                @enderror
                            </div>

                            <x-button type="submit" variant="primary" size="md" icon="rotate-ccw" class="w-full" x-bind:disabled="submitting">
                                <span x-show="!submitting">Ajukan Peninjauan Ulang</span>
                                <span x-show="submitting" x-cloak>Mengirim...</span>
                            </x-button>
                        </form>
                    </x-card>
                @elseif ($peninjauan['already_submitted'])
                    <x-card title="Peninjauan Ulang">
                        <div class="space-y-2 text-xs">
                            <p class="text-ink-soft">{{ $peninjauan['reason_blocked'] }}</p>
                            @if (filled($laporan->alasan_peninjauan))
                                <div class="p-3 rounded-xl bg-primary-softer/70 ring-1 ring-primary/[0.06] text-ink leading-relaxed">
                                    {{ $laporan->alasan_peninjauan }}
                                </div>
                            @endif
                        </div>
                    </x-card>
                @else
                    <div class="rounded-2xl bg-white/80 ring-1 ring-primary/[0.08] px-4 py-3 text-xs text-ink-soft flex items-start gap-2.5">
                        <i data-lucide="info" class="w-4 h-4 text-primary/70 shrink-0 mt-0.5"></i>
                        <span>{{ $peninjauan['reason_blocked'] }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <x-gis-boundaries />
    <script>
        (function () {
            function initMasyarakatDetailMap() {
                const container = document.getElementById('masyarakat-laporan-map');
                if (!container || typeof L === 'undefined') return;
                if (container._leafletMap) container._leafletMap.remove();

                const lat = {{ (float) $laporan->latitude }};
                const lng = {{ (float) $laporan->longitude }};

                const map = L.map(container).setView([lat, lng], 16);
                container._leafletMap = map;

                window.SigapMap?.addBaseLayer(map);

                window.SigapGisBoundaries?.render(map, {
                    highlightRtId: @json($laporan->rt_id),
                    interactive: true,
                });

                @php
                    $issueHoverPayload = [
                        'fotoUrl' => $laporan->resolvedFotoUrl(),
                        'judul' => $laporan->judul,
                        'nomor' => $laporan->nomor_laporan,
                        'statusLabel' => $laporan->status->label(),
                        'kategori' => $laporan->kategori?->nama,
                        'rt' => $laporan->rt?->nama,
                        'color' => $laporan->status->mapColor(),
                    ];
                @endphp
                const detailMarker = L.marker([lat, lng]).addTo(map).bindPopup(@json($laporan->nomor_laporan . ' — ' . $laporan->judul));
                window.SigapMap?.bindIssueTooltip(detailMarker, @json($issueHoverPayload));
                detailMarker.openPopup();
            }

            window.__sigapHooks = window.__sigapHooks || {};
            if (!window.__sigapHooks.masyarakatDetailMap) {
                window.__sigapHooks.masyarakatDetailMap = initMasyarakatDetailMap;
                document.addEventListener('DOMContentLoaded', () => window.__sigapHooks.masyarakatDetailMap?.());
                document.addEventListener('livewire:navigated', () => window.__sigapHooks.masyarakatDetailMap?.());
            } else {
                window.__sigapHooks.masyarakatDetailMap = initMasyarakatDetailMap;
            }
        })();
    </script>
@endpush
