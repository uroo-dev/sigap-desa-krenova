@props([
    'bagan',
    'mode' => 'public', // 'public' | 'admin'
])

@php
    $isAdmin = $mode === 'admin';
    $pimpinan = collect($bagan['pimpinan'] ?? []);
    $sekdes = $bagan['sekdes'] ?? null;
    $sekretariatChildren = collect($bagan['sekretariat_children'] ?? []);
    $teknis = collect($bagan['teknis'] ?? []);
    $kadus = collect($bagan['kadus'] ?? []);
    $rwRtMembers = collect($bagan['rw_rt_members'] ?? []);
    $tambahan = collect($bagan['tambahan'] ?? []);

    $hasTree = $pimpinan->isNotEmpty()
        || $sekdes !== null
        || $sekretariatChildren->isNotEmpty()
        || $teknis->isNotEmpty()
        || $kadus->isNotEmpty()
        || $tambahan->isNotEmpty();

    $renderMemberAvatar = static function (array $member, bool $dark = false): string {
        if (! empty($member['foto_url'])) {
            return '<img src="'.e($member['foto_url']).'" alt="'.e($member['nama']).'" class="w-11 h-11 rounded-xl object-cover ring-1 '.($dark ? 'ring-white/30' : 'ring-primary/15').' shrink-0" loading="lazy">';
        }

        $bgClass = $dark
            ? 'bg-white/15 text-white ring-1 ring-white/25'
            : 'bg-[#EAF3ED] text-primary ring-1 ring-primary/15';

        return '<div class="w-11 h-11 rounded-xl '.$bgClass.' font-heading font-extrabold text-xs flex items-center justify-center shrink-0">'.e($member['initials'] ?? 'PD').'</div>';
    };
@endphp

@if (! $hasTree && $rwRtMembers->isEmpty())
    <x-card>
        <x-empty-state
            icon="git-fork"
            title="Struktur organisasi belum terisi"
            description="{{ $isAdmin ? 'Tambahkan jabatan pada panel Kelola Struktur Jabatan lalu isi data pejabatnya.' : 'Struktur pemerintahan desa akan tampil di sini setelah dilengkapi oleh Admin.' }}"
        />
    </x-card>
