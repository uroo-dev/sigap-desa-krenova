<?php

namespace App\Console\Commands;

use App\Services\LaporanAiTriageService;
use Illuminate\Console\Command;

class ProcessLaporanAiCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'sigap:triage-laporan {laporanId : ID laporan yang baru dikirim warga}';

    /**
     * @var string
     */
    protected $description = 'Jalankan analisa AI (foto, urgensi, dan deteksi duplikasi radius) setelah laporan disimpan';

    public function handle(LaporanAiTriageService $triageService): int
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        $laporanId = (int) $this->argument('laporanId');
        if ($laporanId <= 0) {
            return self::INVALID;
        }

        $triageService->processPersistedLaporan($laporanId, true);

        return self::SUCCESS;
    }
}
