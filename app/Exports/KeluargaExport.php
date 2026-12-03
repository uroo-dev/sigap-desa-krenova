<?php

namespace App\Exports;

use App\Models\Keluarga;
use App\Support\SiakStandards;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class KeluargaExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        protected bool $includeFullKk = false,
        protected ?int $rtId = null,
        protected ?string $statusKk = null,
    ) {}

    public function query(): Builder
    {
        return Keluarga::query()
            ->with(['rt.parent', 'rt.dusun', 'kepalaKeluarga', 'anggota'])
            ->withCount('anggota')
            ->when($this->rtId !== null, fn (Builder $q) => $q->where('rt_id', $this->rtId))
            ->when(filled($this->statusKk), fn (Builder $q) => $q->where('status_kk', $this->statusKk))
            ->orderByDesc('id');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'ID',
            'No. KK',
            'Kepala Keluarga',
            'Jumlah Anggota',
            'RT',
            'RW / Dusun',
            'Alamat',
            'Tanggal Terbit KK',
            'Status KK',
            'Kode Klasifikasi',
        ];
    }

    /**
     * @param  Keluarga  $keluarga
     * @return array<int, mixed>
     */
    public function map($keluarga): array
    {
        $noKkDisplay = $this->includeFullKk
            ? "'".(string) $keluarga->no_kk
            : $keluarga->masked_no_kk;

        $kepala = $keluarga->resolvedKepala();
        $parentParts = array_filter([
            $keluarga->rt?->parent?->nama,
            $keluarga->rt?->dusun?->nama,
        ]);

        return [
            $keluarga->id,
            $noKkDisplay,
            $this->sanitizeFormula($kepala?->nama_lengkap ?? 'Belum ditetapkan'),
            $keluarga->anggota_count ?? $keluarga->anggota->count(),
            $this->sanitizeFormula($keluarga->rt?->nama ?? '-'),
            $this->sanitizeFormula(implode(' · ', $parentParts)),
            $this->sanitizeFormula($keluarga->alamat),
            $keluarga->tanggal_terbit_kk?->format('d/m/Y') ?? '-',
            SiakStandards::STATUS_KK[$keluarga->status_kk ?? 'aktif'] ?? 'Aktif',
            $this->sanitizeFormula($keluarga->kode_klasifikasi),
        ];
    }

    private function sanitizeFormula(?string $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (preg_match('/^[=+\-@]/', $value)) {
            return "'".$value;
        }

        return $value;
    }
}
