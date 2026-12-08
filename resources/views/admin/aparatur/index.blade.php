@extends('layouts.admin')

@section('title', 'Aparatur & Bagan Pemerintahan — Admin SIGAP')
@section('page-title', 'Data Aparatur & Bagan Pemerintah Desa')
@section('page-subtitle', 'Tentukan daftar jabatan/pengurus bagan terlebih dahulu, lalu kelola pejabatnya — otomatis terstruktur di halaman publik')

@section('content')
    <div
        class="space-y-5"
        data-gsap="fade-up"
        x-data="{
            showStruktur: {{ $errors->hasAny(['nama', 'bagian', 'parent_id', 'urutan']) ? 'true' : 'false' }},
            editJabatan: null,
            openEditJabatan(item) {
                this.showStruktur = true;
                this.editJabatan = item;
            }
        }"
    >
        {{-- Ringkasan Aparatur & Tombol Aksi Utama --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
            <div class="rounded-2xl bg-gradient-to-br from-primary-mid via-primary to-primary-dark text-white shadow-green p-5 flex items-center justify-between">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-white/75">APARATUR AKTIF</p>
                    <p class="font-heading text-[28px] font-extrabold mt-1 tabular-nums">{{ number_format($aktifCount) }}</p>
                    <p class="text-[11px] text-white/80 mt-0.5">Total terdata: {{ number_format($totalCount) }} pejabat</p>
                </div>
                <div class="w-11 h-11 rounded-[14px] bg-white/15 ring-1 ring-white/20 flex items-center justify-center">
                    <i data-lucide="badge-check" class="w-5 h-5"></i>
                </div>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.1] shadow-soft p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/65">LANGKAH 1 · STRUKTUR BAGAN</p>
                    <p class="font-heading text-lg font-extrabold text-ink mt-0.5 tabular-nums">{{ $jabatanList->count() }} Slot Jabatan</p>
                    <p class="text-[11px] text-ink-soft">Tentukan jabatan apa saja di bagan</p>
                </div>
                <button
                    type="button"
                    @click="showStruktur = !showStruktur"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs font-semibold transition cursor-pointer ring-1 ring-primary/20"
                    :class="showStruktur ? 'bg-primary text-white shadow-green' : 'bg-primary-light/70 text-primary hover:bg-primary hover:text-white'"
                >
                    <i data-lucide="git-fork" class="w-3.5 h-3.5"></i>
                    <span x-text="showStruktur ? 'Tutup Panel' : 'Atur Pengurus'"></span>
                </button>
            </div>

            <div class="rounded-2xl bg-white/95 ring-1 ring-primary/[0.1] shadow-soft p-5 flex items-center justify-between gap-3">
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/65">LANGKAH 2 · DATA PEJABAT</p>
                    <p class="text-xs font-semibold text-ink mt-1">Tambah Perangkat / Ketua Wilayah</p>
                    <p class="text-[11px] text-ink-soft mt-0.5">Foto formal 3:4 &amp; arsip SK PDF</p>
                </div>
                <x-button :href="route('admin.aparatur.create')" :navigate="true" variant="primary" size="md" icon="plus">
                    Tambah
                </x-button>
            </div>
        </div>

        {{-- Panel Step 1: CRUD Struktur Jabatan / Daftar Pengurus Bagan --}}
        <div x-show="showStruktur" x-cloak x-transition>
            <x-card title="Kelola Pengurus &amp; Struktur Jabatan Bagan" subtitle="Tentukan nama jabatan, cabang posisi pada bagan (Pimpinan, Sekretariat/Kanan, Pelaksana Teknis/Kiri, Kewilayahan/Bawah), atasan langsung, serta urutannya.">
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-6">
                    {{-- Form Tambah Jabatan Baru --}}
                    <form method="POST" action="{{ route('admin.aparatur.jabatan.store') }}" class="xl:col-span-5 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/15 p-4 sm:p-5 space-y-3.5">
                        @csrf
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-primary/10">
                            <h4 class="font-heading text-sm font-bold text-ink flex items-center gap-2">
                                <i data-lucide="plus-circle" class="w-4 h-4 text-primary"></i>
                                <span>Tambah Jabatan / Pengurus Baru</span>
                            </h4>
                        </div>

                        <x-input label="Nama Jabatan / Pengurus" name="nama" placeholder="Contoh: Kaur Perencanaan / Operator Desa / Ketua BPD" required />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-select label="Posisi Cabang di Bagan" name="bagian" required>
                                @foreach (\App\Models\StrukturJabatan::bagianOptions() as $kodeBagian => $labelBagian)
                                    <option value="{{ $kodeBagian }}" @selected(old('bagian', 'sekretariat') === $kodeBagian)>{{ $labelBagian }}</option>
                                @endforeach
                            </x-select>

                            <x-select label="Induk / Atasan Struktur" name="parent_id">
                                <option value="">Tanpa Induk (Puncak)</option>
                                @foreach ($jabatanList as $opt)
                                    <option value="{{ $opt->id }}">{{ $opt->nama }} ({{ $opt->bagian }})</option>
                                @endforeach
                            </x-select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <x-input label="Urutan Tampil" name="urutan" type="number" min="1" max="999" :value="old('urutan', $jabatanList->max('urutan') + 1)" />
                            <x-input label="Keterangan Singkat (Opsional)" name="keterangan" placeholder="Tugas pokok jabatan" />
                        </div>

                        <div class="flex flex-wrap gap-4 pt-1 text-xs text-ink">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="tampil_di_bagan" value="1" checked class="rounded border-primary/30 text-primary">
                                <span>Tampil di Bagan Publik</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="wajib_wilayah" value="1" class="rounded border-primary/30 text-primary">
                                <span>Berbasis Wilayah (Dusun/RW/RT)</span>
                            </label>
                            <input type="hidden" name="aktif" value="1">
                        </div>

                        <div class="pt-2">
                            <x-button type="submit" variant="primary" size="sm" icon="plus" class="w-full justify-center">
                                Tambahkan ke Struktur Bagan
                            </x-button>
                        </div>
                    </form>

                    {{-- Daftar Jabatan Tersedia (Editable & Deletable) --}}
                    <div class="xl:col-span-7 space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="font-heading text-sm font-bold text-ink">Daftar Jabatan dalam Struktur ({{ $jabatanList->count() }})</h4>
                            <span class="text-[11px] text-ink-soft">Klik Edit untuk mengubah nama, cabang bagan, atau urutan</span>
                        </div>

                        <div class="overflow-x-auto rounded-2xl ring-1 ring-primary/10 bg-white">
                            <table class="w-full text-left border-collapse text-xs">
                                <thead>
                                    <tr class="bg-primary-softer/70 border-b border-primary/10 uppercase tracking-[0.06em] text-[10px] font-bold text-primary/70">
                                        <th class="px-3.5 py-2.5">#</th>
                                        <th class="px-3.5 py-2.5">Jabatan</th>
                                        <th class="px-3.5 py-2.5">Cabang Bagan &amp; Induk</th>
                                        <th class="px-3.5 py-2.5 text-center">Pejabat</th>
                                        <th class="px-3.5 py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-primary/[0.06]">
                                    @forelse ($jabatanList as $slot)
                                        <tr class="hover:bg-primary-light/25">
                                            <td class="px-3.5 py-2.5 font-mono text-ink-muted tabular-nums">{{ $slot->urutan }}</td>
                                            <td class="px-3.5 py-2.5">
                                                <p class="font-bold text-ink">{{ $slot->nama }}</p>
                                                @if ($slot->keterangan)
                                                    <p class="text-[11px] text-ink-soft truncate max-w-[200px]">{{ $slot->keterangan }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-2.5">
                                                <span class="inline-block px-2 py-0.5 rounded-full bg-primary-softer text-primary font-semibold text-[10.5px]">
                                                    {{ ucfirst($slot->bagian) }}
                                                </span>
                                                @if ($slot->parent)
                                                    <p class="text-[10.5px] text-ink-soft mt-0.5">Induk: {{ $slot->parent->nama }}</p>
                                                @endif
                                            </td>
                                            <td class="px-3.5 py-2.5 text-center">
                                                <span class="inline-flex items-center px-2 py-0.5 rounded-full font-bold tabular-nums {{ $slot->aktif_count > 0 ? 'bg-success/10 text-success' : 'bg-amber-500/10 text-amber-700' }}">
                                                    {{ $slot->aktif_count }}
                                                </span>
                                            </td>
                                            <td class="px-3.5 py-2.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="openEditJabatan(@js([
                                                            'id' => $slot->id,
                                                            'nama' => $slot->nama,
                                                            'bagian' => $slot->bagian,
                                                            'parent_id' => $slot->parent_id ? (string) $slot->parent_id : '',
                                                            'urutan' => $slot->urutan,
                                                            'wajib_wilayah' => (bool) $slot->wajib_wilayah,
                                                            'tampil_di_bagan' => (bool) $slot->tampil_di_bagan,
                                                            'aktif' => (bool) $slot->aktif,
                                                            'keterangan' => $slot->keterangan,
                                                            'update_url' => route('admin.aparatur.jabatan.update', $slot),
                                                        ]))"
                                                        class="px-2.5 py-1 rounded-full bg-white ring-1 ring-primary/20 text-primary font-semibold hover:bg-primary-light/60 cursor-pointer"
                                                    >
                                                        Edit
                                                    </button>
                                                    <form method="POST" action="{{ route('admin.aparatur.jabatan.destroy', $slot) }}" onsubmit="return confirm('Hapus jabatan {{ addslashes($slot->nama) }} dari struktur bagan?')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="px-2.5 py-1 rounded-full bg-danger/10 text-danger font-semibold hover:bg-danger hover:text-white transition cursor-pointer">
                                                            Hapus
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="px-4 py-6 text-center text-ink-soft">Belum ada slot jabatan terdaftar. Tambahkan melalui form di sebelah kiri.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </x-card>
        </div>

        {{-- Modal Edit Struktur Jabatan --}}
        <div
            x-show="editJabatan !== null"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/45 p-4"
            @keydown.escape.window="editJabatan = null"
        >
            <div class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-lift ring-1 ring-primary/15 space-y-4" @click.outside="editJabatan = null">
                <div class="flex items-center justify-between gap-2 pb-3 border-b border-primary/10">
                    <h3 class="font-heading text-base font-extrabold text-ink">Edit Jabatan Struktur</h3>
                    <button type="button" @click="editJabatan = null" class="text-ink-muted hover:text-ink cursor-pointer">
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                <template x-if="editJabatan">
                    <form method="POST" :action="editJabatan.update_url" class="space-y-3.5">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-semibold text-ink mb-1">Nama Jabatan</label>
                            <input type="text" name="nama" x-model="editJabatan.nama" required class="w-full h-10 px-3.5 rounded-xl bg-white ring-1 ring-primary/20 text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/40">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-ink mb-1">Posisi Cabang Bagan</label>
                                <select name="bagian" x-model="editJabatan.bagian" required class="w-full h-10 px-3 rounded-xl bg-white ring-1 ring-primary/20 text-sm text-ink">
                                    @foreach (\App\Models\StrukturJabatan::bagianOptions() as $kodeBagian => $labelBagian)
                                        <option value="{{ $kodeBagian }}">{{ $labelBagian }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink mb-1">Induk / Atasan</label>
                                <select name="parent_id" x-model="editJabatan.parent_id" class="w-full h-10 px-3 rounded-xl bg-white ring-1 ring-primary/20 text-sm text-ink">
                                    <option value="">Tanpa Induk (Puncak)</option>
                                    @foreach ($jabatanList as $opt)
                                        <option value="{{ $opt->id }}">{{ $opt->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-ink mb-1">Urutan Tampil</label>
                                <input type="number" name="urutan" x-model="editJabatan.urutan" min="1" max="999" class="w-full h-10 px-3.5 rounded-xl bg-white ring-1 ring-primary/20 text-sm text-ink">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-ink mb-1">Keterangan</label>
                                <input type="text" name="keterangan" x-model="editJabatan.keterangan" class="w-full h-10 px-3.5 rounded-xl bg-white ring-1 ring-primary/20 text-sm text-ink">
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-4 text-xs text-ink pt-1">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="tampil_di_bagan" value="1" :checked="editJabatan.tampil_di_bagan" class="rounded border-primary/30 text-primary">
                                <span>Tampil di Bagan Publik</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="wajib_wilayah" value="1" :checked="editJabatan.wajib_wilayah" class="rounded border-primary/30 text-primary">
                                <span>Berbasis Wilayah</span>
                            </label>
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="aktif" value="1" :checked="editJabatan.aktif" class="rounded border-primary/30 text-primary">
                                <span>Aktif</span>
                            </label>
                        </div>

                        <div class="flex justify-end gap-2 pt-3 border-t border-primary/10">
                            <x-button type="button" variant="outline" size="sm" @click="editJabatan = null">Batal</x-button>
                            <x-button type="submit" variant="primary" size="sm" icon="save">Simpan Perubahan</x-button>
                        </div>
                    </form>
                </template>
            </div>
        </div>

        {{-- Bagan Cabang Pemerintahan Desa (Live Interactive Org Chart) --}}
        <x-card title="Bagan Cabang Pemerintahan Desa" subtitle="Klik '+ Isi Jabatan' pada slot kosong untuk langsung mengisi pejabatnya, atau Edit/Hapus langsung dari kotak bagan. Perubahan langsung tersinkron ke halaman publik.">
            <x-struktur-bagan :bagan="$bagan" mode="admin" />
        </x-card>

        {{-- Filter Bar Data Pejabat --}}
        <form method="GET" action="{{ route('admin.aparatur.index') }}" class="flex flex-col sm:flex-row flex-wrap items-stretch sm:items-center gap-2.5">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama, NIP, atau email..."
                class="flex-1 min-w-[200px] max-w-sm h-10 px-4 rounded-full bg-white/95 ring-1 ring-primary/[0.14] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
            <select name="jabatan" class="h-10 px-4 rounded-full bg-white/95 ring-1 ring-primary/[0.14] shadow-soft text-sm text-ink">
                <option value="">Semua Jabatan</option>
                @foreach ($jabatanList as $slot)
                    <option value="slot:{{ $slot->id }}" @selected($jabatanFilter === 'slot:'.$slot->id)>{{ $slot->nama }}</option>
                @endforeach
            </select>
            <select name="status" class="h-10 px-4 rounded-full bg-white/95 ring-1 ring-primary/[0.14] shadow-soft text-sm text-ink">
                <option value="">Semua Status</option>
                <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                <option value="tidak_aktif" @selected($statusFilter === 'tidak_aktif')>Tidak Aktif</option>
            </select>
            <x-button type="submit" variant="secondary" size="md" icon="search">Filter</x-button>
        </form>

        {{-- Tabel Daftar Lengkap Pejabat --}}
        <x-card :flush="true">
            @if ($aparatur->isEmpty())
                <x-empty-state icon="badge-check" title="Belum ada data aparatur desa" description="Tambahkan Kepala Desa, Sekretaris, Kaur/Kasi, Kadus, RW, dan RT." />
            @else
                <div class="hidden md:block overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-6 py-3.5">Pejabat &amp; NIP</th>
                                <th class="px-6 py-3.5">Jabatan &amp; Wilayah</th>
                                <th class="px-6 py-3.5">Masa Jabatan</th>
                                <th class="px-6 py-3.5">Status &amp; SK</th>
                                <th class="px-6 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06] text-sm">
                            @foreach ($aparatur as $item)
                                <tr class="hover:bg-primary-light/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-12 rounded-xl overflow-hidden bg-primary-softer ring-1 ring-primary/10 shrink-0 flex items-center justify-center">
                                                @if ($item->foto)
                                                    <img src="{{ Storage::url($item->foto) }}" alt="{{ $item->nama_lengkap }}" class="w-full h-full object-cover">
                                                @else
                                                    <i data-lucide="user" class="w-4 h-4 text-primary/60"></i>
                                                @endif
                                            </div>
                                            <div>
                                                <p class="font-semibold text-ink">{{ $item->nama_lengkap }}</p>
                                                <p class="text-xs text-ink-soft font-mono">
                                                    {{ $item->nip ? 'NIP ' . $item->nip : ($item->no_hp ?: 'Tanpa NIP') }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <x-badge tone="primary">{{ $item->jabatan_label }}</x-badge>
                                        <div class="text-xs text-ink-soft mt-1">
                                            @if ($item->wilayah) Wilayah: {{ $item->wilayah->nama }} @endif
                                            @if ($item->parent) · Atasan: {{ $item->parent->nama_lengkap }} @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs font-mono text-ink-soft">
                                        {{ $item->masa_jabatan_mulai?->format('d/m/Y') ?? '-' }} — {{ $item->masa_jabatan_selesai?->format('d/m/Y') ?? 'Sekarang' }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <x-badge :tone="$item->status === 'aktif' ? 'success' : 'neutral'">
                                                {{ $item->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                                            </x-badge>
                                            @if ($item->sk_pengangkatan)
                                                <a href="{{ route('admin.aparatur.sk', $item) }}" target="_blank" class="text-xs font-semibold text-primary hover:underline">
                                                    SK PDF
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-button :href="route('admin.aparatur.edit', $item)" :navigate="true" variant="outline" size="sm" icon="pencil">Edit</x-button>
                                            <form method="POST" action="{{ route('admin.aparatur.destroy', $item) }}" onsubmit="return confirm('Hapus data aparatur {{ addslashes($item->nama_lengkap) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <x-button type="submit" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile Cards --}}
                <div class="md:hidden divide-y divide-primary/[0.06]">
                    @foreach ($aparatur as $item)
                        <div class="p-4 space-y-2.5">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-semibold text-sm text-ink">{{ $item->nama_lengkap }}</p>
                                    <p class="text-xs text-primary font-medium">{{ $item->jabatan_label }}</p>
                                </div>
                                <x-badge :tone="$item->status === 'aktif' ? 'success' : 'neutral'">{{ ucfirst(str_replace('_', ' ', $item->status)) }}</x-badge>
                            </div>
                            <p class="text-xs text-ink-soft">
                                {{ $item->wilayah?->nama ?? 'Kantor Desa' }} · {{ $item->no_hp ?? '-' }}
                            </p>
                            <div class="flex items-center gap-2">
                                <x-button :href="route('admin.aparatur.edit', $item)" :navigate="true" variant="outline" size="sm" class="flex-1">Edit</x-button>
                                @if ($item->sk_pengangkatan)
                                    <x-button :href="route('admin.aparatur.sk', $item)" target="_blank" variant="ghost" size="sm">SK</x-button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-card>
    </div>
@endsection
