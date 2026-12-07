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

    // Pencarian KK cepat -> tampil tabel KK -> langsung tambah anggota di bawahnya
    public string $quickKkSearch = '';

    public ?int $selectedQuickKkId = null;

    public bool $revealQuickKkNumber = false;

    /** @var array<int, int> */
    public array $revealedMemberNikIds = [];

    public string $memberMode = 'baru';

    public string $existingWargaId = '';

    public string $memberNik = '';

    public string $memberNama = '';

    public string $memberJk = 'L';

    public string $memberTempatLahir = '';

    public string $memberTglLahir = '';

    public string $memberStatusKeluarga = 'anak';

    public string $memberAgama = 'Islam';

    public string $memberPekerjaan = '';

    public string $memberStatusPerkawinan = 'Belum Kawin';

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

    public function searchQuickKk(): void
    {
        $term = trim($this->quickKkSearch);
        if ($term === '') {
            $this->selectedQuickKkId = null;

            return;
        }

        $digits = preg_replace('/\D/', '', $term);
        if (strlen($digits) === 16) {
            $exact = Keluarga::where('no_kk_hash', hash('sha256', $digits))->first();
            if ($exact) {
                $this->selectedQuickKkId = $exact->id;
                $this->revealQuickKkNumber = false;

                return;
            }
        }

        $like = '%'.$term.'%';
        $found = Keluarga::query()
            ->where('alamat', 'like', $like)
            ->orWhereHas('anggota', fn ($q) => $q->where('nama_lengkap', 'like', $like))
            ->first();

        if (! $found && strlen($digits) >= 4) {
            $found = Keluarga::query()
                ->orderByDesc('id')
                ->limit(150)
                ->get()
                ->first(fn (Keluarga $k) => str_contains((string) $k->no_kk, $digits));
        }

        if ($found) {
            $this->selectedQuickKkId = $found->id;
            $this->revealQuickKkNumber = false;
        } else {
            $this->selectedQuickKkId = null;
            $this->toastError('Kartu Keluarga dengan kata kunci tersebut tidak ditemukan.');
        }
    }

    public function selectQuickKk(int $id): void
    {
        $this->resetValidation();
        $this->selectedQuickKkId = $id;
        $this->revealQuickKkNumber = false;
        $this->revealedMemberNikIds = [];
    }

    public function clearQuickKk(): void
    {
        $this->selectedQuickKkId = null;
        $this->quickKkSearch = '';
        $this->revealQuickKkNumber = false;
        $this->revealedMemberNikIds = [];
        $this->resetQuickMemberForm();
    }

    public function toggleQuickKkVisibility(): void
    {
        $canView = Auth::user()?->hasRole('admin') ?? false;
        if (! $canView || ! $this->selectedQuickKkId) {
            return;
        }

        $this->revealQuickKkNumber = ! $this->revealQuickKkNumber;
        if ($this->revealQuickKkNumber && ($kk = Keluarga::find($this->selectedQuickKkId))) {
            activity('akses_kk')
                ->performedOn($kk)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'source' => 'tombol_mata_panel_kk'])
                ->log('Membuka sensor No. KK pada panel cepat');
        }
    }

    public function toggleMemberNik(int $wargaId): void
    {
        $canView = Auth::user()?->hasRole('admin') ?? false;
        if (! $canView) {
            return;
        }

        if (in_array($wargaId, $this->revealedMemberNikIds, true)) {
            $this->revealedMemberNikIds = array_values(array_diff($this->revealedMemberNikIds, [$wargaId]));

            return;
        }

        $warga = Warga::find($wargaId);
        if (! $warga) {
            return;
        }

        $this->revealedMemberNikIds[] = $wargaId;

        activity('akses_nik')
            ->performedOn($warga)
            ->causedBy(Auth::user())
            ->withProperties(['user_id' => Auth::id(), 'source' => 'tombol_mata_anggota_kk'])
            ->log('Membuka sensor NIK anggota KK via tombol mata');
    }

    public function saveQuickMember(): void
    {
        if (! $this->selectedQuickKkId) {
            return;
        }

        $keluarga = Keluarga::findOrFail($this->selectedQuickKkId);

        if ($this->memberMode === 'existing') {
            $validated = $this->validate([
                'existingWargaId' => ['required', 'exists:warga,id'],
                'memberStatusKeluarga' => ['required', Rule::in(array_keys(SiakStandards::STATUS_KELUARGA))],
            ]);

            DB::transaction(function () use ($keluarga, $validated): void {
                $warga = Warga::findOrFail((int) $validated['existingWargaId']);

                if ($validated['memberStatusKeluarga'] === 'kepala_keluarga') {
                    Warga::where('keluarga_id', $keluarga->id)
                        ->where('status_keluarga', 'kepala_keluarga')
                        ->where('id', '!=', $warga->id)
                        ->update(['status_keluarga' => 'lainnya']);
                    $keluarga->update(['kepala_warga_id' => $warga->id]);
                }

                $warga->update([
                    'keluarga_id' => $keluarga->id,
                    'status_keluarga' => $validated['memberStatusKeluarga'],
                    'rt_id' => $keluarga->rt_id ?? $warga->rt_id,
                    'alamat' => $warga->alamat ?: $keluarga->alamat,
                ]);
            });

            $this->resetQuickMemberForm();
            $this->toastSuccess('Penduduk berhasil ditautkan ke Kartu Keluarga.');

            return;
        }

        $validated = $this->validate([
            'memberNik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail): void {
                    $nik = (string) $value;
                    if ($err = SiakStandards::validateNikStructure($nik)) {
                        $fail($err);

                        return;
                    }
                    if (Warga::where('nik_hash', hash('sha256', $nik))->exists()) {
                        $fail('NIK tersebut sudah terdaftar. Gunakan tab "Tautkan Penduduk Lama" untuk memindahkannya ke KK ini.');
                    }
                },
            ],
            'memberNama' => ['required', 'string', 'max:120'],
            'memberJk' => ['required', Rule::in(['L', 'P'])],
            'memberTempatLahir' => ['nullable', 'string', 'max:80'],
            'memberTglLahir' => ['required', 'date', 'before_or_equal:today'],
            'memberStatusKeluarga' => ['required', Rule::in(array_keys(SiakStandards::STATUS_KELUARGA))],
            'memberAgama' => ['nullable', 'string', 'max:40'],
            'memberPekerjaan' => ['nullable', 'string', 'max:80'],
            'memberStatusPerkawinan' => ['nullable', 'string', 'max:40'],
        ]);

        DB::transaction(function () use ($keluarga, $validated): void {
            $newWarga = Warga::create([
                'nik' => $validated['memberNik'],
                'nama_lengkap' => $validated['memberNama'],
                'jenis_kelamin' => $validated['memberJk'],
                'tempat_lahir' => $validated['memberTempatLahir'] ?: null,
                'tanggal_lahir' => $validated['memberTglLahir'],
                'status_keluarga' => $validated['memberStatusKeluarga'],
                'agama' => $validated['memberAgama'] ?: 'Islam',
                'pekerjaan' => $validated['memberPekerjaan'] ?: null,
                'status_perkawinan' => $validated['memberStatusPerkawinan'] ?: 'Belum Kawin',
                'status_kependudukan' => 'aktif',
                'kewarganegaraan' => 'WNI',
                'keluarga_id' => $keluarga->id,
                'rt_id' => $keluarga->rt_id,
                'alamat' => $keluarga->alamat,
            ]);

            if ($validated['memberStatusKeluarga'] === 'kepala_keluarga') {
                Warga::where('keluarga_id', $keluarga->id)
                    ->where('status_keluarga', 'kepala_keluarga')
                    ->where('id', '!=', $newWarga->id)
                    ->update(['status_keluarga' => 'lainnya']);
                $keluarga->update(['kepala_warga_id' => $newWarga->id]);
            }
        });

        $namaBaru = $validated['memberNama'];
        $this->resetQuickMemberForm();
        $this->toastSuccess("{$namaBaru} berhasil ditambahkan ke dalam Kartu Keluarga.");
    }

    public function setAsKepala(int $wargaId): void
    {
        if (! $this->selectedQuickKkId) {
            return;
        }

        $keluarga = Keluarga::findOrFail($this->selectedQuickKkId);

        DB::transaction(function () use ($keluarga, $wargaId): void {
            Warga::where('keluarga_id', $keluarga->id)
                ->where('status_keluarga', 'kepala_keluarga')
                ->update(['status_keluarga' => 'lainnya']);

            $warga = Warga::where('keluarga_id', $keluarga->id)->findOrFail($wargaId);
            $warga->update(['status_keluarga' => 'kepala_keluarga']);
            $keluarga->update(['kepala_warga_id' => $warga->id]);
        });

        $this->toastSuccess('Kepala keluarga berhasil ditetapkan.');
    }

    public function removeQuickMember(int $wargaId): void
    {
        if (! $this->selectedQuickKkId) {
            return;
        }

        $keluarga = Keluarga::findOrFail($this->selectedQuickKkId);
        $warga = Warga::where('keluarga_id', $keluarga->id)->findOrFail($wargaId);

        DB::transaction(function () use ($keluarga, $warga): void {
            if ((int) $keluarga->kepala_warga_id === (int) $warga->id) {
                $keluarga->update(['kepala_warga_id' => null]);
            }
            $warga->update([
                'keluarga_id' => null,
                'status_keluarga' => 'lainnya',
            ]);
        });

        $this->toastSuccess("{$warga->nama_lengkap} dilepaskan dari Kartu Keluarga.");
    }

    private function resetQuickMemberForm(): void
    {
        $this->existingWargaId = '';
        $this->memberNik = '';
        $this->memberNama = '';
        $this->memberJk = 'L';
        $this->memberTempatLahir = '';
        $this->memberTglLahir = '';
        $this->memberStatusKeluarga = 'anak';
        $this->memberAgama = 'Islam';
        $this->memberPekerjaan = '';
        $this->memberStatusPerkawinan = 'Belum Kawin';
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

        $savedId = null;
        $isNew = ! $this->editingId;

        $msg = DB::transaction(function () use ($payload, $validated, &$savedId): string {
            if ($this->editingId) {
                $keluarga = Keluarga::findOrFail($this->editingId);
                $keluarga->update($payload);
                $msg = 'Data Kartu Keluarga berhasil diperbarui.';
            } else {
                $keluarga = Keluarga::create($payload);
                $msg = 'Kartu Keluarga baru berhasil dibuat. Silakan langsung tambah anggota keluarga di bawah.';
            }

            $savedId = $keluarga->id;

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

        if ($isNew && $savedId) {
            $this->selectedQuickKkId = $savedId;
            $this->revealQuickKkNumber = false;
        }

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

        if ($this->selectedQuickKkId === $keluarga->id) {
            $this->selectedQuickKkId = null;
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

        $quickKeluarga = $this->selectedQuickKkId
            ? Keluarga::with(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota'])->find($this->selectedQuickKkId)
            : null;

        $availableWarga = $quickKeluarga
            ? Warga::query()
                ->where(fn ($q) => $q->whereNull('keluarga_id')->orWhere('keluarga_id', '!=', $quickKeluarga->id))
                ->orderBy('nama_lengkap')
                ->limit(150)
                ->get(['id', 'nama_lengkap', 'rt_id'])
            : collect();

        return view('livewire.admin.keluarga-table', [
            'keluarga' => $keluarga,
            'detailKeluarga' => $detailKeluarga,
            'quickKeluarga' => $quickKeluarga,
            'availableWarga' => $availableWarga,
            'canViewFullKk' => Auth::user()?->hasRole('admin') ?? false,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
            'wargaOptions' => Warga::orderBy('nama_lengkap')->get(['id', 'nama_lengkap']),
        ]);
    }
}
