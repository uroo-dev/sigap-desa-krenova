<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class KeluargaTable extends Component
{
    use WithPagination;
    use WithSigapAlerts;

    #[Url(as: 'q_kk')]
    public string $search = '';

    #[Url(as: 'rt_kk')]
    public string $rtFilter = '';

    #[Url(as: 'status_kk')]
    public string $statusFilter = '';

    public bool $showFormModal = false;

    public bool $showDetailModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $detailId = null;

    public ?int $deleteId = null;

    public string $deleteLabel = '';

    public string $no_kk = '';

    public string $rt_id = '';

    public string $alamat = '';

    public string $kepala_warga_id = '';

    public string $tanggal_terbit_kk = '';

    public string $status_kk = 'aktif';

    public string $kode_klasifikasi = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedRtFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->resetForm();
        $this->showFormModal = true;
    }

    public function openEditModal(int $id): void
    {
        $this->resetValidation();
        $keluarga = Keluarga::with(['anggota', 'kepalaKeluarga'])->findOrFail($id);

        $this->editingId = $keluarga->id;
        $this->no_kk = (string) $keluarga->no_kk;
        $this->rt_id = $keluarga->rt_id ? (string) $keluarga->rt_id : '';
        $this->alamat = $keluarga->alamat ?? '';
        $kepala = $keluarga->resolvedKepala();
        $this->kepala_warga_id = $kepala ? (string) $kepala->id : '';
        $this->tanggal_terbit_kk = $keluarga->tanggal_terbit_kk?->format('Y-m-d') ?? '';
        $this->status_kk = $keluarga->status_kk ?? 'aktif';
        $this->kode_klasifikasi = $keluarga->kode_klasifikasi ?? '';
        $this->showFormModal = true;
    }

    public function openDetailModal(int $id): void
    {
        $this->detailId = $id;
        $this->showDetailModal = true;

        if (Auth::user()?->hasAnyRole(['admin', 'kepala_desa'])) {
            Log::info('Akses detail Kartu Keluarga lengkap', [
                'user_id' => Auth::id(),
                'keluarga_id' => $id,
            ]);

            if ($keluarga = Keluarga::find($id)) {
                activity('akses_kk')
                    ->performedOn($keluarga)
                    ->causedBy(Auth::user())
                    ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip()])
                    ->log('Melihat nomor Kartu Keluarga lengkap');
            }
        }
    }

    public function save(): void
    {
        $editingId = $this->editingId;

        $validated = $this->validate([
            'no_kk' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail) use ($editingId): void {
                    $noKk = (string) $value;
                    if ($structError = SiakStandards::validateNoKkStructure($noKk)) {
                        $fail($structError);

                        return;
                    }

                    $exists = Keluarga::query()
                        ->where('no_kk_hash', hash('sha256', $noKk))
                        ->when($editingId !== null, fn ($q) => $q->where('id', '!=', $editingId))
                        ->exists();

                    if ($exists) {
                        $fail('Nomor Kartu Keluarga sudah terdaftar.');
                    }
                },
            ],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'alamat' => ['nullable', 'string'],
            'kepala_warga_id' => ['nullable', 'exists:warga,id'],
            'tanggal_terbit_kk' => ['nullable', 'date'],
            'status_kk' => ['required', Rule::in(array_keys(SiakStandards::STATUS_KK))],
            'kode_klasifikasi' => ['nullable', 'string', 'max:40'],
        ]);

        $payload = [
            'no_kk' => $validated['no_kk'],
            'rt_id' => $validated['rt_id'] !== '' ? (int) $validated['rt_id'] : null,
            'alamat' => $validated['alamat'] !== '' ? $validated['alamat'] : null,
            'tanggal_terbit_kk' => ($validated['tanggal_terbit_kk'] ?? '') !== '' ? $validated['tanggal_terbit_kk'] : null,
            'status_kk' => $validated['status_kk'],
            'kode_klasifikasi' => ($validated['kode_klasifikasi'] ?? '') !== '' ? $validated['kode_klasifikasi'] : null,
        ];

        $msg = DB::transaction(function () use ($payload, $validated): string {
            if ($this->editingId) {
                $keluarga = Keluarga::findOrFail($this->editingId);
                $keluarga->update($payload);
                $msg = 'Data Kartu Keluarga berhasil diperbarui.';
            } else {
                $keluarga = Keluarga::create($payload);
                $msg = 'Kartu Keluarga baru berhasil ditambahkan.';
            }

            if ($validated['kepala_warga_id'] !== '') {
                $kepalaId = (int) $validated['kepala_warga_id'];
                Warga::where('keluarga_id', $keluarga->id)
                    ->where('status_keluarga', 'kepala_keluarga')
                    ->where('id', '!=', $kepalaId)
                    ->update(['status_keluarga' => 'lainnya']);

                $kepalaWarga = Warga::find($kepalaId);
                if ($kepalaWarga) {
                    $kepalaWarga->update([
                        'keluarga_id' => $keluarga->id,
                        'status_keluarga' => 'kepala_keluarga',
                        'rt_id' => $keluarga->rt_id ?? $kepalaWarga->rt_id,
                    ]);
                    $keluarga->update(['kepala_warga_id' => $kepalaWarga->id]);
                }
            }

            return $msg;
        });

        $this->closeModals();
        $this->toastSuccess($msg);
    }

    public function confirmDelete(int $id): void
    {
        $keluarga = Keluarga::findOrFail($id);
        $this->deleteId = $keluarga->id;
        $this->deleteLabel = $keluarga->masked_no_kk;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $keluarga = Keluarga::findOrFail($this->deleteId);
        if ($keluarga->anggota()->exists()) {
            $this->closeModals();
            $this->toastError('Kartu keluarga tidak dapat dihapus karena masih memiliki anggota warga.');

            return;
        }

        $keluarga->delete();
        $this->closeModals();
        $this->toastSuccess('Kartu Keluarga berhasil dihapus.');
    }

    public function closeModals(): void
    {
        $this->showFormModal = false;
        $this->showDetailModal = false;
        $this->showDeleteModal = false;
        $this->resetForm();
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingId = null;
        $this->detailId = null;
        $this->deleteId = null;
        $this->deleteLabel = '';
        $this->no_kk = '';
        $this->rt_id = '';
        $this->alamat = '';
        $this->kepala_warga_id = '';
        $this->tanggal_terbit_kk = '';
        $this->status_kk = 'aktif';
        $this->kode_klasifikasi = '';
    }

    public function render(): View
    {
        $trimmed = trim($this->search);
        $searchHash = $trimmed !== '' ? hash('sha256', $trimmed) : null;

        $keluarga = Keluarga::query()
            ->with(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota'])
            ->withCount('anggota')
            ->when($trimmed !== '', function ($query) use ($trimmed, $searchHash): void {
                $term = '%'.$trimmed.'%';
                $query->where(function ($sub) use ($term, $searchHash): void {
                    $sub->where('alamat', 'like', $term)
                        ->orWhere('kode_klasifikasi', 'like', $term)
                        ->orWhere('no_kk_hash', $searchHash)
                        ->orWhereHas('anggota', fn ($q) => $q->where('nama_lengkap', 'like', $term));
                });
            })
            ->when($this->rtFilter !== '', fn ($q) => $q->where('rt_id', (int) $this->rtFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status_kk', $this->statusFilter))
            ->latest()
            ->paginate(15);

        $detailKeluarga = $this->detailId
            ? Keluarga::with(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota'])->find($this->detailId)
            : null;

        return view('livewire.admin.keluarga-table', [
            'keluarga' => $keluarga,
            'detailKeluarga' => $detailKeluarga,
            'canViewFullKk' => Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'wargaOptions' => Warga::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
        ]);
    }
}
