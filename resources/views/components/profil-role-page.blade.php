@props([
    'user',
    'roleLabel',
    'wilayahLabel',
    'dashboardRoute',
    'updateRoute',
    'avatarRoute',
    'passwordRoute',
    'destroySessionRoute',
    'sessions',
    'activities',
    'showTtd' => false,
    'ttdDescription' => '',
    'ttdSubtitle' => '',
    'requireCurrentPassword' => false,
    'idPrefix' => 'profil',
])

@php
    $initialTab = match (true) {
        $errors->hasAny(['password', 'current_password']) => 'keamanan',
        $showTtd && $errors->hasAny(['ttd_data', 'ttd']) => 'ttd',
        in_array(request('tab'), array_filter(['akun', 'keamanan', $showTtd ? 'ttd' : null, 'aktivitas']), true) => (string) request('tab'),
        default => 'akun',
    };

    $tabs = [
        ['key' => 'akun', 'label' => 'Data Pribadi', 'icon' => 'user-round'],
        ['key' => 'keamanan', 'label' => 'Keamanan', 'icon' => 'lock'],
    ];
    if ($showTtd) {
        $tabs[] = ['key' => 'ttd', 'label' => 'Tanda Tangan', 'icon' => 'pen-tool'];
    }
    $tabs[] = ['key' => 'aktivitas', 'label' => 'Aktivitas', 'icon' => 'history'];
@endphp

<div
    x-data="{
        tab: '{{ $initialTab }}',
        openEdit() {
            this.tab = 'akun';
            this.$nextTick(() => document.getElementById('form-data-pribadi')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        }
    }"
    class="space-y-5"
    data-gsap="fade-up"
>
    {{-- Hero Profile Card (Seragam dengan Profil Masyarakat) --}}
    <x-profil-hero
        :user="$user"
        :role-label="$roleLabel"
        :wilayah-label="$wilayahLabel"
        :avatar-route="route($avatarRoute)"
        edit-click="window.dispatchEvent(new CustomEvent('sigap-profil-open-edit'))"
    />

    <div x-on:sigap-profil-open-edit.window="openEdit()"></div>

    {{-- Pill Subnav Tabs --}}
    <div class="overflow-x-auto">
        <div class="inline-flex min-w-full sm:min-w-0 items-center gap-1 rounded-full bg-white/70 p-1 ring-1 ring-primary/[0.06] backdrop-blur">
            @foreach ($tabs as $t)
                <button
                    type="button"
                    @click="tab = '{{ $t['key'] }}'"
                    :class="tab === '{{ $t['key'] }}'
                        ? 'bg-gradient-to-b from-primary-mid to-primary text-white shadow-button'
                        : 'text-ink-soft hover:bg-primary-light/60 hover:text-primary'"
                    class="flex items-center gap-2 whitespace-nowrap rounded-full px-3 py-2 text-[12px] font-semibold transition sm:px-4 sm:text-[13px] cursor-pointer focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary"
                >
                    <i data-lucide="{{ $t['icon'] }}" class="h-3.5 w-3.5 shrink-0"></i>
                    <span>{{ $t['label'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- Tab 1: Data Pribadi --}}
    <form
        id="form-data-pribadi"
        x-show="tab === 'akun'"
        method="POST"
        action="{{ route($updateRoute) }}"
        class="fade-in space-y-4"
    >
        @csrf
        @method('PUT')

        <div class="overflow-hidden rounded-2xl bg-white shadow-soft ring-1 ring-primary/[0.06]">
            <div class="flex items-center gap-3 border-b border-primary/[0.06] bg-gradient-to-b from-primary-light/40 to-white px-5 py-4">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-primary text-white shadow-[0_4px_12px_-2px_rgba(27,94,59,0.5)]">
                    <i data-lucide="user-round" class="h-4 w-4"></i>
                </div>
                <div>
                    <h3 class="font-heading text-[15px] font-bold text-ink">Data Pribadi</h3>
                    <p class="text-[11px] text-ink-soft">Informasi dasar akun {{ $roleLabel }}</p>
                </div>
            </div>

            <div class="p-5">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="{{ $idPrefix }}-name" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input
                            id="{{ $idPrefix }}-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $user->name) }}"
                            required
                            class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white px-3.5 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                        />
                        @error('name') <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="{{ $idPrefix }}-email" class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">
                            Email <span class="text-danger">*</span>
                        </label>
                        <input
                            id="{{ $idPrefix }}-email"
                            type="email"
                            name="email"
                            value="{{ old('email', $user->email) }}"
                            required
                            class="h-11 w-full rounded-xl border-2 border-primary/15 bg-white px-3.5 text-[14px] text-ink focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/15"
                        />
                        @error('email') <p class="mt-1 text-xs text-danger font-medium">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <x-phone-input label="Nomor HP / WhatsApp" name="no_hp" :value="$user->no_hp" helper="Dipakai untuk koordinasi wilayah dan notifikasi." />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-ink-soft">Wilayah / Peran</label>
                        <input
                            type="text"
                            value="{{ $wilayahLabel }} — {{ $roleLabel }}"
                            disabled
                            class="h-11 w-full rounded-xl border-2 border-primary/[0.08] bg-canvas/60 px-3.5 text-[14px] text-ink-soft cursor-not-allowed"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-2.5 pt-1">
            <x-button :href="route($dashboardRoute)" :navigate="true" variant="outline" size="md">Batal</x-button>
            <x-button type="submit" variant="primary" size="md" icon="save">Simpan Profil</x-button>
        </div>
    </form>

    {{-- Tab 2: Keamanan & Sesi Aktif --}}
    <div x-show="tab === 'keamanan'" x-cloak>
        <x-profil-security
            :password-route="route($passwordRoute)"
            :destroy-session-route="$destroySessionRoute"
            :sessions="$sessions"
            :require-current-password="$requireCurrentPassword"
            :id-prefix="$idPrefix"
        />
    </div>

    {{-- Tab 3: Tanda Tangan (khusus RT & Kepala Desa) --}}
    @if ($showTtd)
        <div x-show="tab === 'ttd'" x-cloak>
            <x-profil-ttd
                :user="$user"
                :update-route="route($updateRoute)"
                :description="$ttdDescription"
                :subtitle="$ttdSubtitle"
            />
        </div>
    @endif

    {{-- Tab 4: Aktivitas --}}
    <div x-show="tab === 'aktivitas'" x-cloak>
        <x-profil-activities :activities="$activities" />
    </div>
</div>
