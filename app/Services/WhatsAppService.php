<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppService
{
    /**
     * Base URL WhatsApp API (mis. WhatsApp Business API / wa.me / provider pihak ketiga).
     */
    protected string $baseUrl;

    protected string $token;

    protected string $phoneNumberId;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) (config('services.whatsapp.base_url') ?? 'https://graph.facebook.com/v18.0'), '/');
        $this->token = (string) (config('services.whatsapp.token') ?? '');
        $this->phoneNumberId = (string) (config('services.whatsapp.phone_number_id') ?? '');
    }

    /**
     * Cek apakah WhatsApp API terkonfigurasi.
     */
    public function isConfigured(): bool
    {
        return filled($this->token) && filled($this->phoneNumberId);
    }

    /**
     * Kirim pesan teks WhatsApp ke nomor telepon.
     *
     * @param  string  $to  Nomor telepon dalam format internasional (contoh: 6281234567890)
     * @param  string  $message  Isi pesan
     * @return array{success: bool, data?: array, error?: string}
     */
    public function sendMessage(string $to, string $message): array
    {
        if (! $this->isConfigured()) {
            Log::warning('WhatsApp API belum dikonfigurasi. Pesan tidak dikirim ke '.$to);

            return [
                'success' => false,
                'error' => 'WhatsApp API not configured',
            ];
        }

        try {
            $response = Http::connectTimeout(4)
                ->timeout(10)
                ->withToken($this->token)
                ->acceptJson()
                ->post("{$this->baseUrl}/{$this->phoneNumberId}/messages", [
                    'messaging_product' => 'whatsapp',
                    'to' => $this->normalizePhone($to),
                    'type' => 'text',
                    'text' => ['body' => $message],
                ]);

            if ($response->successful()) {
                Log::info('WhatsApp terkirim ke '.$to, ['message' => $message]);

                return [
                    'success' => true,
                    'data' => $response->json(),
                ];
            }

            Log::error('WhatsApp API error: '.$response->status(), [
                'response' => $response->body(),
                'to' => $to,
            ]);

            return [
                'success' => false,
                'error' => 'API error: '.$response->status(),
            ];
        } catch (Throwable $e) {
            Log::error('WhatsApp exception: '.$e->getMessage(), ['to' => $to, 'trace' => $e->getTraceAsString()]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Kirim notifikasi surat diterbitkan ke warga via WhatsApp.
     */
    public function sendSuratTerbitkanNotifikasi(string $to, string $nama, string $nomorSurat, string $jenisSurat, string $url): array
    {
        $message = "Halo {$nama},\n\nSurat {$jenisSurat} dengan nomor {$nomorSurat} telah diterbitkan oleh Pemerintah Desa.\n\nSilakan unduh dan verifikasi di: {$url}\n\nTerima kasih.\n—SIGAP Pemerintah Desa";

        return $this->sendMessage($to, $message);
    }

    /**
     * Kirim notifikasi laporan diproses ke warga via WhatsApp.
     */
    public function sendLaporanDiprosesNotifikasi(string $to, string $nama, string $nomorLaporan, string $status, string $url): array
    {
        $message = "Halo {$nama},\n\nLaporan {$nomorLaporan} telah diproses dengan status: {$status}.\n\nLihat detail: {$url}\n\nTerima kasih.\n—SIGAP Pemerintah Desa";

        return $this->sendMessage($to, $message);
    }

    /**
     * Normalisasi nomor telepon: hapus spasi, tanda hubung, awalan 0 diganti 62.
     */
    protected function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-]+/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (! str_starts_with($phone, '62')) {
            $phone = '62'.$phone;
        }

        return $phone;
    }
}
