<?php

namespace App\Services;

use App\Enums\PrioritasLaporan;
use App\Models\Laporan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LaporanPrioritasService
{
    /**
     * Validasi input tingkat prioritas dan peringkat penanganan (opsional).
     *
     * @return array{prioritas: PrioritasLaporan, has_prioritas: bool, has_peringkat: bool, peringkat_prioritas: ?int}
     */
    public function validateInput(Request $request, bool $required = true): array
    {
        $validated = $request->validate([
            'prioritas' => [$required ? 'required' : 'nullable', Rule::enum(PrioritasLaporan::class)],
            'peringkat_prioritas' => ['nullable', 'integer', 'min:1', 'max:99'],
        ], [
            'prioritas.required' => 'Pilih tingkat prioritas laporan.',
            'peringkat_prioritas.integer' => 'Peringkat prioritas harus berupa angka bulat.',
            'peringkat_prioritas.min' => 'Peringkat prioritas minimal 1.',
            'peringkat_prioritas.max' => 'Peringkat prioritas maksimal 99.',
        ]);

        $prioritas = filled($validated['prioritas'] ?? null)
            ? PrioritasLaporan::from((string) $validated['prioritas'])
            : null;

        $peringkat = array_key_exists('peringkat_prioritas', $validated) && filled($validated['peringkat_prioritas'])
            ? (int) $validated['peringkat_prioritas']
            : null;

        return [
            'prioritas' => $prioritas ?? PrioritasLaporan::SEDANG,
            'has_prioritas' => $prioritas !== null,
            'has_peringkat' => array_key_exists('peringkat_prioritas', $validated),
            'peringkat_prioritas' => $peringkat,
        ];
    }

    /**
     * Simpan tingkat & peringkat prioritas oleh petugas (RT / Kades) beserta catatan audit.
     */
    public function updateByOfficer(
        Laporan $laporan,
        PrioritasLaporan $prioritas,
        ?int $peringkat,
        User $officer,
        string $logName,
        string $actorRoleLabel,
    ): Laporan {
        $laporan->update([
            'prioritas' => $prioritas->value,
            'peringkat_prioritas' => $peringkat,
        ]);

        $peringkatSuffix = $peringkat !== null ? " (Peringkat #{$peringkat})" : '';

        activity($logName)
            ->performedOn($laporan)
            ->causedBy($officer)
            ->withProperties([
                'nomor_laporan' => $laporan->nomor_laporan,
                'prioritas' => $prioritas->value,
                'peringkat_prioritas' => $peringkat,
            ])
            ->log("{$actorRoleLabel} menetapkan prioritas {$laporan->nomor_laporan}: {$prioritas->label()}{$peringkatSuffix}.");

        return $laporan->fresh();
    }
}
