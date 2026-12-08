<?php

namespace App\Livewire\Admin;

use App\Enums\RoleName;
use App\Http\Requests\Admin\WilayahRequest;
use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\Keluarga;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class WilayahTable extends Component
{
    use WithSigapAlerts;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'tipe')]
    public string $tipeFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deleteName = '';

    public string $tipe = 'rt';

    public string $nama = '';

    public string $parent_id = '';

    public string $kode = '';

    public string $kepala_user_id = '';

    public string $nama_ketua = '';

    public string $luas_ha = '';

    public string $keterangan = '';

    public string $geojson = '';

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
        $this->dispatch('sigap-wilayah-modal-opened');
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $item = Wilayah::findOrFail($id);

        $this->editingId = $item->id;
        $this->tipe = $item->tipe;
        $this->nama = $item->nama;
        $this->parent_id = $item->parent_id ? (string) $item->parent_id : '';
        $this->kode = $item->kode ?? '';
        $this->kepala_user_id = $item->kepala_user_id ? (string) $item->kepala_user_id : '';
        $this->nama_ketua = $item->nama_ketua ?? '';
        $this->luas_ha = $item->luas_ha !== null ? (string) $item->luas_ha : '';
        $this->keterangan = $item->keterangan ?? '';
        $this->geojson = $item->geojson
            ? (string) json_encode($item->geojson, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            : '';
        $this->showFormModal = true;
        $this->dispatch('sigap-wilayah-modal-opened');
    }

    public function save(): void
    {
        $validated = $this->validate(WilayahRequest::baseRules($this->editingId, $this->tipe));
        $parentId = $validated['parent_id'] !== '' ? (int) $validated['parent_id'] : null;

        $payload = [
            'tipe' => $validated['tipe'],
            'nama' => $validated['nama'],
            'parent_id' => $parentId,
            'dusun_id' => Wilayah::resolveDusunId($parentId, (string) $validated['tipe']),
            'kode' => $validated['kode'] !== '' ? $validated['kode'] : null,
            'kepala_user_id' => ($validated['kepala_user_id'] ?? '') !== '' ? (int) $validated['kepala_user_id'] : null,
            'nama_ketua' => ($validated['nama_ketua'] ?? '') !== '' ? $validated['nama_ketua'] : null,
            'luas_ha' => ($validated['luas_ha'] ?? '') !== '' ? (float) $validated['luas_ha'] : null,
            'keterangan' => ($validated['keterangan'] ?? '') !== '' ? $validated['keterangan'] : null,
            'geojson' => Wilayah::extractValidPolygonGeometry($validated['geojson'] ?? null),
        ];

        if ($this->editingId) {
            $wilayah = Wilayah::findOrFail($this->editingId);
            $wilayah->update($payload);
            $this->closeModals();
            $this->toastSuccess("Wilayah {$wilayah->nama} berhasil diperbarui.");

            return;
        }

        $wilayah = Wilayah::create($payload);
        $this->closeModals();
        $this->toastSuccess("Wilayah {$wilayah->nama} berhasil ditambahkan.");
    }

    public function confirmDelete(int $id): void
    {
        $item = Wilayah::findOrFail($id);
        $this->deleteId = $item->id;
        $this->deleteName = $item->nama;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if ($this->deleteId === null) {
            return;
        }

        try {
            $item = Wilayah::findOrFail($this->deleteId);

            if ($item->hasBlockingRelations()) {
                $this->closeModals();
                $this->toastError('Wilayah tidak dapat dihapus karena masih memiliki sub-wilayah atau data warga/laporan/surat terkait.');

                return;
            }

            $nama = $item->nama;
            $item->delete();
            $this->closeModals();
            $this->toastSuccess("Wilayah {$nama} berhasil dihapus.");
        } catch (\Throwable $e) {
            $this->closeModals();
            $this->toastError('Wilayah tidak dapat dihapus karena masih digunakan oleh data warga, laporan, atau surat.');
        }
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDeleteModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->deleteId = null;
        $this->deleteName = '';
        $this->tipe = 'rt';
        $this->nama = '';
        $this->parent_id = '';
        $this->kode = '';
        $this->kepala_user_id = '';
        $this->nama_ketua = '';
        $this->luas_ha = '';
        $this->keterangan = '';
        $this->geojson = '';
    }

    public function render(): View
    {
        $allWilayah = Wilayah::query()
            ->with(['parent', 'dusun', 'kepalaUser'])
            ->orderBy('tipe')
            ->orderBy('nama')
            ->get();

        $wargaCounts = Warga::query()
            ->whereNotNull('rt_id')
            ->selectRaw('rt_id, count(*) as total')
            ->groupBy('rt_id')
            ->pluck('total', 'rt_id');

        $kkCounts = Keluarga::query()
            ->whereNotNull('rt_id')
            ->selectRaw('rt_id, count(*) as total')
            ->groupBy('rt_id')
            ->pluck('total', 'rt_id');

        // Hitung agregat penduduk dan KK dari RT turunan (tanpa query N+1)
        $rtByRw = [];
        $rtByDusun = [];
        $allRtIds = [];
        foreach ($allWilayah as $w) {
            if ($w->tipe === 'rt') {
                $allRtIds[] = $w->id;
                if ($w->parent_id) {
                    $rtByRw[$w->parent_id][] = $w->id;
                }
                if ($w->dusun_id) {
                    $rtByDusun[$w->dusun_id][] = $w->id;
                }
            }
        }
        foreach ($allWilayah as $rw) {
            if ($rw->tipe === 'rw' && $rw->parent_id) {
                $rtByDusun[$rw->parent_id] = array_values(array_unique(array_merge(
                    $rtByDusun[$rw->parent_id] ?? [],
                    $rtByRw[$rw->id] ?? []
                )));
            }
        }

        $statsByWilayah = [];
        $countByTipe = ['desa' => 0, 'dusun' => 0, 'rw' => 0, 'rt' => 0];
        foreach ($allWilayah as $w) {
            if (isset($countByTipe[$w->tipe])) {
                $countByTipe[$w->tipe]++;
            }
            $rtIds = match ($w->tipe) {
                'rt' => [$w->id],
                'rw' => $rtByRw[$w->id] ?? [],
                'dusun' => $rtByDusun[$w->id] ?? [],
                default => $allRtIds,
            };

            $penduduk = 0;
            $kk = 0;
            foreach ($rtIds as $rtId) {
                $penduduk += (int) ($wargaCounts[$rtId] ?? 0);
                $kk += (int) ($kkCounts[$rtId] ?? 0);
            }
            $statsByWilayah[$w->id] = ['penduduk' => $penduduk, 'kk' => $kk];
        }

        $trimmed = strtolower(trim($this->search));
        $wilayah = $allWilayah->filter(function (Wilayah $item) use ($trimmed): bool {
            if ($this->tipeFilter !== '' && $item->tipe !== $this->tipeFilter) {
                return false;
            }
            if ($trimmed !== '') {
                return str_contains(strtolower($item->nama), $trimmed)
                    || str_contains(strtolower((string) $item->kode), $trimmed)
                    || str_contains(strtolower((string) $item->nama_ketua), $trimmed);
            }

            return true;
        })->values();

        $parents = $allWilayah->filter(fn (Wilayah $w) => in_array($w->tipe, ['desa', 'dusun', 'rw'], true) && $w->id !== $this->editingId)->values();

        return view('livewire.admin.wilayah-table', [
            'wilayah' => $wilayah,
            'parents' => $parents,
            'statsByWilayah' => $statsByWilayah,
            'countByTipe' => $countByTipe,
            'leaderUsers' => User::whereHas('roles', static function ($query): void {
                $query->whereIn('name', [
                    RoleName::KEPALA_DESA->value,
                    RoleName::KEPALA_DUSUN->value,
                    RoleName::KETUA_RW->value,
                    RoleName::KETUA_RT->value,
                ]);
            })->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
