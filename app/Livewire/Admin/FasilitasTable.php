<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\WithSigapAlerts;
use App\Models\FasilitasDesa;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class FasilitasTable extends Component
{
    use WithFileUploads;
    use WithPagination;
    use WithSigapAlerts;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'kategori')]
    public string $kategoriFilter = '';

    public bool $showFormModal = false;

    public bool $showDeleteModal = false;

    public ?int $editingId = null;

    public ?int $deleteId = null;

    public string $deleteName = '';

    public string $nama = '';

    public string $kategori = 'umum';

    public string $rt_id = '';

    public string $deskripsi = '';

    public string $latitude = '';

    public string $longitude = '';

    public string $alamat = '';

    public string $kondisi = 'baik';

    public string $status_kepemilikan = 'milik_desa';

    public string $tahun_dibangun = '';

    public string $penanggung_jawab = '';

    public string $kontak = '';

    public mixed $foto = null;

    /** @var array<int, mixed> */
    public array $galeri = [];

    public ?string $existingFoto = null;

    /** @var array<int, string> */
    public array $existingGaleri = [];

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedKategoriFilter(): void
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
        $item = FasilitasDesa::findOrFail($id);

        $this->editingId = $item->id;
        $this->nama = $item->nama;
        $this->kategori = $item->kategori;
        $this->rt_id = $item->rt_id ? (string) $item->rt_id : '';
        $this->deskripsi = $item->deskripsi ?? '';
        $this->latitude = $item->latitude !== null ? (string) $item->latitude : '';
        $this->longitude = $item->longitude !== null ? (string) $item->longitude : '';
        $this->alamat = $item->alamat ?? '';
        $this->kondisi = $item->kondisi ?? 'baik';
        $this->status_kepemilikan = $item->status_kepemilikan ?? 'milik_desa';
        $this->tahun_dibangun = $item->tahun_dibangun !== null ? (string) $item->tahun_dibangun : '';
        $this->penanggung_jawab = $item->penanggung_jawab ?? '';
        $this->kontak = $item->kontak ?? '';
        $this->existingFoto = $item->foto;
        $this->existingGaleri = is_array($item->foto_galeri) ? $item->foto_galeri : [];
        $this->foto = null;
        $this->galeri = [];
        $this->showFormModal = true;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'nama' => ['required', 'string', 'max:150'],
            'kategori' => ['required', Rule::in(array_keys(SiakStandards::FASILITAS_KATEGORI))],
            'rt_id' => ['nullable', 'exists:wilayah,id'],
            'deskripsi' => ['nullable', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'alamat' => ['nullable', 'string'],
            'kondisi' => ['required', Rule::in(array_keys(SiakStandards::FASILITAS_KONDISI))],
            'status_kepemilikan' => ['required', Rule::in(array_keys(SiakStandards::FASILITAS_STATUS_KEPEMILIKAN))],
            'tahun_dibangun' => ['nullable', 'integer', 'between:1900,'.((int) date('Y') + 1)],
            'penanggung_jawab' => ['nullable', 'string', 'max:120'],
            'kontak' => ['nullable', 'string', 'max:40'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'galeri' => ['nullable', 'array', 'max:5'],
            'galeri.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $payload = [
            'nama' => $validated['nama'],
            'kategori' => $validated['kategori'],
            'rt_id' => ($validated['rt_id'] ?? '') !== '' ? (int) $validated['rt_id'] : null,
            'deskripsi' => $validated['deskripsi'] !== '' ? $validated['deskripsi'] : null,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'alamat' => $validated['alamat'] !== '' ? $validated['alamat'] : null,
            'kondisi' => $validated['kondisi'],
            'status_kepemilikan' => $validated['status_kepemilikan'],
            'tahun_dibangun' => ($validated['tahun_dibangun'] ?? '') !== '' ? (int) $validated['tahun_dibangun'] : null,
            'penanggung_jawab' => ($validated['penanggung_jawab'] ?? '') !== '' ? $validated['penanggung_jawab'] : null,
            'kontak' => ($validated['kontak'] ?? '') !== '' ? $validated['kontak'] : null,
        ];

        if ($this->foto) {
            $ext = strtolower($this->foto->getClientOriginalExtension() ?: 'jpg');
            $filename = sprintf('fasilitas-%d-%s.%s', time(), Str::lower(Str::random(5)), $ext);
            $payload['foto'] = $this->foto->storeAs('fasilitas', $filename, 'public');
        }

        if (! empty($this->galeri)) {
            $paths = [];
            foreach (array_slice($this->galeri, 0, 5) as $idx => $file) {
                $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $filename = sprintf('fasilitas-galeri-%d-%d-%s.%s', time(), $idx, Str::lower(Str::random(4)), $ext);
                $paths[] = $file->storeAs('fasilitas', $filename, 'public');
            }
            $payload['foto_galeri'] = $paths;
            if (empty($payload['foto']) && empty($this->existingFoto) && isset($paths[0])) {
                $payload['foto'] = $paths[0];
            }
        }

        if ($this->editingId) {
            $item = FasilitasDesa::findOrFail($this->editingId);
            $oldFoto = $item->foto;
            $item->update($payload);

            if (isset($payload['foto']) && $oldFoto && $oldFoto !== $payload['foto'] && Storage::disk('public')->exists($oldFoto)) {
                Storage::disk('public')->delete($oldFoto);
            }

            $this->closeModals();
            $this->toastSuccess("Fasilitas {$item->nama} berhasil diperbarui.");

            return;
        }

        $item = FasilitasDesa::create($payload);
        $this->closeModals();
        $this->toastSuccess("Fasilitas {$item->nama} berhasil ditambahkan.");
    }

    public function confirmDelete(int $id): void
    {
        $item = FasilitasDesa::findOrFail($id);
        $this->deleteId = $item->id;
        $this->deleteName = $item->nama;
        $this->showDeleteModal = true;
    }

    public function deleteConfirmed(): void
    {
        if (! $this->deleteId) {
            return;
        }

        $item = FasilitasDesa::findOrFail($this->deleteId);
        $nama = $item->nama;
        $allPhotos = $item->allPhotos();
        $item->delete();

        foreach ($allPhotos as $path) {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $this->closeModals();
        $this->toastSuccess("Fasilitas {$nama} berhasil dihapus.");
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
        $this->nama = '';
        $this->kategori = 'umum';
        $this->rt_id = '';
        $this->deskripsi = '';
        $this->latitude = '';
        $this->longitude = '';
        $this->alamat = '';
        $this->kondisi = 'baik';
        $this->status_kepemilikan = 'milik_desa';
        $this->tahun_dibangun = '';
        $this->penanggung_jawab = '';
        $this->kontak = '';
        $this->foto = null;
        $this->galeri = [];
        $this->existingFoto = null;
        $this->existingGaleri = [];
    }

    public function render(): View
    {
        $fasilitas = FasilitasDesa::query()
            ->with('rt')
            ->when($this->search !== '', fn ($q) => $q->where('nama', 'like', '%'.$this->search.'%'))
            ->when($this->kategoriFilter !== '', fn ($q) => $q->where('kategori', $this->kategoriFilter))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.fasilitas-table', [
            'fasilitas' => $fasilitas,
            'rtList' => Wilayah::rt()->orderBy('nama')->get(),
        ]);
    }
}
