@php
    $isEdit = isset($user);
    $currentRole = old('role', $isEdit ? $user->roles->first()?->name : '');
    $currentRt = old('rt_id', $isEdit ? $user->rt_id : '');
@endphp

<div
    x-data="{
        nik: '{{ old('nik_lookup', '') }}',
        nikStatus: '',
        async lookupNik() {
            const v = (this.nik || '').replace(/\D/g, '');
            if (v.length !== 16) { this.nikStatus = ''; return; }
            try {
                const res = await fetch('{{ route('admin.masyarakat.warga.lookup-nik') }}?nik=' + encodeURIComponent(v), {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) return;
                const d = await res.json();
                const setVal = (name, val) => {
                    if (val === null || val === undefined || val === '') return;
                    const el = document.querySelector(`[name='${name}']`);
                    if (!el) return;
                    el.value = String(val);
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                };
                if (d.found) {
                    setVal('name', d.nama_lengkap);
                    setVal('no_hp', d.no_hp);
                    setVal('rt_id', d.rt_id);
                    if (d.email) setVal('email', d.email);
                    this.nikStatus = 'Data warga ditemukan & diisikan otomatis (tetap dapat diedit).';
                } else {
                    this.nikStatus = 'NIK belum ditemukan di Data Warga.';
                }
            } catch (e) {}
        }
    }"
    class="grid grid-cols-1 md:grid-cols-2 gap-5"
>
    @if (! $isEdit)
        <div class="md:col-span-2">
            <x-input label="NIK 16 Digit (Isi Pertama untuk Auto-Lengkapi dari Data Warga)" name="nik_lookup" x-model="nik" @input.debounce.350ms="lookupNik()" maxlength="16" placeholder="Ketik 16 digit NIK warga (opsional)..." />
            <p x-show="nikStatus" x-text="nikStatus" class="mt-1 text-[11px] font-medium text-primary"></p>
        </div>
    @endif
    <x-input label="Nama Lengkap" name="name" :value="$user->name ?? null" placeholder="Nama lengkap pengguna" required />
    <x-input label="Alamat Email" name="email" type="email" :value="$user->email ?? null" placeholder="email@desa.id" required />
    <x-input label="Nomor HP / WhatsApp" name="no_hp" :value="$user->no_hp ?? null" placeholder="08xxxxxxxxxx" />

    <x-select label="Role Pengguna" name="role" required>
        <option value="">Pilih Role...</option>
        @foreach ($roles as $role)
            <option value="{{ $role->name }}" @selected($currentRole === $role->name)>
                {{ ucwords(str_replace('_', ' ', $role->name)) }}
            </option>
        @endforeach
    </x-select>

    <x-select label="Wilayah RT (Opsional)" name="rt_id" helper="Wajib diisi jika role adalah Ketua RT.">
        <option value="">Tidak Terikat RT</option>
        @foreach ($wilayahRt ?? [] as $rt)
            <option value="{{ $rt->id }}" @selected((string) $currentRt === (string) $rt->id)>
                {{ $rt->nama }}
            </option>
        @endforeach
    </x-select>

    <x-input
        label="{{ $isEdit ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi' }}"
        name="password"
        type="password"
        :required="! $isEdit"
        placeholder="{{ $isEdit ? 'Kosongkan jika tidak ingin mengubah' : 'Minimal 8 karakter' }}"
    />
</div>

@if ($isEdit)
    <div class="mt-5 pt-4 border-t border-primary/[0.06] space-y-4">
        <input type="hidden" name="is_active" value="0">
        <label class="inline-flex items-center gap-2.5 text-sm text-ink cursor-pointer">
            <input
                type="checkbox"
                name="is_active"
                value="1"
                @checked(old('is_active', $user->is_active))
                class="rounded border-primary/30 text-primary focus:ring-primary/30"
            >
            <span>Akun aktif (dapat masuk ke sistem)</span>
        </label>

        @if (in_array($currentRole, ['kepala_desa', 'ketua_rt', 'admin', 'masyarakat'], true))
            @php
                $hasAdminUserTtd = filled($user->ttd_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($user->ttd_path);
            @endphp
            <div class="pt-1">
                <x-signature-pad
                    name="ttd_data"
                    label="Kanvas Tanda Tangan Digital"
                    hint="Buat tanda tangan Kades, Ketua RT, atau pengguna langsung di layar."
                    :existingUrl="$hasAdminUserTtd ? \Illuminate\Support\Facades\Storage::disk('public')->url($user->ttd_path) : null"
                    hapusName="hapus_ttd"
                />
                @error('ttd_data') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
                @error('ttd') <p class="mt-1 text-xs text-danger">{{ $message }}</p> @enderror
            </div>
        @endif
    </div>
@endif
