<?php

namespace App\Imports;

use App\Models\Keluarga;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Validator;
use Maatwebsite\Excel\Concerns\SkipsErrors;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnError;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\HeadingRowImport;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class WargaImport implements SkipsOnError, SkipsOnFailure, ToModel, WithChunkReading, WithHeadingRow, WithValidation
{
    use SkipsErrors;
    use SkipsFailures;

    public const REQUIRED_HEADERS = [
        'nik',
        'nama_lengkap',
        'jenis_kelamin',
        'tanggal_lahir',
        'rt',
        'nama_keluarga',
    ];

    private int $importedCount = 0;

    /** @var array<string, int|null> */
    private array $rtCache = [];

    /** @var array<string, int> */
    private array $keluargaCache = [];

    /** @var array<string, bool> */
    private array $seenNikHashes = [];

    /** @var array<string, bool> */
    private array $seenKepalaKkHashes = [];

    /**
     * Validasi header wajib pada sheet pertama file Excel sebelum impor dijalankan.
     */
    public static function assertRequiredHeaders(UploadedFile|string $file): void
    {
        $headings = (new HeadingRowImport)->toArray($file);
        $firstRow = $headings[0][0] ?? [];
        $normalized = array_map(static fn ($col): string => strtolower(trim((string) $col)), $firstRow);

        $missing = array_values(array_diff(self::REQUIRED_HEADERS, $normalized));
        if (! empty($missing)) {
            throw ValidationException::withMessages([
                'file' => 'Header Excel tidak lengkap. Kolom wajib yang kurang: '.implode(', ', $missing).'.',
            ]);
        }
    }

    public function chunkSize(): int
    {
        return 200;
    }

    /**
     * Normalisasi tipe sel Excel sebelum validasi dijalankan.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function prepareForValidation(array $data, int $index): array
    {
        $rawStatusKeluarga = trim((string) ($data['status_keluarga'] ?? ''));

        $data['nik'] = isset($data['nik']) ? preg_replace('/\s+/', '', trim((string) $data['nik'])) : null;
        $data['no_kk'] = isset($data['no_kk']) ? preg_replace('/\s+/', '', trim((string) $data['no_kk'])) : null;
        $data['jenis_kelamin'] = isset($data['jenis_kelamin']) ? strtoupper(trim((string) $data['jenis_kelamin'])) : null;
        $data['rt'] = isset($data['rt']) ? trim((string) $data['rt']) : null;
        $data['nama_keluarga'] = isset($data['nama_keluarga']) ? trim((string) $data['nama_keluarga']) : null;
        $data['_explicit_status_keluarga'] = $rawStatusKeluarga !== '';
        $data['status_keluarga'] = $this->normalizeStatusKeluarga($rawStatusKeluarga);
        $data['status_kependudukan'] = $this->normalizeStatusKependudukan($data['status_kependudukan'] ?? null);

        if (isset($data['tanggal_lahir'])) {
            if (is_numeric($data['tanggal_lahir'])) {
                try {
                    $data['tanggal_lahir'] = ExcelDate::excelToDateTimeObject((float) $data['tanggal_lahir'])->format('Y-m-d');
                } catch (Throwable) {
                    // Biarkan aturan date menangkap tanggal invalid
                }
            } elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', trim((string) $data['tanggal_lahir']))) {
                try {
                    $data['tanggal_lahir'] = Carbon::createFromFormat('d/m/Y', trim((string) $data['tanggal_lahir']))?->format('Y-m-d');
                } catch (Throwable) {
                    // Biarkan aturan date menangkap tanggal invalid
                }
            }
        }

        return $data;
    }

    /**
     * Aturan validasi per baris impor warga.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nik' => [
                'required',
                'digits:16',
                function (string $attribute, mixed $value, callable $fail): void {
                    $nik = (string) $value;
                    if ($structError = SiakStandards::validateNikStructure($nik)) {
                        $fail($structError);

                        return;
                    }

                    $hash = hash('sha256', $nik);
                    if (isset($this->seenNikHashes[$hash]) || Warga::query()->where('nik_hash', $hash)->exists()) {
                        $fail('NIK sudah terdaftar atau duplikat di file impor.');

                        return;
                    }
                    $this->seenNikHashes[$hash] = true;
                },
            ],
            'nama_lengkap' => ['required', 'string', 'max:255'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'tanggal_lahir' => ['required', 'date'],
            'status_keluarga' => ['nullable', Rule::in(array_keys(SiakStandards::STATUS_KELUARGA))],
            'status_kependudukan' => ['nullable', Rule::in(array_keys(SiakStandards::STATUS_KEPENDUDUKAN))],
            'rt' => [
                'required',
                function (string $attribute, mixed $value, callable $fail): void {
                    if ($this->resolveRtId((string) $value) === null) {
                        $fail("Wilayah RT '{$value}' tidak ditemukan.");
                    }
                },
            ],
            'nama_keluarga' => ['required', 'string', 'max:100'],
        ];
    }

    /**
     * Validasi lintas kolom: setiap KK hanya boleh memiliki 1 Kepala Keluarga.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rows = $validator->getData();
            if (! is_array($rows) || empty($rows)) {
                return;
            }

            // Laravel Excel membungkus baris chunk berdasarkan index baris
            $firstValue = reset($rows);
            $isBatched = is_array($firstValue);
            $normalizedRows = $isBatched ? $rows : ['' => $rows];

            foreach ($normalizedRows as $rowKey => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $statusKeluarga = (string) ($row['status_keluarga'] ?? 'kepala_keluarga');
                $isExplicit = (bool) ($row['_explicit_status_keluarga'] ?? false);

                if ($statusKeluarga !== 'kepala_keluarga') {
                    continue;
                }

                $rtId = $this->resolveRtId((string) ($row['rt'] ?? ''));
                $kkHash = $this->resolveKkHash(
                    (string) ($row['nama_keluarga'] ?? ''),
                    $rtId,
                    isset($row['no_kk']) ? (string) $row['no_kk'] : null
                );

                $alreadyInBatch = isset($this->seenKepalaKkHashes[$kkHash]);
                $alreadyInDb = Warga::query()
                    ->where('status_keluarga', 'kepala_keluarga')
                    ->whereHas('keluarga', fn ($q) => $q->where('no_kk_hash', $kkHash))
                    ->exists();

                if ($alreadyInBatch || $alreadyInDb) {
                    if ($isExplicit) {
                        $field = $isBatched ? "{$rowKey}.status_keluarga" : 'status_keluarga';
                        $validator->errors()->add($field, 'Kartu Keluarga sudah memiliki 1 Kepala Keluarga.');
                    }

                    continue;
                }

                $this->seenKepalaKkHashes[$kkHash] = true;
            }
        });
    }

    public function model(array $row): ?Warga
    {
        $rtId = $this->resolveRtId((string) ($row['rt'] ?? ''));
        $keluargaId = $this->resolveOrCreateKeluarga(
            (string) ($row['nama_keluarga'] ?? ''),
            $rtId,
            isset($row['no_kk']) ? trim((string) $row['no_kk']) : null,
            isset($row['alamat']) ? trim((string) $row['alamat']) : null,
        );

        $statusKeluarga = $this->normalizeStatusKeluarga($row['status_keluarga'] ?? null);

        // Jika Excel tidak mengisi status_keluarga dan KK sudah punya kepala keluarga, jadikan anggota 'lainnya'
        if ($statusKeluarga === 'kepala_keluarga' && ! ($row['_explicit_status_keluarga'] ?? false)) {
            $hasHead = Warga::query()
                ->where('keluarga_id', $keluargaId)
                ->where('status_keluarga', 'kepala_keluarga')
                ->exists();
            if ($hasHead) {
                $statusKeluarga = 'lainnya';
            }
        }

        $statusKependudukan = $this->normalizeStatusKependudukan($row['status_kependudukan'] ?? null);

        $this->importedCount++;

        return new Warga([
            'keluarga_id' => $keluargaId,
            'rt_id' => $rtId,
            'nik' => (string) $row['nik'],
            'nama_lengkap' => trim((string) $row['nama_lengkap']),
            'jenis_kelamin' => (string) $row['jenis_kelamin'],
            'tanggal_lahir' => (string) $row['tanggal_lahir'],
            'tempat_lahir' => $this->nullableTrim($row['tempat_lahir'] ?? null),
            'agama' => $this->nullableTrim($row['agama'] ?? null),
            'pendidikan' => $this->nullableTrim($row['pendidikan'] ?? null),
            'pekerjaan' => $this->nullableTrim($row['pekerjaan'] ?? null),
            'status_perkawinan' => $this->nullableTrim($row['status_perkawinan'] ?? null),
            'status_keluarga' => $statusKeluarga,
            'status_kependudukan' => $statusKependudukan,
            'golongan_darah' => $this->nullableTrim($row['golongan_darah'] ?? null),
            'kewarganegaraan' => strtoupper($this->nullableTrim($row['kewarganegaraan'] ?? null) ?: 'WNI'),
            'no_akta_lahir' => $this->nullableTrim($row['no_akta_lahir'] ?? null),
            'no_akta_nikah' => $this->nullableTrim($row['no_akta_nikah'] ?? null),
            'disabilitas' => $this->nullableTrim($row['disabilitas'] ?? null),
            'alamat' => $this->nullableTrim($row['alamat'] ?? null),
            'no_hp' => $this->nullableTrim($row['no_hp'] ?? null),
        ]);
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }

    /**
     * Gabungkan kegagalan validasi dan exception per baris untuk pelaporan Admin.
     *
     * @return array<int, string>
     */
    public function getRowErrors(): array
    {
        $messages = [];

        foreach ($this->failures() as $failure) {
            $msg = sprintf('Baris %d (%s): %s', $failure->row(), $failure->attribute(), implode(', ', $failure->errors()));
            $messages[] = $msg;
        }

        foreach ($this->errors() as $error) {
            $messages[] = $error->getMessage();
        }

        if (! empty($messages)) {
            Log::warning('Impor Excel warga memiliki baris gagal validasi', [
                'error_count' => count($messages),
                'errors' => array_slice($messages, 0, 20),
            ]);
        }

        return $messages;
    }

    private function normalizeStatusKeluarga(mixed $value): string
    {
        $key = strtolower(str_replace([' ', '-'], '_', trim((string) ($value ?? ''))));

        return array_key_exists($key, SiakStandards::STATUS_KELUARGA) ? $key : 'kepala_keluarga';
    }

    private function normalizeStatusKependudukan(mixed $value): string
    {
        $key = strtolower(trim((string) ($value ?? '')));

        return array_key_exists($key, SiakStandards::STATUS_KEPENDUDUKAN) ? $key : 'aktif';
    }

    private function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string) ($value ?? ''));

        return $trimmed !== '' ? $trimmed : null;
    }

    private function resolveRtId(string $rtLabel): ?int
    {
        $key = strtolower(trim($rtLabel));
        if ($key === '') {
            return null;
        }

        if (array_key_exists($key, $this->rtCache)) {
            return $this->rtCache[$key];
        }

        $rt = Wilayah::rt()
            ->where(function ($query) use ($rtLabel): void {
                $trimmed = trim($rtLabel);
                $query->where('nama', $trimmed)->orWhere('kode', $trimmed);
            })
            ->first();

        return $this->rtCache[$key] = $rt?->id;
    }

    private function resolveKkNumber(string $namaKeluarga, ?int $rtId, ?string $noKkInput): string
    {
        $cleanNoKk = $noKkInput && preg_match('/^\d{16}$/', $noKkInput) ? $noKkInput : null;

        if ($cleanNoKk !== null) {
            return $cleanNoKk;
        }

        if (preg_match('/^\d{16}$/', $namaKeluarga)) {
            return $namaKeluarga;
        }

        $cacheKey = strtolower(($rtId ?? '0').'|'.trim($namaKeluarga));
        $numericSuffix = substr(preg_replace('/\D/', '', md5($cacheKey)) ?: '00000000000000', 0, 14);

        return '99'.str_pad($numericSuffix, 14, '0');
    }

    private function resolveKkHash(string $namaKeluarga, ?int $rtId, ?string $noKkInput): string
    {
        return hash('sha256', $this->resolveKkNumber($namaKeluarga, $rtId, $noKkInput));
    }

    private function resolveOrCreateKeluarga(string $namaKeluarga, ?int $rtId, ?string $noKkInput, ?string $alamat): ?int
    {
        $noKk = $this->resolveKkNumber($namaKeluarga, $rtId, $noKkInput);
        $hash = hash('sha256', $noKk);

        if (isset($this->keluargaCache[$hash])) {
            return $this->keluargaCache[$hash];
        }

        $keluarga = Keluarga::query()->firstOrCreate(
            ['no_kk_hash' => $hash],
            [
                'no_kk' => $noKk,
                'rt_id' => $rtId,
                'alamat' => $alamat ?: (preg_match('/^\d{16}$/', $namaKeluarga) ? null : $namaKeluarga),
            ]
        );

        return $this->keluargaCache[$hash] = $keluarga->id;
    }
}
