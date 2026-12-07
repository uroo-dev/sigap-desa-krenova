<div class="space-y-5">
    {{-- Panel Cepat: Cari No. KK -> Muncul Tabel KK -> Langsung Tambah Anggota di Bawahnya --}}
    <x-card title="Kelola Anggota KK Cepat (Tanpa Muter-Muter)" subtitle="Cari Nomor KK atau nama kepala keluarga, lihat susunan anggota di tabel, lalu tambahkan anggota baru langsung di bawahnya">
        <form wire:submit="searchQuickKk" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            <div class="relative flex-1">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="text"
                    wire:model="quickKkSearch"
                    placeholder="Ketik 16 digit No. KK, 4 digit terakhir, atau nama kepala keluarga..."
                    class="w-full h-11 pl-10 pr-4 rounded-full bg-primary-softer/70 ring-1 ring-primary/15 text-sm text-ink placeholder-ink-muted font-mono focus:outline-none focus:ring-2 focus:ring-primary/35"
                >
            </div>
            <x-button type="submit" variant="primary" size="md" icon="search">Cari KK</x-button>
            @if ($quickKeluarga)
                <x-button type="button" wire:click="clearQuickKk" variant="ghost" size="md" icon="x">Tutup Panel KK</x-button>
            @endif
        </form>

        @if ($quickKeluarga)
            @php
                $quickKepala = $quickKeluarga->resolvedKepala();
            @endphp
            <div class="mt-5 pt-5 border-t border-primary/[0.08] space-y-5">
                {{-- Info KK Terpilih & Aksi Cepat --}}
                <div class="p-4 rounded-2xl bg-primary-softer/75 ring-1 ring-primary/15 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="uppercase tracking-[0.08em] text-[10px] font-bold text-primary/70">NOMOR KK:</span>
                            <span class="font-mono text-base font-extrabold text-ink tabular-nums">
                                {{ ($canViewFullKk && $revealQuickKkNumber) ? $quickKeluarga->no_kk : $quickKeluarga->masked_no_kk }}
                            </span>
                            @if ($canViewFullKk)
                                <button
                                    type="button"
                                    wire:click="toggleQuickKkVisibility"
                                    class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-white ring-1 ring-primary/15 text-primary hover:bg-primary-light transition cursor-pointer"
                                    title="{{ $revealQuickKkNumber ? 'Sembunyikan No. KK' : 'Tampilkan No. KK lengkap' }}"
                                >
                                    <i data-lucide="{{ $revealQuickKkNumber ? 'eye-off' : 'eye' }}" class="w-3.5 h-3.5"></i>
                                </button>
                            @endif
                            <x-badge tone="primary">{{ $quickKeluarga->anggota->count() }} Anggota</x-badge>
                        </div>
                        <p class="text-sm font-semibold text-ink">
                            Kepala Keluarga: {{ $quickKepala?->nama_lengkap ?? 'Belum ditetapkan' }}
                            <span class="font-normal text-ink-soft">· {{ $quickKeluarga->rt?->nama ?? '-' }} @if($quickKeluarga->alamat) · {{ $quickKeluarga->alamat }} @endif</span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <x-button :href="route('admin.masyarakat.keluarga.preview', $quickKeluarga)" target="_blank" variant="secondary" size="sm" icon="printer">
                            Pratinjau &amp; Cetak KK RI
                        </x-button>
                        <x-button :href="route('admin.masyarakat.keluarga.show', $quickKeluarga)" :navigate="true" variant="outline" size="sm" icon="external-link">
                            Halaman Penuh
                        </x-button>
                    </div>
                </div>

                {{-- Tabel Daftar Anggota Keluarga Saat Ini --}}
                <div class="overflow-x-auto rounded-2xl ring-1 ring-primary/[0.08] bg-white">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                                <th class="px-4 py-3">No</th>
                                <th class="px-4 py-3">Nama Lengkap</th>
                                <th class="px-4 py-3">NIK (Tombol Mata)</th>
                                <th class="px-4 py-3">L/P &amp; Tgl Lahir</th>
                                <th class="px-4 py-3">Hubungan KK</th>
                                <th class="px-4 py-3 text-right">Aksi Anggota</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-primary/[0.06]">
                            @forelse ($quickKeluarga->anggota as $idx => $ang)
                                @php
                                    $angNikOpen = $canViewFullKk && in_array($ang->id, $revealedMemberNikIds, true);
                                @endphp
                                <tr wire:key="quick-member-{{ $ang->id }}" class="hover:bg-primary-softer/40 transition-colors">
                                    <td class="px-4 py-3 font-mono text-xs text-ink-soft">{{ $idx + 1 }}</td>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-ink">{{ $ang->nama_lengkap }}</p>
                                        <p class="text-[11px] text-ink-soft">{{ $ang->pekerjaan ?: '-' }} · {{ $ang->status_perkawinan ?: '-' }}</p>
                                    </td>
                                    <td class="px-4 py-3 font-mono text-xs tabular-nums">
                                        <div class="inline-flex items-center gap-1.5">
                                            <span class="{{ $angNikOpen ? 'font-bold text-ink' : 'text-ink-soft' }}">
                                                {{ $angNikOpen ? $ang->nik : $ang->masked_nik }}
                                            </span>
                                            @if ($canViewFullKk)
                                                <button
                                                    type="button"
                                                    wire:click="toggleMemberNik({{ $ang->id }})"
                                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full text-ink-muted hover:text-primary hover:bg-primary-light transition cursor-pointer"
                                                    title="{{ $angNikOpen ? 'Sembunyikan NIK' : 'Tampilkan NIK' }}"
                                                >
                                                    <i data-lucide="{{ $angNikOpen ? 'eye-off' : 'eye' }}" class="w-3.5 h-3.5"></i>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-ink-soft">
                                        {{ $ang->jenis_kelamin === 'P' ? 'Perempuan' : 'Laki-laki' }} · {{ $ang->tanggal_lahir?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-badge tone="{{ $ang->status_keluarga === 'kepala_keluarga' ? 'primary' : 'info' }}">
                                            {{ $ang->status_keluarga_label }}
                                        </x-badge>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            @if ($ang->status_keluarga !== 'kepala_keluarga')
                                                <x-button type="button" wire:click="setAsKepala({{ $ang->id }})" variant="ghost" size="sm">Jadikan Kepala</x-button>
                                            @endif
                                            <x-button :href="route('admin.masyarakat.warga.preview', $ang)" target="_blank" variant="ghost" size="sm" icon="id-card">KTP</x-button>
                                            <x-button type="button" wire:click="removeQuickMember({{ $ang->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Keluarkan</x-button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-xs text-ink-soft">
                                        Belum ada anggota terdaftar dalam KK ini. Tambahkan anggota keluarga baru langsung lewat formulir di bawah ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Form Tambah Anggota Keluarga Langsung Di Bawah Tabel --}}
                <div class="p-5 rounded-2xl bg-white ring-1 ring-primary/15 shadow-soft space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h4 class="font-heading text-sm font-bold text-ink">Tambah Anggota ke KK Ini</h4>
                            <p class="text-xs text-ink-soft">Otomatis mewarisi wilayah RT dan alamat Kartu Keluarga ini.</p>
                        </div>
                        <div class="inline-flex p-1 rounded-full bg-primary-softer/90 ring-1 ring-primary/10 gap-1">
                            <button
                                type="button"
                                wire:click="$set('memberMode', 'baru')"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer {{ $memberMode === 'baru' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary' }}"
                            >
                                Penduduk Baru
                            </button>
                            <button
                                type="button"
                                wire:click="$set('memberMode', 'existing')"
                                class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer {{ $memberMode === 'existing' ? 'bg-primary text-white shadow-soft' : 'text-ink-soft hover:text-primary' }}"
                            >
                                Tautkan Penduduk Lama
                            </button>
                        </div>
                    </div>

                    <form wire:submit="saveQuickMember" class="space-y-4">
                        @if ($memberMode === 'existing')
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Pilih Penduduk Terdaftar <span class="text-danger">*</span></label>
                                    <select wire:model="existingWargaId" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <option value="">Pilih penduduk...</option>
                                        @foreach ($availableWarga as $optW)
                                            <option value="{{ $optW->id }}">{{ $optW->nama_lengkap }}</option>
                                        @endforeach
                                    </select>
                                    @error('existingWargaId') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Status Hubungan Keluarga <span class="text-danger">*</span></label>
                                    <select wire:model="memberStatusKeluarga" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        @foreach (\App\Support\SiakStandards::STATUS_KELUARGA as $hkKey => $hkLabel)
                                            <option value="{{ $hkKey }}">{{ $hkLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('memberStatusKeluarga') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">NIK (16 Digit SIAK) <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="memberNik" maxlength="16" placeholder="3301xxxxxxxxxxxx" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] font-mono text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('memberNik') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" wire:model="memberNama" placeholder="Nama lengkap sesuai KTP/Akta" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('memberNama') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Hubungan Dalam Keluarga <span class="text-danger">*</span></label>
                                    <select wire:model="memberStatusKeluarga" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        @foreach (\App\Support\SiakStandards::STATUS_KELUARGA as $hkKey => $hkLabel)
                                            <option value="{{ $hkKey }}">{{ $hkLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Jenis Kelamin <span class="text-danger">*</span></label>
                                    <select wire:model="memberJk" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <option value="L">Laki-laki</option>
                                        <option value="P">Perempuan</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Tempat Lahir</label>
                                    <input type="text" wire:model="memberTempatLahir" placeholder="Kabupaten / Kota" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Tanggal Lahir <span class="text-danger">*</span></label>
                                    <input type="date" wire:model="memberTglLahir" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                    @error('memberTglLahir') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Agama</label>
                                    <select wire:model="memberAgama" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        @foreach (\App\Support\SiakStandards::AGAMA as $ag)
                                            <option value="{{ $ag }}">{{ $ag }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Status Perkawinan</label>
                                    <select wire:model="memberStatusPerkawinan" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        @foreach (\App\Support\SiakStandards::STATUS_PERKAWINAN as $sp)
                                            <option value="{{ $sp }}">{{ $sp }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-ink mb-1.5">Pekerjaan</label>
                                    <input type="text" wire:model="memberPekerjaan" placeholder="Contoh: Pelajar / Petani" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                                </div>
                            </div>
                        @endif

                        <div class="flex justify-end pt-2">
                            <x-button type="submit" variant="primary" size="md" icon="user-plus">
                                {{ $memberMode === 'existing' ? 'Tautkan Penduduk ke KK Ini' : 'Tambahkan Anggota Baru ke KK Ini' }}
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </x-card>

    {{-- Toolbar Daftar Semua Kartu Keluarga --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 flex-1">
            <div class="relative flex-1 max-w-sm">
                <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Filter tabel KK: alamat, No. KK, atau anggota..."
                    class="w-full h-10 pl-10 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
            </div>

            <select wire:model.live="rtFilter" class="w-full sm:w-auto h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua RT</option>
                @foreach ($rtList as $rt)
                    <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                @endforeach
            </select>

            <select wire:model.live="statusFilter" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
                <option value="">Semua Status KK</option>
                @foreach (\App\Support\SiakStandards::STATUS_KK as $skk => $skkLabel)
                    <option value="{{ $skk }}">{{ $skkLabel }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-button
                :href="route('admin.masyarakat.keluarga.export', ['rt_id' => $rtFilter, 'status_kk' => $statusFilter])"
                variant="secondary"
                size="md"
                icon="download"
            >
                Export KK
            </x-button>
            <x-button type="button" wire:click="openCreateModal" variant="primary" size="md" icon="plus">
                Tambah Kartu Keluarga
            </x-button>
        </div>
    </div>

    <x-card :flush="true">
        @if ($keluarga->isEmpty())
            <x-empty-state icon="home" title="Belum ada data Kartu Keluarga" description="Tambahkan data Kartu Keluarga beserta wilayah RT." />
        @else
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-primary-softer/70 border-b border-primary/[0.06] uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">
                            <th class="px-6 py-3.5">No. KK (Tersensor)</th>
                            <th class="px-6 py-3.5">Kepala Keluarga &amp; Alamat</th>
                            <th class="px-6 py-3.5">RT</th>
                            <th class="px-6 py-3.5">Anggota</th>
                            <th class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-primary/[0.06] text-sm">
                        @foreach ($keluarga as $item)
                            @php
                                $kepala = $item->resolvedKepala();
                            @endphp
                            <tr wire:key="kk-row-{{ $item->id }}" class="hover:bg-primary-light/30 transition-colors">
                                <td class="px-6 py-4 font-mono text-xs text-ink-soft tabular-nums">
                                    <div>{{ $item->masked_no_kk }}</div>
                                    <div class="text-[10.5px] text-primary/70">{{ \App\Support\SiakStandards::STATUS_KK[$item->status_kk ?? 'aktif'] ?? 'Aktif' }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-ink">{{ $kepala?->nama_lengkap ?? 'Belum ditetapkan' }}</div>
                                    <div class="text-xs text-ink-soft">{{ $item->alamat ?? '-' }}</div>
                                </td>
                                <td class="px-6 py-4 text-ink-soft">{{ $item->rt?->nama ?? '-' }}</td>
                                <td class="px-6 py-4"><x-badge tone="primary">{{ $item->anggota_count }} orang</x-badge></td>
                                <td class="px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <x-button type="button" wire:click="selectQuickKk({{ $item->id }})" variant="secondary" size="sm" icon="user-plus">+ Anggota</x-button>
                                        <x-button :href="route('admin.masyarakat.keluarga.preview', $item)" target="_blank" variant="ghost" size="sm" icon="printer">Cetak</x-button>
                                        <x-button type="button" wire:click="openDetailModal({{ $item->id }})" variant="ghost" size="sm" icon="eye">Detail</x-button>
                                        <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil">Edit</x-button>
                                        <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="md:hidden divide-y divide-primary/[0.06]">
                @foreach ($keluarga as $item)
                    @php
                        $kepala = $item->resolvedKepala();
                    @endphp
                    <div wire:key="kk-card-{{ $item->id }}" class="p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-sm text-ink">{{ $kepala?->nama_lengkap ?? 'Belum ditetapkan' }}</p>
                                <p class="font-mono text-xs text-ink-soft mt-0.5">{{ $item->masked_no_kk }}</p>
                            </div>
                            <x-badge tone="primary">{{ $item->anggota_count }} orang</x-badge>
                        </div>
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-soft">
                            <span>{{ $item->rt?->nama ?? 'RT belum diisi' }}</span>
                            <span aria-hidden="true">&middot;</span>
                            <span class="min-w-0">{{ $item->alamat ?? '-' }}</span>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <x-button type="button" wire:click="selectQuickKk({{ $item->id }})" variant="secondary" size="sm" icon="user-plus">+ Anggota</x-button>
                            <x-button :href="route('admin.masyarakat.keluarga.preview', $item)" target="_blank" variant="ghost" size="sm" icon="printer">Cetak</x-button>
                            <x-button type="button" wire:click="openEditModal({{ $item->id }})" variant="outline" size="sm" icon="pencil" class="flex-1">Edit</x-button>
                            <x-button type="button" wire:click="confirmDelete({{ $item->id }})" variant="ghost" size="sm" class="text-danger hover:bg-danger/10">Hapus</x-button>
                        </div>
                    </div>
                @endforeach
            </div>

            @if ($keluarga->hasPages())
                <div class="px-6 py-4 border-t border-primary/[0.06]">{{ $keluarga->links() }}</div>
            @endif
        @endif
    </x-card>

    <x-modal :show="$showFormModal" :title="$editingId ? 'Edit Kartu Keluarga' : 'Tambah Kartu Keluarga'" maxWidth="lg">
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Nomor KK (16 Digit) <span class="text-danger">*</span></label>
                <input type="text" wire:model="no_kk" maxlength="16" placeholder="3301xxxxxxxxxxxx" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] font-mono text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                @error('no_kk') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Wilayah RT</label>
                    <select wire:model="rt_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Pilih RT...</option>
                        @foreach ($rtList as $rt)
                            <option value="{{ $rt->id }}">{{ $rt->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Tetapkan Kepala Keluarga</label>
                    <select wire:model="kepala_warga_id" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <option value="">Atur Nanti (Langsung Tambah Setelah Simpan)</option>
                        @foreach ($wargaOptions as $opt)
                            <option value="{{ $opt->id }}">{{ $opt->nama_lengkap }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Tanggal Terbit KK</label>
                    <input type="date" wire:model="tanggal_terbit_kk" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Status KK</label>
                    <select wire:model="status_kk" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                        @foreach (\App\Support\SiakStandards::STATUS_KK as $skk => $skkLabel)
                            <option value="{{ $skk }}">{{ $skkLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-ink mb-1.5">Kode Klasifikasi</label>
                    <input type="text" wire:model="kode_klasifikasi" placeholder="Opsional" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Alamat Kartu Keluarga</label>
                <textarea wire:model="alamat" rows="2" class="w-full p-4 rounded-2xl bg-white ring-1 ring-primary/[0.12] text-sm focus:outline-none focus:ring-2 focus:ring-primary/30"></textarea>
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="save">{{ $editingId ? 'Simpan Perubahan' : 'Simpan KK & Tambah Anggota' }}</x-button>
            </div>
        </form>
    </x-modal>

    <x-modal :show="$showDetailModal && $detailKeluarga" title="Detail Kartu Keluarga" maxWidth="lg">
        @if ($detailKeluarga)
            <div class="space-y-4 text-sm">
                <div class="p-4 rounded-2xl bg-primary-softer/70 ring-1 ring-primary/[0.08] space-y-2">
                    <div class="flex justify-between">
                        <span class="text-ink-soft">No. KK</span>
                        <span class="font-mono font-bold text-ink">{{ $canViewFullKk ? $detailKeluarga->no_kk : $detailKeluarga->masked_no_kk }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-soft">Wilayah RT</span>
                        <span class="text-ink">{{ $detailKeluarga->rt?->nama ?? '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-ink-soft">Alamat</span>
                        <span class="text-ink text-right">{{ $detailKeluarga->alamat ?? '-' }}</span>
                    </div>
                </div>
                <div>
                    <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60 mb-2">ANGGOTA KELUARGA ({{ $detailKeluarga->anggota->count() }})</p>
                    <div class="divide-y divide-primary/[0.06] rounded-2xl ring-1 ring-primary/[0.06] bg-white">
                        @forelse ($detailKeluarga->anggota as $ang)
                            <div class="px-4 py-2.5 flex justify-between items-center text-xs">
                                <span class="font-semibold text-ink">{{ $ang->nama_lengkap }}</span>
                                <x-badge tone="primary">{{ ucwords(str_replace('_', ' ', $ang->status_keluarga)) }}</x-badge>
                            </div>
                        @empty
                            <div class="px-4 py-3 text-xs text-ink-soft">Belum ada anggota terdaftar dalam KK ini.</div>
                        @endforelse
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-primary/[0.06]">
                    <div class="flex gap-2">
                        <x-button type="button" wire:click="selectQuickKk({{ $detailKeluarga->id }})" onclick="document.querySelector('[wire\\:submit=searchQuickKk]')?.scrollIntoView({behavior:'smooth'})" variant="secondary" size="sm" icon="user-plus">Tambah Anggota</x-button>
                        <x-button :href="route('admin.masyarakat.keluarga.preview', $detailKeluarga)" target="_blank" variant="outline" size="sm" icon="printer">Cetak KK RI</x-button>
                    </div>
                    <x-button type="button" wire:click="closeModals" variant="outline" size="md">Tutup</x-button>
                </div>
            </div>
        @endif
    </x-modal>

    <x-modal :show="$showDeleteModal" title="Hapus Kartu Keluarga?" maxWidth="md">
        <p class="text-sm text-ink-soft">Hapus Kartu Keluarga <strong class="font-mono text-ink">{{ $deleteLabel }}</strong>?</p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteConfirmed" variant="danger" size="md">Ya, Hapus</x-button>
        </div>
    </x-modal>
</div>
