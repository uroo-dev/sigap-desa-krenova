@extends('layouts.app')

@section('title', 'Laporan Publik — SIGAP')

@section('content')
    @php
        use App\Enums\LaporanStatus;
        use Illuminate\Support\Facades\Storage;

        $statsData = $stats ?? ['total' => $laporan->total(), 'diproses' => 0, 'selesai' => 0, 'total_poin' => 0];
        $hasActiveFilter = ($search ?? '') !== '' || ($statusFilter ?? '') !== '' || ($kategoriFilter ?? null) !== null || ($rtFilter ?? null) !== null;
        $statusTabs = [
            '' => 'Semua',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'tinjau' => 'Tinjau Ulang',
        ];
    @endphp

    <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-6 sm:space-y-7">
        {{-- Header Portal Transparansi --}}
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 sm:gap-5" data-gsap="fade-up">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs uppercase tracking-[0.08em] text-[10.5px] font-bold">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    TRANSPARANSI PUBLIK
                </span>
                <h1 class="font-heading text-2xl sm:text-4xl font-extrabold tracking-tightest text-ink mt-2.5 leading-tight">
                    Pantau Progres <span class="text-primary">Laporan Warga</span>
                </h1>
                <p class="text-sm sm:text-base text-[#283830] mt-2 leading-relaxed">
                    Seluruh pengaduan terverifikasi dapat dipantau secara terbuka mulai dari tindak lanjut RT, arahan Kepala Desa, hingga penyelesaian lapangan. Identitas pelapor disamarkan demi privasi.
                </p>
            </div>

            <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2.5 w-full lg:w-auto shrink-0">
                <x-button :href="route('publik.peta')" variant="outline" size="md" icon="map" class="bg-white justify-center">
                    Lihat di Peta
                </x-button>
                <x-button :href="route('login')" variant="primary" size="md" icon="plus" class="justify-center">
                    Buat Laporan
                </x-button>
            </div>
        </div>

        {{-- Ringkasan Statistik Kinerja Penanganan (Rapi di Mobile 2-kolom & Desktop 4-kolom) --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4" data-gsap="fade-up">
            <div class="rounded-[20px] sm:rounded-[22px] bg-primary-dark bg-gradient-to-br from-primary-dark via-primary to-primary-mid text-white p-4 sm:p-5 sigap-shadow-green-card ring-1 ring-white/15 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="uppercase tracking-[0.07em] text-[10px] font-bold text-white/85 leading-snug">LAPORAN TERBUKA</p>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-white/15 ring-1 ring-white/20 flex items-center justify-center shrink-0">
                        <i data-lucide="clipboard-list" class="w-4 h-4 sm:w-5 sm:h-5 text-white"></i>
                    </div>
                </div>
                <div>
                    <p class="font-heading text-2xl sm:text-3xl font-extrabold text-white tabular-nums leading-none">{{ number_format($statsData['total'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-white/85 mt-1">Terverifikasi wilayah</p>
                </div>
            </div>

            <div class="rounded-[20px] sm:rounded-[22px] sigap-batik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="uppercase tracking-[0.07em] text-[10px] font-bold text-info leading-snug">PENANGANAN</p>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-blue-50 text-info ring-1 ring-blue-500/15 flex items-center justify-center shrink-0">
                        <i data-lucide="wrench" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
                <div>
                    <p class="font-heading text-2xl sm:text-3xl font-extrabold text-ink tabular-nums leading-none">{{ number_format($statsData['diproses'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#35443C] mt-1">Aktif dikerjakan</p>
                </div>
            </div>

            <div class="rounded-[20px] sm:rounded-[22px] sigap-batik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="uppercase tracking-[0.07em] text-[10px] font-bold text-success leading-snug">SELESAI TUNTAS</p>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-success/12 text-success ring-1 ring-success/20 flex items-center justify-center shrink-0">
                        <i data-lucide="check-circle-2" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
                <div>
                    <p class="font-heading text-2xl sm:text-3xl font-extrabold text-ink tabular-nums leading-none">{{ number_format($statsData['selesai'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#35443C] mt-1">RT &amp; validasi Kades</p>
                </div>
            </div>

            <div class="rounded-[20px] sm:rounded-[22px] sigap-batik-card p-4 sm:p-5 flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between gap-2">
                    <p class="uppercase tracking-[0.07em] text-[10px] font-bold text-amber-700 leading-snug">DUKUNGAN WARGA</p>
                    <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-500/20 flex items-center justify-center shrink-0">
                        <i data-lucide="users-round" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                    </div>
                </div>
                <div>
                    <p class="font-heading text-2xl sm:text-3xl font-extrabold text-ink tabular-nums leading-none">{{ number_format($statsData['total_poin'], 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#35443C] mt-1">Akumulasi poin pelapor</p>
                </div>
            </div>
        </div>

        {{-- Bar Pencarian & Filter Interaktif (Anti-wrap kacau di mobile) --}}
        <form method="GET" action="{{ route('publik.laporan') }}" class="rounded-[22px] sigap-batik-card p-4 sm:p-5 space-y-3.5" data-gsap="fade-up">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                <div class="flex items-center gap-1 p-1 rounded-full bg-[#EEF5F0] ring-1 ring-primary/[0.12] overflow-x-auto no-scrollbar max-w-full">
                    @foreach ($statusTabs as $key => $label)
                        <a
                            href="{{ route('publik.laporan', array_filter(['q' => $search ?? null, 'kategori' => $kategoriFilter ?? null, 'rt' => $rtFilter ?? null, 'status' => $key !== '' ? $key : null])) }}"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold whitespace-nowrap transition shrink-0 {{ ($statusFilter ?? '') === $key ? 'bg-primary text-white shadow-green' : 'text-[#283830] hover:text-primary' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                @if ($hasActiveFilter)
                    <a href="{{ route('publik.laporan') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline self-start sm:self-center">
                        <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                        <span>Reset Filter</span>
                    </a>
                @endif
            </div>

            <input type="hidden" name="status" value="{{ $statusFilter ?? '' }}">

            <div class="grid grid-cols-2 lg:grid-cols-12 gap-2.5 sm:gap-3 items-center">
                <div class="col-span-2 lg:col-span-5 relative">
                    <i data-lucide="search" class="w-4 h-4 text-[#4A5A52] absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                    <input
                        type="search"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="Cari no. laporan, judul, atau lokasi..."
                        class="w-full h-10 pl-10 pr-4 rounded-full bg-[#F5F9F6] ring-1 ring-primary/[0.16] text-sm text-ink placeholder-[#5B6670] focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/35"
                    >
                </div>

                <div class="col-span-1 lg:col-span-3">
                    <select name="kategori" class="w-full h-10 px-3.5 rounded-full bg-[#F5F9F6] ring-1 ring-primary/[0.16] text-xs sm:text-sm text-ink focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/35">
                        <option value="">Semua Kategori</option>
                        @foreach ($categories ?? collect() as $kat)
                            <option value="{{ $kat->id }}" @selected(($kategoriFilter ?? null) === $kat->id)>{{ $kat->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-1 lg:col-span-2">
                    <select name="rt" class="w-full h-10 px-3.5 rounded-full bg-[#F5F9F6] ring-1 ring-primary/[0.16] text-xs sm:text-sm text-ink focus:bg-white focus:outline-none focus:ring-2 focus:ring-primary/35">
                        <option value="">Semua RT</option>
                        @foreach ($rts ?? collect() as $rt)
                            <option value="{{ $rt->id }}" @selected(($rtFilter ?? null) === $rt->id)>{{ $rt->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-span-2 lg:col-span-2">
                    <x-button type="submit" variant="primary" size="md" icon="sliders-horizontal" class="w-full justify-center">
                        Terapkan
                    </x-button>
                </div>
            </div>
        </form>

        {{-- Daftar Kartu Laporan --}}
        @if ($laporan->isEmpty())
            <x-card data-gsap="fade-up">
                <x-empty-state
                    icon="clipboard-list"
                    title="{{ $hasActiveFilter ? 'Tidak ada laporan sesuai filter' : 'Belum ada laporan terverifikasi' }}"
                    description="{{ $hasActiveFilter ? 'Coba ubah kata kunci pencarian atau reset filter untuk melihat seluruh laporan terbuka.' : 'Laporan masyarakat yang telah diverifikasi RT akan ditampilkan di sini untuk transparansi publik.' }}"
                >
                    @if ($hasActiveFilter)
                        <x-slot:action>
                            <x-button :href="route('publik.laporan')" variant="outline" size="sm" icon="rotate-ccw">
                                Tampilkan Semua Laporan
                            </x-button>
                        </x-slot:action>
                    @endif
                </x-empty-state>
            </x-card>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6" data-gsap="fade-up">
                @foreach ($laporan as $item)
                    @php
                        $fotoUrl = ($item->foto && Storage::disk('public')->exists($item->foto))
                            ? Storage::disk('public')->url($item->foto)
                            : asset('images/laporan/laporan-'.(($loop->index % 4) + 1).'.jpg');

                        $progressStep = match ($item->status) {
                            LaporanStatus::DIVERIFIKASI_RT => 1,
                            LaporanStatus::DIAJUKAN_KE_KADES, LaporanStatus::DITINJAU_ULANG => 2,
                            LaporanStatus::DIINSTRUKSIKAN, LaporanStatus::DALAM_PROSES => 3,
                            LaporanStatus::SELESAI_RT, LaporanStatus::DIVALIDASI_KADES => 4,
                            default => 1,
                        };
                        $progressPercent = $progressStep * 25;
                    @endphp

                    <a
                        href="{{ route('publik.laporan.detail', $item) }}"
                        class="group h-full flex flex-col sigap-batik-card rounded-[22px] overflow-hidden transition-all duration-300 hover:-translate-y-1 hover:shadow-[0_22px_46px_-14px_rgba(27,94,59,0.22)] hover:ring-2 hover:ring-primary/35 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        {{-- Foto Cover dengan Overlay Nomor & Status --}}
                        <div class="relative w-full aspect-[16/9] overflow-hidden shrink-0 bg-primary-softer">
                            <img
                                src="{{ $fotoUrl }}"
                                alt="{{ $item->judul }}"
                                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                                loading="lazy"
                            >
                            <div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/55 to-transparent"></div>

                            <div class="absolute top-3 left-3 right-3 flex flex-wrap items-center justify-between gap-1.5">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full bg-white/95 backdrop-blur-sm text-[11px] font-mono font-bold text-ink shadow-xs tabular-nums whitespace-nowrap">
                                    {{ $item->nomor_laporan }}
                                </span>
                                <x-badge :status="$item->status" />
                            </div>

                            @if (($item->poin_laporan ?? 1) > 1)
                                <div class="absolute bottom-3 left-3">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-500 text-white text-[11px] font-bold shadow-xs tabular-nums">
                                        <i data-lucide="users" class="w-3 h-3"></i>
                                        <span>{{ $item->poin_laporan }} Pelapor Sekitar</span>
                                    </span>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col flex-1 p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[11px] font-semibold truncate">
                                    {{ $item->kategori?->nama ?? 'Umum' }}
                                </span>
                                <span class="text-[11px] text-[#4A5A52] font-medium shrink-0">
                                    {{ $item->created_at?->diffForHumans() }}
                                </span>
                            </div>

                            @if ($item->ai_urgensi || ($item->poin_laporan ?? 1) > 1 || $item->ai_verified === false)
                                <div class="mb-2.5">
                                    <x-laporan-ai-badges :laporan="$item" :anonymous="true" />
                                </div>
                            @endif

                            <h2 class="font-heading text-base font-extrabold tracking-tightest text-ink leading-snug group-hover:text-primary transition-colors line-clamp-2 mb-1.5">
                                {{ $item->judul }}
                            </h2>

                            <p class="text-xs sm:text-sm text-[#35443C] line-clamp-2 leading-relaxed mb-4">
                                {{ $item->deskripsi }}
                            </p>

                            {{-- Footer Selalu Sejajar Bawah: Progress Bar + Lokasi --}}
                            <div class="mt-auto space-y-3">
                                <div class="space-y-1.5">
                                    <div class="flex items-center justify-between text-[10.5px] font-semibold text-[#4A5A52]">
                                        <span>Tahap Penanganan</span>
                                        <span class="text-primary tabular-nums">{{ $progressPercent }}%</span>
                                    </div>
                                    <div class="h-1.5 w-full rounded-full bg-[#E5EEE8] overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r from-primary to-secondary transition-all duration-300" style="width: {{ $progressPercent }}%;"></div>
                                    </div>
                                </div>

                                <div class="pt-3 border-t border-primary/[0.1] flex items-center justify-between gap-3 text-xs">
                                    <span class="inline-flex items-center gap-1.5 text-[#35443C] font-medium min-w-0 truncate">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5 text-primary shrink-0"></i>
                                        <span class="truncate">{{ $item->rt?->nama ?? '-' }}@if($item->alamat_lokasi) · {{ $item->alamat_lokasi }}@endif</span>
                                    </span>

                                    <span class="inline-flex items-center gap-1 shrink-0 font-bold text-primary group-hover:translate-x-0.5 transition-transform">
                                        <span>Detail</span>
                                        <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="pt-2">{{ $laporan->links() }}</div>
        @endif
    </div>
@endsection
