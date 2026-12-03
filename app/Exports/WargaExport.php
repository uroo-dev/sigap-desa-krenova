<?php

namespace App\Exports;

use App\Models\Warga;
use App\Support\SiakStandards;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class WargaExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(
        protected bool $includeFullNik = false,
        protected ?int $rtId = null,
        protected ?string $status = null,
    ) {}

    public function query(): Builder
    {
        return Warga::query()
            ->with(['rt.parent', 'rt.dusun', 'keluarga'])
            ->when($this->rtId !== null, fn (Builder $q) => $q->where('rt_id', $this->rtId))
            ->when(filled($this->status), fn (Builder $q) => $q->where('status_kependudukan', $this->status))
            ->orderBy('nama_lengkap');
    }

    /**
     * @return array<int, string>
     */
    public function headings(): array
    {
        return [
            'ID',
            'NIK',
            'No. KK',
            'Nama Lengkap',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Agama',
            'Pendidikan',
            'Pekerjaan',
            'Status Perkawinan',
            'Status Keluarga',
            'Status Kependudukan',
            'Golongan Darah',
            'Kewarganegaraan',
            'Disabilitas',
            'No. Akta Lahir',
            'No. Akta Nikah',
            'RT',
            'Alamat',
            'No. HP',
        ];
    }

    /**
     * @param  Warga  $warga
     * @return array<int, mixed>
     */
    public function map($warga): array
    {
        $nikDisplay = $this->includeFullNik
            ? "'".(string) $warga->nik
            : $warga->masked_nik;

        $noKkDisplay = $warga->keluarga
            ? ($this->includeFullNik ? "'".(string) $warga->keluarga->no_kk : $warga->keluarga->masked_no_kk)
            : '';

        return [
            $warga->id,
            $nikDisplay,
            $noKkDisplay,
            $this->sanitizeFormula($warga->nama_lengkap),
            $warga->jenis_kelamin,
            $this->sanitizeFormula($warga->tempat_lahir),
            $warga->tanggal_lahir?->format('d/m/Y'),
            $this->sanitizeFormula($warga->agama),
            $this->sanitizeFormula($warga->pendidikan),
            $this->sanitizeFormula($warga->pekerjaan),
            $this->sanitizeFormula($warga->status_perkawinan),
            SiakStandards::statusKeluargaLabel($warga->status_keluarga),
            SiakStandards::statusKependudukanLabel($warga->status_kependudukan),
            $this->sanitizeFormula($warga->golongan_darah),
            $this->sanitizeFormula($warga->kewarganegaraan),
            $this->sanitizeFormula($warga->disabilitas),
            $this->sanitizeFormula($warga->no_akta_lahir),
            $this->sanitizeFormula($warga->no_akta_nikah),
            $this->sanitizeFormula($warga->rt?->nama),
            $this->sanitizeFormula($warga->alamat),
            $this->sanitizeFormula($warga->no_hp),
        ];
    }

    /**
     * Netralisir karakter awal rumus spreadsheet (=, +, -, @) demi mencegah Excel Formula Injection.
     */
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
