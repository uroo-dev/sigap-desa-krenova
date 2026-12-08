<?php

namespace App\Services;

use App\Enums\JabatanAparatur;
use App\Models\AparaturDesa;
use App\Models\StrukturJabatan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StrukturPemerintahanService
{
    /**
     * Bangun struktur hierarki Bagan Pemerintah Desa secara dinamis dari tabel
     * `struktur_jabatan` dan `aparatur_desa`, aman terhadap skenario test yang
     * belum menjalankan seeder master jabatan.
     *
     * @return array<string, mixed>
     */
    public function buildBagan(bool $forPublic = true): array
    {
        $slots = $this->resolveSlots();
        $aparaturQuery = AparaturDesa::query()
            ->with(['wilayah:id,nama,tipe,parent_id,dusun_id', 'parent:id,nama_lengkap,jabatan', 'strukturJabatan:id,kode,nama,bagian,parent_id,urutan'])
            ->orderBy('urutan')
            ->orderBy('nama_lengkap');

        if ($forPublic) {
            $aparaturQuery->aktif();
        } else {
            $aparaturQuery->aktif();
        }

        $allOfficials = $aparaturQuery->get()
            ->sortBy(static function (AparaturDesa $a): array {
                $slotOrder = $a->strukturJabatan?->urutan
                    ?? ($a->jabatan instanceof JabatanAparatur ? $a->jabatan->urutan() : 99);

                return [$slotOrder, $a->urutan ?? 10, $a->nama_lengkap];
            })
            ->values();

        // Petakan setiap pejabat ke slot StrukturJabatan yang sesuai
        $slotById = $slots->keyBy('id');
        $slotByKode = $slots->keyBy('kode');

        /** @var array<int|string, Collection<int, array<string, mixed>>> $membersBySlot */
        $membersBySlot = [];
        foreach ($slots as $slot) {
            $membersBySlot[$slot['key']] = collect();
        }

        $allMapped = collect();

        foreach ($allOfficials as $person) {
            $kode = $person->jabatan instanceof JabatanAparatur
                ? $person->jabatan->value
                : (string) $person->jabatan;

            $matchedSlot = null;
            if ($person->struktur_jabatan_id && $slotById->has($person->struktur_jabatan_id)) {
                $matchedSlot = $slotById->get($person->struktur_jabatan_id);
            } elseif ($slotByKode->has($kode)) {
                $matchedSlot = $slotByKode->get($kode);
            } elseif ($kode === JabatanAparatur::KAUR_UMUM_PERENCANAAN->value && $slotByKode->has(JabatanAparatur::KAUR_TU_UMUM->value)) {
                $matchedSlot = $slotByKode->get(JabatanAparatur::KAUR_TU_UMUM->value);
            }

            $formatted = $this->formatOfficial($person, $matchedSlot, $forPublic);
            $allMapped->push($formatted);

            if ($matchedSlot) {
                $membersBySlot[$matchedSlot['key']]->push($formatted);
            }
        }

        $visibleSlots = $slots->filter(function (array $slot) use ($membersBySlot, $forPublic): bool {
            if ($forPublic && ! $slot['tampil_di_bagan']) {
                return $membersBySlot[$slot['key']]->isNotEmpty();
            }

            return true;
        })->values();

        $hydrateSlot = static function (array $slot) use ($membersBySlot): array {
            $slot['members'] = $membersBySlot[$slot['key']] ?? collect();

            return $slot;
        };

        // 1. Pimpinan puncak (Kepala Desa)
        $pimpinanSlots = $visibleSlots->where('bagian', 'pimpinan')->values()->map($hydrateSlot);

        // 2. Cabang Kanan: Sekretariat Desa (Sekdes sebagai koordinator, Kaur/Staf di bawahnya)
        $sekretariatAll = $visibleSlots->where('bagian', 'sekretariat')->values();
        $sekdesSlotRaw = $sekretariatAll->first(fn (array $s): bool => $s['kode'] === JabatanAparatur::SEKRETARIS_DESA->value)
            ?? $sekretariatAll->first();

        $sekdesSlot = $sekdesSlotRaw ? $hydrateSlot($sekdesSlotRaw) : null;
        $sekretariatChildren = $sekretariatAll
            ->reject(fn (array $s): bool => $sekdesSlotRaw && $s['key'] === $sekdesSlotRaw['key'])
            ->values()
            ->map($hydrateSlot);

        // 3. Cabang Kiri: Pelaksana Teknis (Kasi Pemerintahan, Kasi Kesra, Kasi Pelayanan, dll.)
        $teknisSlots = $visibleSlots->where('bagian', 'teknis')->values()->map($hydrateSlot);

        // 4. Cabang Bawah: Pelaksana Kewilayahan (Kepala Dusun sebagai simpul utama bagan, Ketua RW/RT sebagai jajaran wilayah)
        $kewilayahanAll = $visibleSlots->where('bagian', 'kewilayahan')->values();
        $kadusSlots = $kewilayahanAll
            ->reject(fn (array $s): bool => in_array($s['kode'], [JabatanAparatur::KETUA_RW->value, JabatanAparatur::KETUA_RT->value], true))
            ->values()
            ->map($hydrateSlot);

        $rwRtSlots = $kewilayahanAll
            ->filter(fn (array $s): bool => in_array($s['kode'], [JabatanAparatur::KETUA_RW->value, JabatanAparatur::KETUA_RT->value], true))
            ->values()
            ->map($hydrateSlot);

        $rwRtMembers = $rwRtSlots->flatMap(fn (array $s) => $s['members'])->values();

        // 5. Pengurus Tambahan / Lembaga Lain (hanya tampil jika slot aktif dengan tampil_di_bagan atau sudah berisi pejabat)
        $tambahanSlots = $slots
            ->where('bagian', 'tambahan')
            ->filter(fn (array $s): bool => $s['tampil_di_bagan'] || ($membersBySlot[$s['key']] ?? collect())->isNotEmpty())
            ->values()
            ->map($hydrateSlot);

        return [
            'pimpinan' => $pimpinanSlots,
            'sekdes' => $sekdesSlot,
            'sekretariat_children' => $sekretariatChildren,
            'teknis' => $teknisSlots,
            'kadus' => $kadusSlots,
            'rw_rt_slots' => $rwRtSlots,
            'rw_rt_members' => $rwRtMembers,
            'tambahan' => $tambahanSlots,
            'semua' => $allMapped,
            'total_aktif' => $allMapped->count(),
            'has_slots' => $slots->isNotEmpty(),
        ];
    }

    /**
     * Ambil daftar slot StrukturJabatan dari DB atau fallback default jika tabel belum terisi.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function resolveSlots(): Collection
    {
        if (Schema::hasTable('struktur_jabatan')) {
            $dbSlots = StrukturJabatan::query()
                ->aktif()
                ->orderBy('urutan')
                ->orderBy('id')
                ->get();

            if ($dbSlots->isNotEmpty()) {
                return $dbSlots->map(static fn (StrukturJabatan $slot): array => [
                    'id' => $slot->id,
                    'key' => 'db_'.$slot->id,
                    'kode' => $slot->kode,
                    'nama' => $slot->nama,
                    'bagian' => $slot->bagian,
                    'parent_id' => $slot->parent_id,
                    'urutan' => $slot->urutan,
                    'wajib_wilayah' => $slot->wajib_wilayah,
                    'tampil_di_bagan' => $slot->tampil_di_bagan,
                    'keterangan' => $slot->keterangan,
                ])->values();
            }
        }

        $defaults = [
            ['kode' => JabatanAparatur::KEPALA_DESA->value, 'nama' => 'Kepala Desa', 'bagian' => 'pimpinan', 'urutan' => 1, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::SEKRETARIS_DESA->value, 'nama' => 'Sekretaris Desa', 'bagian' => 'sekretariat', 'urutan' => 2, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KAUR_TU_UMUM->value, 'nama' => 'Kaur TU & Umum', 'bagian' => 'sekretariat', 'urutan' => 3, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KAUR_KEUANGAN->value, 'nama' => 'Kaur Keuangan', 'bagian' => 'sekretariat', 'urutan' => 4, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KAUR_PERENCANAAN->value, 'nama' => 'Kaur Perencanaan', 'bagian' => 'sekretariat', 'urutan' => 5, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KASI_PEMERINTAHAN->value, 'nama' => 'Kasi Pemerintahan', 'bagian' => 'teknis', 'urutan' => 6, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KASI_KESEJAHTERAAN->value, 'nama' => 'Kasi Kesra', 'bagian' => 'teknis', 'urutan' => 7, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KASI_PELAYANAN->value, 'nama' => 'Kasi Pelayanan', 'bagian' => 'teknis', 'urutan' => 8, 'wajib_wilayah' => false, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KEPALA_DUSUN->value, 'nama' => 'Kepala Dusun', 'bagian' => 'kewilayahan', 'urutan' => 9, 'wajib_wilayah' => true, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KETUA_RW->value, 'nama' => 'Ketua RW', 'bagian' => 'kewilayahan', 'urutan' => 10, 'wajib_wilayah' => true, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::KETUA_RT->value, 'nama' => 'Ketua RT', 'bagian' => 'kewilayahan', 'urutan' => 11, 'wajib_wilayah' => true, 'tampil_di_bagan' => true],
            ['kode' => JabatanAparatur::STAF->value, 'nama' => 'Staf Administrasi', 'bagian' => 'tambahan', 'urutan' => 12, 'wajib_wilayah' => false, 'tampil_di_bagan' => false],
        ];

        return collect($defaults)->map(static fn (array $d): array => [
            'id' => null,
            'key' => 'virt_'.$d['kode'],
            'kode' => $d['kode'],
            'nama' => $d['nama'],
            'bagian' => $d['bagian'],
            'parent_id' => null,
            'urutan' => $d['urutan'],
            'wajib_wilayah' => $d['wajib_wilayah'],
            'tampil_di_bagan' => $d['tampil_di_bagan'],
            'keterangan' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $slot
     * @return array<string, mixed>
     */
    private function formatOfficial(AparaturDesa $item, ?array $slot, bool $forPublic): array
    {
        $jabatanEnum = $item->jabatan instanceof JabatanAparatur
            ? $item->jabatan
            : JabatanAparatur::tryFrom((string) $item->jabatan);

        $fotoUrl = (filled($item->foto) && Storage::disk('public')->exists($item->foto))
            ? Storage::disk('public')->url($item->foto)
            : null;

        $mulai = $item->masa_jabatan_mulai?->format('Y');
        $selesai = $item->masa_jabatan_selesai?->format('Y');
        $periode = match (true) {
            $mulai && $selesai => $mulai.' – '.$selesai,
            (bool) $mulai => 'Sejak '.$mulai,
            default => null,
        };

        $initials = collect(preg_split('/\s+/', trim((string) $item->nama_lengkap)))
            ->filter()
            ->take(2)
            ->map(static fn (string $w): string => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');

        $bagian = $slot['bagian'] ?? match (true) {
            $jabatanEnum === JabatanAparatur::KEPALA_DESA => 'pimpinan',
            in_array($jabatanEnum, [JabatanAparatur::SEKRETARIS_DESA, JabatanAparatur::KAUR_TU_UMUM, JabatanAparatur::KAUR_KEUANGAN, JabatanAparatur::KAUR_PERENCANAAN, JabatanAparatur::KAUR_UMUM_PERENCANAAN], true) => 'sekretariat',
            in_array($jabatanEnum, [JabatanAparatur::KASI_PEMERINTAHAN, JabatanAparatur::KASI_KESEJAHTERAAN, JabatanAparatur::KASI_PELAYANAN], true) => 'teknis',
            in_array($jabatanEnum, [JabatanAparatur::KEPALA_DUSUN, JabatanAparatur::KETUA_RW, JabatanAparatur::KETUA_RT], true) => 'kewilayahan',
            default => 'tambahan',
        };

        $data = [
            'id' => $item->id,
            'nama' => $item->nama_lengkap,
            'initials' => $initials ?: 'PD',
            'jabatan' => $slot['nama'] ?? $item->jabatan_label,
            'jabatan_kode' => $slot['kode'] ?? ($jabatanEnum?->value ?? (string) $item->jabatan),
            'bagian' => $bagian,
            'kelompok' => $bagian === 'kewilayahan' ? 'wilayah' : 'perangkat',
            'wilayah' => $item->wilayah?->nama,
            'wilayah_tipe' => $item->wilayah?->tipe,
            'parent_id' => $item->parent_id,
            'parent_nama' => $item->parent?->nama_lengkap,
            'foto_url' => $fotoUrl,
            'periode' => $periode,
            'keterangan' => $item->keterangan,
        ];

        if (! $forPublic) {
            $data['nip'] = $item->nip;
            $data['no_hp'] = $item->no_hp;
            $data['email'] = $item->email;
            $data['has_sk'] = filled($item->sk_pengangkatan);
            $data['model'] = $item;
        }

        return $data;
    }
}
