<div class="space-y-6 pb-24">
    {{-- Header Role Tabs & Buat Role Baru --}}
    <div class="rounded-[24px] bg-white/85 backdrop-blur-xl ring-1 ring-primary/[0.08] shadow-soft p-4 sm:p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <p class="uppercase tracking-[0.08em] text-[10.5px] font-bold text-primary/60">DAFTAR ROLE TERDAFTAR</p>
                <h2 class="font-heading text-base font-bold text-ink mt-0.5">Pilih Role untuk Mengatur Matrix Hak Akses</h2>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($selectedRole && ! $isSystemRole)
                    <x-button type="button" wire:click="confirmDeleteRole" variant="outline" size="sm" icon="trash-2" class="text-danger border-danger/30 hover:bg-danger/10">
                        Hapus Role {{ $selectedRole->name }}
                    </x-button>
                @endif
                <x-button type="button" wire:click="openCreateRoleModal" variant="primary" size="md" icon="plus">
                    Buat Role Baru
                </x-button>
            </div>
        </div>

        {{-- Interactive Role Tabs --}}
        <div class="flex flex-wrap items-center gap-2.5 pt-1">
            @foreach ($roles as $role)
                @php
                    $isActive = $selectedRole && $selectedRole->id === $role->id;
                    $roleIsAdmin = $role->name === 'admin';
                    $roleIsSystem = \App\Support\PermissionCatalog::isSystemRole($role);
                @endphp
                <button
                    type="button"
                    wire:click="selectRole({{ $role->id }})"
                    wire:key="role-tab-{{ $role->id }}"
                    class="group inline-flex items-center gap-2.5 px-4 py-2.5 rounded-2xl text-left transition-all cursor-pointer {{ $isActive ? 'bg-gradient-to-r from-primary to-primary-mid text-white shadow-green ring-1 ring-primary' : 'bg-primary-softer/70 text-ink ring-1 ring-primary/[0.08] hover:bg-primary-light/70' }}"
                >
                    <span class="w-7 h-7 rounded-xl flex items-center justify-center {{ $isActive ? 'bg-white/20 text-white' : 'bg-white text-primary ring-1 ring-primary/10' }}">
                        <i data-lucide="{{ $roleIsAdmin ? 'lock' : ($roleIsSystem ? 'shield' : 'sparkles') }}" class="w-3.5 h-3.5"></i>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-xs font-bold leading-tight">
                            {{ \App\Support\PermissionCatalog::formatRoleDisplayName($role->name) }}
                        </span>
                        <span class="block text-[10px] {{ $isActive ? 'text-white/80' : 'text-ink-soft' }}">
                            {{ $roleIsAdmin ? 'Terkunci · Semua Admin' : ($role->permissions_count . ' izin · ' . $role->users_count . ' user') }}
                        </span>
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Banner Peringatan Lock Role Admin --}}
    @if ($isLockedAdmin)
        <div class="rounded-2xl bg-gradient-to-r from-primary-softer via-secondary-light/60 to-white ring-1 ring-primary/20 p-4 flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-primary text-white flex items-center justify-center shrink-0">
                <i data-lucide="lock" class="w-4 h-4"></i>
            </div>
            <div>
                <p class="font-heading text-sm font-bold text-ink">Role Admin Sistem Terkunci Permanen</p>
                <p class="text-xs text-ink-soft mt-0.5">
                    Demi mencegah <em>self-lockout</em>, permission milik role <code class="font-mono text-primary font-semibold">admin</code> tidak dapat diubah atau dihapus melalui antarmuka.
                </p>
            </div>
        </div>
    @endif

    {{-- Toolbar Pencarian Modul & Filter Group --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="relative flex-1 max-w-md">
            <i data-lucide="search" class="w-4 h-4 text-ink-muted absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            <input
                type="search"
                wire:model.live.debounce.250ms="moduleSearch"
                placeholder="Cari modul atau fitur (misal: Warga, Surat, Wilayah)..."
                class="w-full h-10 pl-11 pr-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink placeholder-ink-muted focus:outline-none focus:ring-2 focus:ring-primary/30"
            >
        </div>

        <select wire:model.live="groupFilter" class="h-10 px-4 rounded-full bg-white/85 ring-1 ring-primary/[0.12] shadow-soft text-sm text-ink focus:outline-none focus:ring-2 focus:ring-primary/30">
            <option value="">Semua Portal / Grup</option>
            @foreach ($groups as $grp)
                <option value="{{ $grp }}">{{ $grp }}</option>
            @endforeach
        </select>
    </div>

    {{-- Interactive Group Cards Matrix (Bukan Tabel Biasa) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        @forelse ($modules as $moduleKey => $module)
            @php
                $modulePermNames = array_values(array_map(fn ($a) => $a['name'], $module['actions']));
                $checkedCount = count(array_intersect($modulePermNames, $selectedPermissions));
                $totalCount = count($modulePermNames);
                $allChecked = $checkedCount === $totalCount && $totalCount > 0;
            @endphp
            <div
                wire:key="matrix-card-{{ $moduleKey }}-{{ $selectedRole?->id }}"
                class="rounded-[22px] bg-white/85 backdrop-blur-xl ring-1 {{ $checkedCount > 0 ? 'ring-primary/25 shadow-soft' : 'ring-black/[0.05]' }} p-5 space-y-4 transition-all"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-[14px] {{ $checkedCount > 0 ? 'bg-primary text-white shadow-green' : 'bg-primary-softer text-primary' }} flex items-center justify-center shrink-0 transition-colors">
                            <i data-lucide="{{ $module['icon'] }}" class="w-4 h-4"></i>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-heading text-sm font-bold text-ink">{{ $module['label'] }}</h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $checkedCount > 0 ? 'bg-secondary-light text-primary' : 'bg-slate-100 text-ink-soft' }}">
                                    {{ $checkedCount }} / {{ $totalCount }}
                                </span>
                            </div>
                            <p class="text-[11px] text-ink-soft mt-0.5">{{ $module['description'] }}</p>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-primary/50 mt-1">{{ $module['group'] }}</p>
                        </div>
                    </div>

                    @if (! $isLockedAdmin)
                        <button
                            type="button"
                            wire:click="toggleModule('{{ $moduleKey }}')"
                            class="px-3 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer shrink-0 {{ $allChecked ? 'bg-primary text-white' : 'bg-primary-softer text-primary hover:bg-primary-light' }}"
                        >
                            {{ $allChecked ? 'Batalkan Semua' : 'Pilih Semua' }}
                        </button>
                    @endif
                </div>

                {{-- Interactive CRUD / Action Pill Checkboxes --}}
                <div class="flex flex-wrap gap-2 pt-2 border-t border-primary/[0.06]">
                    @foreach ($module['actions'] as $actKey => $act)
                        @php
                            $isChecked = in_array($act['name'], $selectedPermissions, true);
                        @endphp
                        <label
                            wire:key="perm-{{ $moduleKey }}-{{ $actKey }}-{{ $selectedRole?->id }}"
                            @class([
                                'inline-flex items-center gap-2 px-3.5 py-2 rounded-full text-xs font-semibold transition-all select-none',
                                'bg-primary-light/85 text-primary ring-1 ring-primary/30' => $isChecked,
                                'bg-primary-softer/50 text-ink-soft ring-1 ring-primary/[0.08] hover:bg-primary-softer' => ! $isChecked && ! $isLockedAdmin,
                                'opacity-65 cursor-not-allowed' => $isLockedAdmin,
                                'cursor-pointer' => ! $isLockedAdmin,
                            ])
                        >
                            <input
                                type="checkbox"
                                @checked($isChecked)
                                @disabled($isLockedAdmin)
                                wire:click="togglePermission('{{ $act['name'] }}')"
                                class="rounded border-primary/30 text-primary focus:ring-primary/30"
                            >
                            <span>{{ $act['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="md:col-span-2">
                <x-card>
                    <x-empty-state icon="shield-alert" title="Modul tidak ditemukan" description="Coba ubah kata kunci pencarian atau filter grup portal." />
                </x-card>
            </div>
        @endforelse
    </div>

    {{-- Sticky Bottom Save Bar (Muncul otomatis bila ada perubahan belum disimpan) --}}
    @if ($hasUnsavedChanges)
        <div class="fixed bottom-4 left-4 right-4 lg:left-[296px] lg:right-8 z-40">
            <div class="max-w-5xl mx-auto rounded-2xl bg-ink/95 backdrop-blur-xl text-white shadow-glass ring-1 ring-white/15 px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 text-xs">
                    <span class="w-2.5 h-2.5 rounded-full bg-secondary animate-pulse"></span>
                    <div>
                        <span class="font-semibold">Perubahan belum disimpan</span> untuk role
                        <span class="font-mono text-secondary-light">{{ $selectedRole?->name }}</span>
                        <span class="ml-2 text-white/75">(+{{ $addedCount }} ditambah · -{{ $removedCount }} dicabut)</span>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <x-button type="button" wire:click="resetUnsavedChanges" variant="ghost" size="sm" class="text-white/80 hover:text-white hover:bg-white/10">
                        Reset
                    </x-button>
                    <x-button type="button" wire:click="savePermissions" variant="primary" size="md" icon="save">
                        Simpan Matrix Permission
                    </x-button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal Buat Role Kustom --}}
    <x-modal :show="$showCreateRoleModal" title="Buat Role Kustom Baru" subtitle="Role baru dapat diberikan izin akses modul apa pun secara granular" maxWidth="md">
        <form wire:submit="createCustomRole" class="space-y-4">
            <div>
                <label class="block text-xs font-semibold text-ink mb-1.5">Nama Role (slug huruf kecil/underscore) <span class="text-danger">*</span></label>
                <input type="text" wire:model="newRoleName" placeholder="contoh: operator_kependudukan" class="w-full h-10 px-4 rounded-full bg-white ring-1 ring-primary/[0.12] font-mono text-sm focus:outline-none focus:ring-2 focus:ring-primary/30">
                @error('newRoleName') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end gap-3 pt-4 border-t border-primary/[0.06]">
                <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
                <x-button type="submit" variant="primary" size="md" icon="plus">Buat Role</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Modal Hapus Role Kustom --}}
    <x-modal :show="$showDeleteRoleModal" title="Hapus Role Kustom?" maxWidth="md">
        <p class="text-sm text-ink-soft">
            Apakah Anda yakin ingin menghapus role <strong class="font-mono text-ink">{{ $selectedRole?->name }}</strong>? Role sistem bawaan tetap terlindungi dan tidak dapat dihapus.
        </p>
        <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-primary/[0.06]">
            <x-button type="button" wire:click="closeModals" variant="outline" size="md">Batal</x-button>
            <x-button type="button" wire:click="deleteCustomRole" variant="danger" size="md">Ya, Hapus Role</x-button>
        </div>
    </x-modal>
</div>
