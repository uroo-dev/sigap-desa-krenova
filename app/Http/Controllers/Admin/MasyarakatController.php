<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LaporanStatus;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Models\Keluarga;
use App\Models\Laporan;
use App\Models\MutasiWarga;
use App\Models\Surat;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasyarakatController extends Controller
{
    /**
     * Halaman utama Manajemen Data Masyarakat dengan tab Warga, Keluarga, Kelahiran, Kematian, Mutasi, dan Statistik.
     */
    public function index(Request $request): View
    {
        $allowedTabs = ['warga', 'keluarga', 'kelahiran', 'kematian', 'mutasi', 'statistik'];
        $activeTab = in_array($request->query('tab'), $allowedTabs, true)
            ? (string) $request->query('tab')
            : 'warga';

        $rtList = Wilayah::rt()->with(['parent', 'dusun'])->withCount(['warga' => fn ($q) => $q->aktif()])->orderBy('nama')->get();

        $wargaAktif = Warga::query()->aktif()->get(['jenis_kelamin', 'tanggal_lahir', 'pendidikan', 'pekerjaan']);
        $genderStats = [
            'L' => $wargaAktif->where('jenis_kelamin', 'L')->count(),
            'P' => $wargaAktif->where('jenis_kelamin', 'P')->count(),
        ];

        $ageGroups = [
            '0-5' => 0,
            '6-12' => 0,
            '13-17' => 0,
            '18-30' => 0,
            '31-50' => 0,
            '51+' => 0,
        ];

        $today = Carbon::today();
        foreach ($wargaAktif as $item) {
            if (! $item->tanggal_lahir) {
                continue;
            }
            $age = (int) $item->tanggal_lahir->diffInYears($today);
            $bucket = match (true) {
                $age <= 5 => '0-5',
                $age <= 12 => '6-12',
                $age <= 17 => '13-17',
                $age <= 30 => '18-30',
                $age <= 50 => '31-50',
                default => '51+',
            };
            $ageGroups[$bucket]++;
        }

        $mutasiCounts = [
            'lahir' => MutasiWarga::where('tipe', 'lahir')->count(),
            'wafat' => MutasiWarga::where('tipe', 'wafat')->count(),
            'pindah_masuk' => MutasiWarga::where('tipe', 'pindah_masuk')->count(),
            'pindah_keluar' => MutasiWarga::where('tipe', 'pindah_keluar')->count(),
        ];

        $mutasiList = collect();
        $wargaOptions = collect();
        $keluargaOptions = collect();

        if (in_array($activeTab, ['kelahiran', 'kematian', 'mutasi'], true)) {
            $tipeFilter = match ($activeTab) {
                'kelahiran' => 'lahir',
                'kematian' => 'wafat',
                default => $request->query('mutasi_tipe'),
            };

            $mutasiList = MutasiWarga::query()
                ->with(['warga.rt', 'warga.keluarga', 'user'])
                ->when(filled($tipeFilter), fn ($q) => $q->where('tipe', (string) $tipeFilter))
                ->orderByDesc('tanggal')
                ->latest('id')
                ->paginate(20)
                ->withQueryString();

            $wargaOptions = Warga::query()
                ->with('rt:id,nama')
                ->orderBy('nama_lengkap')
                ->limit(250)
                ->get(['id', 'nama_lengkap', 'rt_id', 'status_kependudukan']);

            $keluargaOptions = Keluarga::query()
                ->with(['rt:id,nama', 'kepalaKeluarga:id,nama_lengkap'])
                ->orderByDesc('id')
                ->limit(150)
                ->get();
        }

        $adminStats = [
            'laporan_total' => Laporan::count(),
            'laporan_selesai' => Laporan::whereIn('status', [LaporanStatus::SELESAI_RT->value, LaporanStatus::DIVALIDASI_KADES->value, LaporanStatus::ARSIP->value])->count(),
            'surat_total' => Surat::count(),
            'surat_selesai' => Surat::whereIn('status', [SuratStatus::DISETUJUI_KADES->value, SuratStatus::DITERBITKAN->value])->count(),
        ];

        return view('admin.masyarakat.index', [
            'activeTab' => $activeTab,
            'totalWarga' => Warga::count(),
            'totalWargaAktif' => $wargaAktif->count(),
            'totalKeluarga' => Keluarga::count(),
            'rtList' => $rtList,
            'genderStats' => $genderStats,
            'ageGroups' => $ageGroups,
            'mutasiCounts' => $mutasiCounts,
            'mutasiList' => $mutasiList,
            'wargaOptions' => $wargaOptions,
            'keluargaOptions' => $keluargaOptions,
            'adminStats' => $adminStats,
        ]);
    }

    /**
     * Catat peristiwa Kelahiran, Kematian, atau Mutasi Penduduk langsung dari panel Data Masyarakat.
     */
    public function storeMutasiDirect(Request $request): RedirectResponse
    {
        $mode = $request->input('mode', 'existing');

        if ($mode === 'kelahiran_baru') {
            $validated = $request->validate([
                'nik' => [
                    'required',
                    'digits:16',
                    function (string $attribute, mixed $value, callable $fail): void {
                        $nik = (string) $value;
                        if ($err = SiakStandards::validateNikStructure($nik)) {
                            $fail($err);

                            return;
                        }
                        if (Warga::where('nik_hash', hash('sha256', $nik))->exists()) {
                            $fail('NIK tersebut sudah terdaftar.');
                        }
                    },
                ],
                'nama_lengkap' => ['required', 'string', 'max:120'],
                'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
                'tempat_lahir' => ['nullable', 'string', 'max:80'],
                'tanggal' => ['required', 'date'],
                'keluarga_id' => ['nullable', 'exists:keluarga,id'],
                'rt_id' => ['nullable', 'exists:wilayah,id'],
                'no_akta_lahir' => ['nullable', 'string', 'max:60'],
                'keterangan' => ['nullable', 'string', 'max:500'],
            ]);

            DB::transaction(function () use ($validated): void {
                $keluarga = ! empty($validated['keluarga_id']) ? Keluarga::find($validated['keluarga_id']) : null;
                $warga = Warga::create([
                    'nik' => $validated['nik'],
                    'nama_lengkap' => $validated['nama_lengkap'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'tempat_lahir' => $validated['tempat_lahir'] ?? null,
                    'tanggal_lahir' => $validated['tanggal'],
                    'keluarga_id' => $keluarga?->id,
                    'rt_id' => ! empty($validated['rt_id']) ? (int) $validated['rt_id'] : $keluarga?->rt_id,
                    'alamat' => $keluarga?->alamat,
                    'status_keluarga' => 'anak',
                    'status_kependudukan' => 'aktif',
                    'status_perkawinan' => 'Belum Kawin',
                    'kewarganegaraan' => 'WNI',
                    'no_akta_lahir' => $validated['no_akta_lahir'] ?? null,
                ]);

                MutasiWarga::create([
                    'warga_id' => $warga->id,
                    'tipe' => 'lahir',
                    'tanggal' => $validated['tanggal'],
                    'keterangan' => ($validated['keterangan'] ?? '') !== '' ? $validated['keterangan'] : 'Kelahiran anak pada keluarga terdaftar',
                    'user_id' => Auth::id(),
                ]);
            });

            return redirect()
                ->route('admin.masyarakat.index', ['tab' => 'kelahiran'])
                ->with('success', 'Data kelahiran & penduduk bayi berhasil dicatat.');
        }

        $validated = $request->validate([
            'warga_id' => ['required', 'exists:warga,id'],
            'tipe' => ['required', Rule::in(['lahir', 'wafat', 'pindah_masuk', 'pindah_keluar'])],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
            'redirect_tab' => ['nullable', 'string'],
        ]);

        MutasiWarga::create([
            'warga_id' => (int) $validated['warga_id'],
            'tipe' => $validated['tipe'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => ($validated['keterangan'] ?? '') !== '' ? $validated['keterangan'] : null,
            'user_id' => Auth::id(),
        ]);

        $targetTab = in_array($validated['redirect_tab'] ?? '', ['kelahiran', 'kematian', 'mutasi'], true)
            ? $validated['redirect_tab']
            : match ($validated['tipe']) {
                'lahir' => 'kelahiran',
                'wafat' => 'kematian',
                default => 'mutasi',
            };

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => $targetTab])
            ->with('success', 'Peristiwa kependudukan berhasil dicatat.');
    }

    /**
     * Audit kualitas & integritas data kependudukan (NIK ganda, KK tanpa kepala, tgl lahir invalid, tanpa RT).
     */
    public function validasi(): View
    {
        $duplicateHashes = Warga::query()
            ->select('nik_hash', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('nik_hash')
            ->having('jumlah', '>', 1)
            ->pluck('nik_hash');

        $duplicateNik = Warga::query()
            ->with('rt')
            ->whereIn('nik_hash', $duplicateHashes)
            ->get();

        $kkTanpaKepala = Keluarga::query()
            ->with(['rt', 'anggota'])
            ->whereDoesntHave('anggota', fn ($q) => $q->where('status_keluarga', 'kepala_keluarga'))
            ->get();

        $tanggalLahirMasaDepan = Warga::query()
            ->with('rt')
            ->whereDate('tanggal_lahir', '>', now()->toDateString())
            ->get();

        $wargaTanpaRt = Warga::query()
            ->whereNull('rt_id')
            ->get();

        $totalIssues = $duplicateNik->count()
            + $kkTanpaKepala->count()
            + $tanggalLahirMasaDepan->count()
            + $wargaTanpaRt->count();

        return view('admin.masyarakat.validasi', [
            'duplicateNik' => $duplicateNik,
            'kkTanpaKepala' => $kkTanpaKepala,
            'tanggalLahirMasaDepan' => $tanggalLahirMasaDepan,
            'wargaTanpaRt' => $wargaTanpaRt,
            'totalIssues' => $totalIssues,
        ]);
    }
}