@else
    <div class="space-y-8">
        {{-- TAMPILAN BAGAN HIERARKI DESKTOP (Sesuai Permendagri: Kepala Desa -> Kiri Pelaksana Teknis | Kanan Sekretariat + Kaur | Bawah Kepala Dusun) --}}
        <div class="hidden lg:block rounded-[26px] {{ $isAdmin ? 'bg-primary-softer/55 ring-1 ring-primary/10' : 'bg-white/75 backdrop-blur-md ring-1 ring-primary/[0.14] shadow-[0_14px_34px_-12px_rgba(15,61,38,0.12)]' }} p-6 xl:p-8 overflow-x-auto">
            <div class="min-w-[920px] flex flex-col items-center">
                {{-- LEVEL 1: PIMPINAN PUNCAK (KEPALA DESA) --}}
                <div class="flex flex-wrap justify-center gap-4">
                    @foreach ($pimpinan as $slot)
                        @php $members = collect($slot['members'] ?? []); @endphp
                        @forelse ($members as $member)
                            <div class="w-72 rounded-2xl bg-primary-dark bg-gradient-to-br from-primary-dark via-primary to-primary-mid text-white p-4 sigap-shadow-green-card ring-1 ring-white/20 relative">
                                <div class="flex items-center gap-3">
                                    {!! $renderMemberAvatar($member, true) !!}
                                    <div class="min-w-0 flex-1">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full bg-white/15 ring-1 ring-white/20 text-[10px] font-bold uppercase tracking-[0.06em] text-white">
                                            {{ $slot['nama'] }}
                                        </span>
                                        <h4 class="font-heading text-sm font-extrabold text-white mt-1 leading-snug truncate" title="{{ $member['nama'] }}">
                                            {{ $member['nama'] }}
                                        </h4>
                                        <p class="text-[11px] text-white/85 truncate">
                                            {{ $member['periode'] ? 'Masa bakti '.$member['periode'] : ($member['wilayah'] ?? 'Pemerintah Desa') }}
                                        </p>
                                    </div>
                                </div>
                                @if ($isAdmin)
                                    <div class="mt-3 pt-2.5 border-t border-white/15 flex items-center justify-between gap-2 text-[11px]">
                                        <span class="font-mono text-white/75 truncate">{{ $member['nip'] ? 'NIP '.$member['nip'] : ($member['no_hp'] ?? '-') }}</span>
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="px-2 py-0.5 rounded-full bg-white/15 hover:bg-white/25 text-white font-semibold transition">Edit</a>
                                            <form method="POST" action="{{ route('admin.aparatur.destroy', $member['id']) }}" onsubmit="return confirm('Hapus pejabat {{ addslashes($member['nama']) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2 py-0.5 rounded-full bg-red-500/80 hover:bg-red-500 text-white font-semibold transition cursor-pointer">Hapus</button>
                                            </form>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="w-72 rounded-2xl border-2 border-dashed border-primary/30 bg-white/90 p-4 text-center">
                                <p class="text-[10.5px] font-bold uppercase tracking-[0.06em] text-primary">{{ $slot['nama'] }}</p>
                                <p class="text-xs text-[#4A5A52] mt-1">Posisi belum terisi</p>
                                @if ($isAdmin && $slot['id'])
                                    <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="inline-flex items-center gap-1 mt-2 px-3 py-1 rounded-full bg-primary text-white text-[11px] font-semibold hover:bg-primary-dark transition">
                                        <i data-lucide="plus" class="w-3 h-3"></i> Isi Jabatan
                                    </a>
                                @endif
                            </div>
                        @endforelse
                    @endforeach
                </div>

                {{-- BATANG UTAMA VERTIKAL + PERCABANGAN KIRI (TEKNIS) & KANAN (SEKRETARIAT) --}}
                <div class="relative w-full grid grid-cols-12 pt-8">
                    {{-- Garis vertikal batang tengah (dari Kepala Desa terus turun ke Kewilayahan) --}}
                    <div class="pointer-events-none absolute left-1/2 top-0 bottom-0 -translate-x-1/2 w-[2px] bg-primary/35"></div>
                    {{-- Titik simpul percabangan Sekretariat (atas) & Teknis (bawah dikit seperti bagan resmi) --}}
                    <div class="pointer-events-none absolute left-1/2 top-0 -translate-x-1/2 w-2.5 h-2.5 rounded-full bg-primary"></div>

                    {{-- CABANG KIRI: PELAKSANA TEKNIS (KASI) --}}
                    <div class="col-span-6 pr-6 pt-10 relative">
                        {{-- Garis penghubung horizontal dari batang utama menuju Pelaksana Teknis --}}
                        <div class="pointer-events-none absolute right-0 top-10 w-1/2 border-t-2 border-primary/35"></div>

                        <div class="relative pt-5">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs text-[10.5px] font-bold uppercase tracking-[0.06em]">
                                    <i data-lucide="layers" class="w-3 h-3"></i>
                                    Pelaksana Teknis (Kasi)
                                </span>
                            </div>

                            @if ($teknis->isNotEmpty())
                                <div class="relative pt-4 border-t-2 border-primary/30 grid gap-3" style="grid-template-columns: repeat({{ min(3, max(1, $teknis->count())) }}, minmax(0, 1fr));">
                                    @foreach ($teknis as $slot)
                                        @php $members = collect($slot['members'] ?? []); @endphp
                                        <div class="relative flex flex-col">
                                            <div class="w-[2px] h-4 bg-primary/30 mx-auto -mt-4 mb-1"></div>
                                            @forelse ($members as $member)
                                                <div class="h-full rounded-2xl sigap-batik-card p-3.5 flex flex-col justify-between transition hover:-translate-y-0.5 hover:ring-primary/35">
                                                    <div>
                                                        <span class="inline-block px-2 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[10px] font-bold uppercase tracking-[0.04em]">
                                                            {{ $slot['nama'] }}
                                                        </span>
                                                        <div class="flex items-center gap-2.5 mt-2">
                                                            {!! $renderMemberAvatar($member, false) !!}
                                                            <div class="min-w-0">
                                                                <h5 class="font-heading text-xs font-bold text-ink leading-snug line-clamp-2">{{ $member['nama'] }}</h5>
                                                                @if (! empty($member['periode']))
                                                                    <p class="text-[10.5px] text-[#4A5A52] mt-0.5">{{ $member['periode'] }}</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @if ($isAdmin)
                                                        <div class="mt-2.5 pt-2 border-t border-primary/[0.08] flex items-center justify-between gap-1 text-[10.5px]">
                                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="font-semibold text-primary hover:underline">Edit</a>
                                                            <form method="POST" action="{{ route('admin.aparatur.destroy', $member['id']) }}" onsubmit="return confirm('Hapus pejabat {{ addslashes($member['nama']) }}?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </div>
                                            @empty
                                                <div class="h-full rounded-2xl border border-dashed border-primary/25 bg-white/80 p-3.5 text-center flex flex-col items-center justify-center">
                                                    <span class="text-[10px] font-bold uppercase text-primary">{{ $slot['nama'] }}</span>
                                                    <span class="text-[11px] text-[#4A5A52] mt-1">Belum terisi</span>
                                                    @if ($isAdmin && $slot['id'])
                                                        <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="mt-2 px-2.5 py-0.5 rounded-full bg-primary-light text-primary text-[10.5px] font-semibold hover:bg-primary hover:text-white transition">+ Isi</a>
                                                    @endif
                                                </div>
                                            @endforelse
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- CABANG KANAN: SEKRETARIAT DESA (SEKDES -> KAUR TU & UMUM, KAUR KEUANGAN, KAUR PERENCANAAN) --}}
                    <div class="col-span-6 pl-6 relative">
                        {{-- Garis penghubung horizontal dari batang utama menuju kotak Sekretaris Desa --}}
                        <div class="pointer-events-none absolute left-0 top-6 w-1/2 border-t-2 border-primary/35"></div>

                        <div class="flex flex-col items-center">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs text-[10.5px] font-bold uppercase tracking-[0.06em] mb-2">
                                <i data-lucide="briefcase" class="w-3 h-3"></i>
                                Sekretariat Desa
                            </span>

                            @if ($sekdes)
                                @php $sekdesMembers = collect($sekdes['members'] ?? []); @endphp
                                <div class="w-64">
                                    @forelse ($sekdesMembers as $member)
                                        <div class="rounded-2xl sigap-batik-card ring-primary/25 p-3.5 shadow-[0_14px_30px_-10px_rgba(15,61,38,0.16)]">
                                            <div class="flex items-center gap-3">
                                                {!! $renderMemberAvatar($member, false) !!}
                                                <div class="min-w-0 flex-1">
                                                    <span class="inline-block px-2 py-0.5 rounded-full bg-primary text-white text-[10px] font-bold uppercase tracking-[0.04em]">
                                                        {{ $sekdes['nama'] }}
                                                    </span>
                                                    <h5 class="font-heading text-xs font-bold text-ink mt-1 leading-snug truncate">{{ $member['nama'] }}</h5>
                                                    @if (! empty($member['periode']))
                                                        <p class="text-[10.5px] text-[#4A5A52]">Masa bakti {{ $member['periode'] }}</p>
                                                    @endif
                                                </div>
                                            </div>
                                            @if ($isAdmin)
                                                <div class="mt-2.5 pt-2 border-t border-primary/[0.08] flex items-center justify-between gap-2 text-[10.5px]">
                                                    <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="font-semibold text-primary hover:underline">Edit</a>
                                                    <form method="POST" action="{{ route('admin.aparatur.destroy', $member['id']) }}" onsubmit="return confirm('Hapus pejabat {{ addslashes($member['nama']) }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="rounded-2xl border border-dashed border-primary/25 bg-white/80 p-3 text-center">
                                            <p class="text-[10.5px] font-bold uppercase text-primary">{{ $sekdes['nama'] }}</p>
                                            <p class="text-[11px] text-[#4A5A52] mt-0.5">Belum terisi</p>
                                            @if ($isAdmin && $sekdes['id'])
                                                <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $sekdes['id']]) }}" wire:navigate class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full bg-primary-light text-primary text-[10.5px] font-semibold">+ Isi Jabatan</a>
                                            @endif
                                        </div>
                                    @endforelse
                                </div>
                            @endif

                            @if ($sekretariatChildren->isNotEmpty())
                                <div class="w-[2px] h-5 bg-primary/35"></div>
                                <div class="w-full relative pt-4 border-t-2 border-primary/30 grid gap-3" style="grid-template-columns: repeat({{ min(3, max(1, $sekretariatChildren->count())) }}, minmax(0, 1fr));">
                                    @foreach ($sekretariatChildren as $slot)
                                        @php $members = collect($slot['members'] ?? []); @endphp
                                        <div class="relative flex flex-col">
                                            <div class="w-[2px] h-4 bg-primary/30 mx-auto -mt-4 mb-1"></div>
                                            @forelse ($members as $member)
                                                <div class="h-full rounded-2xl sigap-batik-card p-3.5 flex flex-col justify-between transition hover:-translate-y-0.5 hover:ring-primary/35">
                                                    <div>
                                                        <span class="inline-block px-2 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[10px] font-bold uppercase tracking-[0.04em]">
                                                            {{ $slot['nama'] }}
                                                        </span>
                                                        <div class="flex items-center gap-2.5 mt-2">
                                                            {!! $renderMemberAvatar($member, false) !!}
                                                            <div class="min-w-0">
                                                                <h5 class="font-heading text-xs font-bold text-ink leading-snug line-clamp-2">{{ $member['nama'] }}</h5>
                                                                @if (! empty($member['periode']))
                                                                    <p class="text-[10.5px] text-[#4A5A52] mt-0.5">{{ $member['periode'] }}</p>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    @if ($isAdmin)
                                                        <div class="mt-2.5 pt-2 border-t border-primary/[0.08] flex items-center justify-between gap-1 text-[10.5px]">
                                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="font-semibold text-primary hover:underline">Edit</a>
                                                            <form method="POST" action="{{ route('admin.aparatur.destroy', $member['id']) }}" onsubmit="return confirm('Hapus pejabat {{ addslashes($member['nama']) }}?')">
                                                                @csrf
                                                                @method('DELETE')
                                                                <button type="submit" class="font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                                            </form>
                                                        </div>
                                                    @endif
                                                </div>
                                            @empty
                                                <div class="h-full rounded-2xl border border-dashed border-primary/25 bg-white/80 p-3.5 text-center flex flex-col items-center justify-center">
                                                    <span class="text-[10px] font-bold uppercase text-primary">{{ $slot['nama'] }}</span>
                                                    <span class="text-[11px] text-[#4A5A52] mt-1">Belum terisi</span>
                                                    @if ($isAdmin && $slot['id'])
                                                        <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="mt-2 px-2.5 py-0.5 rounded-full bg-primary-light text-primary text-[10.5px] font-semibold hover:bg-primary hover:text-white transition">+ Isi</a>
                                                    @endif
                                                </div>
                                            @endforelse
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- LEVEL BAWAH: PELAKSANA KEWILAYAHAN (KEPALA DUSUN) --}}
                @if ($kadus->isNotEmpty())
                    <div class="w-full flex flex-col items-center">
                        <div class="w-[2px] h-7 bg-primary/35"></div>
                        <div class="w-2.5 h-2.5 rounded-full bg-primary -mt-1 mb-2"></div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs text-[10.5px] font-bold uppercase tracking-[0.06em] mb-3">
                            <i data-lucide="map-pinned" class="w-3 h-3"></i>
                            Pelaksana Kewilayahan
                            @if ($isAdmin && $kadus->first()['id'])
                                <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $kadus->first()['id']]) }}" wire:navigate class="ml-1 px-2 py-0.5 rounded-full bg-primary text-white hover:bg-primary-dark transition text-[10px]">+ Tambah</a>
                            @endif
                        </span>

                        @php
                            $kadusCards = collect();
                            foreach ($kadus as $slot) {
                                $members = collect($slot['members'] ?? []);
                                if ($members->isEmpty()) {
                                    $kadusCards->push(['empty' => true, 'slot' => $slot]);
                                } else {
                                    foreach ($members as $m) {
                                        $kadusCards->push(['empty' => false, 'slot' => $slot, 'member' => $m]);
                                    }
                                }
                            }
                        @endphp

                        <div class="w-full relative pt-4 border-t-2 border-primary/30 flex flex-wrap justify-center gap-4">
                            @foreach ($kadusCards as $entry)
                                <div class="relative w-64">
                                    <div class="w-[2px] h-4 bg-primary/30 mx-auto -mt-4 mb-1"></div>
                                    @if ($entry['empty'])
                                        <div class="rounded-2xl border border-dashed border-primary/25 bg-white/80 p-3.5 text-center">
                                            <span class="text-[10px] font-bold uppercase text-primary">{{ $entry['slot']['nama'] }}</span>
                                            <p class="text-[11px] text-[#4A5A52] mt-1">Belum terisi</p>
                                            @if ($isAdmin && $entry['slot']['id'])
                                                <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $entry['slot']['id']]) }}" wire:navigate class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-primary-light text-primary text-[10.5px] font-semibold">+ Isi Jabatan</a>
                                            @endif
                                        </div>
                                    @else
                                        @php $member = $entry['member']; @endphp
                                        <div class="rounded-2xl sigap-batik-card p-3.5 transition hover:-translate-y-0.5 hover:ring-primary/35">
                                            <div class="flex items-center gap-3">
                                                {!! $renderMemberAvatar($member, false) !!}
                                                <div class="min-w-0 flex-1">
                                                    <span class="inline-block px-2 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[10px] font-bold uppercase tracking-[0.04em]">
                                                        {{ $entry['slot']['nama'] }}
                                                    </span>
                                                    <h5 class="font-heading text-xs font-bold text-ink mt-1 truncate">{{ $member['nama'] }}</h5>
                                                    <p class="text-[11px] text-[#35443C] truncate">{{ $member['wilayah'] ?? 'Wilayah Dusun' }}</p>
                                                </div>
                                            </div>
                                            @if ($isAdmin)
                                                <div class="mt-2.5 pt-2 border-t border-primary/[0.08] flex items-center justify-between gap-1 text-[10.5px]">
                                                    <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="font-semibold text-primary hover:underline">Edit</a>
                                                    <form method="POST" action="{{ route('admin.aparatur.destroy', $member['id']) }}" onsubmit="return confirm('Hapus pejabat {{ addslashes($member['nama']) }}?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                                    </form>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- JIKA ADA CABANG TAMBAHAN / PENGURUS LAIN YANG DITAMBAHKAN ADMIN --}}
                @if ($tambahan->isNotEmpty())
                    <div class="w-full flex flex-col items-center mt-6 pt-6 border-t border-dashed border-primary/20">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white text-primary ring-1 ring-primary/15 shadow-xs text-[10.5px] font-bold uppercase tracking-[0.06em] mb-3">
                            <i data-lucide="sparkles" class="w-3 h-3"></i>
                            Kelembagaan &amp; Pengurus Tambahan
                        </span>
                        <div class="flex flex-wrap justify-center gap-3 w-full">
                            @foreach ($tambahan as $slot)
                                @php $members = collect($slot['members'] ?? []); @endphp
                                @forelse ($members as $member)
                                    <div class="w-60 rounded-2xl sigap-batik-card p-3.5">
                                        <span class="inline-block px-2 py-0.5 rounded-full bg-secondary-light text-primary text-[10px] font-bold uppercase">{{ $slot['nama'] }}</span>
                                        <div class="flex items-center gap-2.5 mt-2">
                                            {!! $renderMemberAvatar($member, false) !!}
                                            <div class="min-w-0">
                                                <h5 class="font-heading text-xs font-bold text-ink truncate">{{ $member['nama'] }}</h5>
                                                <p class="text-[11px] text-[#4A5A52] truncate">{{ $member['wilayah'] ?? ($member['keterangan'] ?: 'Pemerintah Desa') }}</p>
                                            </div>
                                        </div>
                                        @if ($isAdmin)
                                            <div class="mt-2 pt-2 border-t border-primary/[0.08] flex items-center justify-between text-[10.5px]">
                                                <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="font-semibold text-primary hover:underline">Edit</a>
                                                <form method="POST" action="{{ route('admin.aparatur.destroy', $member['id']) }}" onsubmit="return confirm('Hapus pejabat {{ addslashes($member['nama']) }}?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="font-semibold text-danger hover:underline cursor-pointer">Hapus</button>
                                                </form>
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="w-60 rounded-2xl border border-dashed border-primary/25 bg-white/80 p-3.5 text-center">
                                        <span class="text-[10px] font-bold uppercase text-primary">{{ $slot['nama'] }}</span>
                                        <p class="text-[11px] text-[#4A5A52] mt-1">Belum terisi</p>
                                        @if ($isAdmin && $slot['id'])
                                            <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="inline-block mt-2 px-2.5 py-0.5 rounded-full bg-primary-light text-primary text-[10.5px] font-semibold">+ Isi Jabatan</a>
                                        @endif
                                    </div>
                                @endforelse
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- TAMPILAN BAGAN MOBILE & TABLET (< lg): Pohon Vertikal Terstruktur & Kompak --}}
        <div class="lg:hidden space-y-3.5 sm:space-y-5">
            {{-- 1. Pimpinan --}}
            <div class="space-y-2">
                <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary">1. Pimpinan Pemerintahan</p>
                @foreach ($pimpinan as $slot)
                    @forelse ($slot['members'] as $member)
                        <div class="rounded-2xl bg-primary-dark bg-gradient-to-br from-primary-dark to-primary text-white p-3.5 sm:p-4 sigap-shadow-green-card flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                {!! $renderMemberAvatar($member, true) !!}
                                <div class="min-w-0">
                                    <span class="inline-block px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-bold uppercase">{{ $slot['nama'] }}</span>
                                    <h4 class="font-heading text-sm font-bold text-white mt-1 truncate">{{ $member['nama'] }}</h4>
                                </div>
                            </div>
                            @if ($isAdmin)
                                <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="px-2.5 py-1 rounded-full bg-white/20 text-[11px] font-semibold shrink-0">Edit</a>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-2xl border border-dashed border-primary/30 bg-white p-3 text-xs text-[#4A5A52] flex items-center justify-between">
                            <span>{{ $slot['nama'] }} — Belum terisi</span>
                            @if ($isAdmin && $slot['id'])
                                <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="text-primary font-semibold">+ Isi</a>
                            @endif
                        </div>
                    @endforelse
                @endforeach
            </div>

            {{-- 2. Sekretariat & 3. Pelaksana Teknis & 4. Kewilayahan --}}
            <div class="pl-3 sm:pl-4 border-l-2 border-primary/30 space-y-3.5 sm:space-y-5">
                @if ($sekdes || $sekretariatChildren->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary">2. Sekretariat Desa</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach (collect([$sekdes])->filter()->concat($sekretariatChildren) as $slot)
                                @forelse ($slot['members'] as $member)
                                    <div class="rounded-xl sm:rounded-2xl sigap-batik-card p-2.5 sm:p-3.5 flex items-center justify-between gap-2.5">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            {!! $renderMemberAvatar($member, false) !!}
                                            <div class="min-w-0">
                                                <span class="inline-block px-2 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[9.5px] sm:text-[10px] font-bold uppercase">{{ $slot['nama'] }}</span>
                                                <h5 class="font-heading text-xs font-bold text-ink mt-0.5 sm:mt-1 truncate">{{ $member['nama'] }}</h5>
                                            </div>
                                        </div>
                                        @if ($isAdmin)
                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="text-xs font-semibold text-primary shrink-0">Edit</a>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-xl border border-dashed border-primary/25 bg-white/80 px-3 py-2 text-xs text-[#4A5A52] flex justify-between">
                                        <span>{{ $slot['nama'] }} — Belum terisi</span>
                                        @if ($isAdmin && $slot['id'])
                                            <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="text-primary font-semibold">+ Isi</a>
                                        @endif
                                    </div>
                                @endforelse
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($teknis->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary">3. Pelaksana Teknis (Kasi)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($teknis as $slot)
                                @forelse ($slot['members'] as $member)
                                    <div class="rounded-xl sm:rounded-2xl sigap-batik-card p-2.5 sm:p-3.5 flex items-center justify-between gap-2.5">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            {!! $renderMemberAvatar($member, false) !!}
                                            <div class="min-w-0">
                                                <span class="inline-block px-2 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[9.5px] sm:text-[10px] font-bold uppercase">{{ $slot['nama'] }}</span>
                                                <h5 class="font-heading text-xs font-bold text-ink mt-0.5 sm:mt-1 truncate">{{ $member['nama'] }}</h5>
                                            </div>
                                        </div>
                                        @if ($isAdmin)
                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="text-xs font-semibold text-primary shrink-0">Edit</a>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-xl border border-dashed border-primary/25 bg-white/80 px-3 py-2 text-xs text-[#4A5A52] flex justify-between">
                                        <span>{{ $slot['nama'] }} — Belum terisi</span>
                                        @if ($isAdmin && $slot['id'])
                                            <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="text-primary font-semibold">+ Isi</a>
                                        @endif
                                    </div>
                                @endforelse
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($kadus->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary">4. Pelaksana Kewilayahan (Kadus)</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($kadus as $slot)
                                @foreach ($slot['members'] as $member)
                                    <div class="rounded-xl sm:rounded-2xl sigap-batik-card p-2.5 sm:p-3.5 flex items-center justify-between gap-2.5">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            {!! $renderMemberAvatar($member, false) !!}
                                            <div class="min-w-0">
                                                <span class="inline-block px-2 py-0.5 rounded-full bg-[#EAF3ED] text-primary text-[9.5px] sm:text-[10px] font-bold uppercase">{{ $slot['nama'] }}</span>
                                                <h5 class="font-heading text-xs font-bold text-ink mt-0.5 sm:mt-1 truncate">{{ $member['nama'] }}</h5>
                                                <p class="text-[10.5px] sm:text-[11px] text-[#35443C] truncate">{{ $member['wilayah'] ?? '-' }}</p>
                                            </div>
                                        </div>
                                        @if ($isAdmin)
                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="text-xs font-semibold text-primary shrink-0">Edit</a>
                                        @endif
                                    </div>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($tambahan->isNotEmpty())
                    <div class="space-y-2">
                        <p class="text-[10.5px] font-bold uppercase tracking-[0.08em] text-primary">5. Kelembagaan &amp; Pengurus Tambahan</p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach ($tambahan as $slot)
                                @forelse ($slot['members'] as $member)
                                    <div class="rounded-xl sm:rounded-2xl sigap-batik-card p-2.5 sm:p-3.5 flex items-center justify-between gap-2.5">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            {!! $renderMemberAvatar($member, false) !!}
                                            <div class="min-w-0">
                                                <span class="inline-block px-2 py-0.5 rounded-full bg-secondary-light text-primary text-[9.5px] sm:text-[10px] font-bold uppercase">{{ $slot['nama'] }}</span>
                                                <h5 class="font-heading text-xs font-bold text-ink mt-0.5 sm:mt-1 truncate">{{ $member['nama'] }}</h5>
                                            </div>
                                        </div>
                                        @if ($isAdmin)
                                            <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="text-xs font-semibold text-primary shrink-0">Edit</a>
                                        @endif
                                    </div>
                                @empty
                                    <div class="rounded-xl border border-dashed border-primary/25 bg-white/80 px-3 py-2 text-xs text-[#4A5A52] flex justify-between">
                                        <span>{{ $slot['nama'] }} — Belum terisi</span>
                                        @if ($isAdmin && $slot['id'])
                                            <a href="{{ route('admin.aparatur.create', ['struktur_jabatan_id' => $slot['id']]) }}" wire:navigate class="text-primary font-semibold">+ Isi</a>
                                        @endif
                                    </div>
                                @endforelse
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- SUB-BAGAN KEWILAYAHAN: KETUA RW & KETUA RT --}}
        @if ($rwRtMembers->isNotEmpty())
            <div class="rounded-2xl {{ $isAdmin ? 'bg-white ring-1 ring-primary/12' : 'sigap-batik-card' }} p-3.5 sm:p-5 space-y-3 sm:space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-xl bg-[#EAF3ED] text-primary flex items-center justify-center shrink-0">
                            <i data-lucide="home" class="w-4 h-4"></i>
                        </span>
                        <div>
                            <h4 class="font-heading text-sm font-bold text-ink">Jajaran Ketua RW &amp; Ketua RT</h4>
                            <p class="text-[11px] sm:text-xs text-[#4A5A52]">Pengurus kewilayahan aktif ({{ $rwRtMembers->count() }} pengurus).</p>
                        </div>
                    </div>
                    @if ($isAdmin)
                        <a href="{{ route('admin.aparatur.create') }}" wire:navigate class="text-xs font-semibold text-primary hover:underline">+ Tambah Ketua RW / RT</a>
                    @endif
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
                    @foreach ($rwRtMembers as $member)
                        <div class="rounded-xl bg-[#F2F7F3] ring-1 ring-primary/[0.12] p-2.5 sm:p-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                                {!! $renderMemberAvatar($member, false) !!}
                                <div class="min-w-0">
                                    <span class="inline-block px-1.5 py-0.5 sm:px-2 rounded-full bg-white text-primary ring-1 ring-primary/12 text-[9px] sm:text-[10px] font-bold uppercase">{{ $member['jabatan'] }}</span>
                                    <p class="font-heading text-[11.5px] sm:text-xs font-bold text-ink mt-0.5 sm:mt-1 truncate">{{ $member['nama'] }}</p>
                                    <p class="text-[10px] sm:text-[10.5px] text-[#35443C] truncate">{{ $member['wilayah'] ?? '-' }}</p>
                                </div>
                            </div>
                            @if ($isAdmin)
                                <a href="{{ route('admin.aparatur.edit', $member['id']) }}" wire:navigate class="px-2 py-0.5 sm:py-1 rounded-full bg-white ring-1 ring-primary/15 text-[10.5px] font-semibold text-primary shrink-0 self-end sm:self-center">Edit</a>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
@endif
