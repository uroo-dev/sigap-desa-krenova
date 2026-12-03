<?php

namespace App\Services;

use App\Models\Warga;
use App\Support\SiakStandards;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;

class KtpVerificationService
{
    /**
     * Verifikasi keaslian berkas foto KTP, kesesuaian OCR (jika terbaca),
     * status warga aktif desa, serta aturan 1 akun = 1 KTP.
     *
     * @throws ValidationException
     */
    public function verifyAndDetect(UploadedFile $fotoKtp, string $nikInput): Warga
    {
        $nik = preg_replace('/\D/', '', $nikInput) ?? '';

        if ($structError = SiakStandards::validateNikStructure($nik)) {
            throw ValidationException::withMessages(['nik' => $structError]);
        }

        $realPath = $fotoKtp->getRealPath();
        if (! $realPath || @getimagesize($realPath) === false) {
            throw ValidationException::withMessages([
                'foto_ktp' => 'Berkas foto KTP tidak valid atau rusak. Unggah ulang foto KTP yang jelas.',
            ]);
        }

        // Jalankan deteksi OCR Tesseract jika tersedia di server untuk mencocokkan NIK pada gambar KTP
        $this->checkOcrConsistencyIfReadable($realPath, $nik);

        $warga = Warga::query()
            ->where('nik_hash', hash('sha256', $nik))
            ->first();

        if (! $warga || $warga->status_kependudukan !== 'aktif') {
            throw ValidationException::withMessages([
                'nik' => 'KTP / NIK Anda tidak terdeteksi sebagai warga aktif desa ini. Silakan menghubungi Admin Desa untuk pendataan kependudukan terlebih dahulu.',
            ]);
        }

        if ($warga->user_id !== null) {
            throw ValidationException::withMessages([
                'nik' => 'Satu akun hanya dapat menggunakan satu KTP. KTP dengan NIK ini sudah terdaftar pada akun lain.',
            ]);
        }

        return $warga;
    }

    private function checkOcrConsistencyIfReadable(string $imagePath, string $expectedNik): void
    {
        if (! is_executable('/usr/bin/tesseract')) {
            return;
        }

        try {
            $process = new Process(['/usr/bin/tesseract', $imagePath, 'stdout', '-l', 'ind+eng', '--psm', '6']);
            $process->setTimeout(8);
            $process->run();

            if (! $process->isSuccessful()) {
                return;
            }

            $text = strtoupper(trim($process->getOutput()));
            if (strlen($text) < 12) {
                return;
            }

            $digitsOnlyRuns = preg_replace('/[^\d]+/', ' ', $text) ?? '';
            if (preg_match_all('/\b\d{16}\b/', $digitsOnlyRuns, $matches) && ! empty($matches[0])) {
                if (! in_array($expectedNik, $matches[0], true)) {
                    throw ValidationException::withMessages([
                        'foto_ktp' => 'NIK yang terdeteksi pada foto KTP tidak sesuai dengan NIK yang Anda masukkan.',
                    ]);
                }
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::debug('Lewati OCR KTP karena kendala pembacaan lokal', ['error' => $e->getMessage()]);
        }
    }
}
