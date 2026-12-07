<?php

namespace App\Http\Controllers\Admin;

use App\Exports\WargaExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WargaRequest;
use App\Imports\WargaImport;
use App\Models\Keluarga;
use App\Models\MutasiWarga;
use App\Models\Warga;
use App\Models\Wilayah;
use App\Support\SiakStandards;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WargaController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.masyarakat.index', ['tab' => 'warga']);
    }

    public function create(): View
    {
        return view('admin.masyarakat.warga-form', [
            'rtList' => Wilayah::rt()->with(['parent', 'dusun'])->orderBy('nama')->get(),
            'keluargaList' => Keluarga::with('rt')->orderBy('id')->get(),
        ]);
    }

    public function store(WargaRequest $request): RedirectResponse
    {
        $this->authorize('create', Warga::class);
        $data = $request->validated();

        if ($request->hasFile('foto_ktp')) {
            $data['foto_ktp'] = $request->file('foto_ktp')->store('ktp', 'local');
        }

        Warga::create($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$data['nama_lengkap']} berhasil ditambahkan.");
    }

    public function show(Warga $warga): View
    {
        $this->authorize('view', $warga);
        $warga->load(['rt.parent', 'rt.dusun', 'keluarga', 'mutasi.user']);
        $canViewFullNik = Auth::user()?->can('viewFullNik', $warga) ?? false;

        if ($canViewFullNik) {
            Log::info('Akses detail NIK lengkap warga', [
                'user_id' => Auth::id(),
                'warga_id' => $warga->id,
            ]);

            activity('akses_nik')
                ->performedOn($warga)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip()])
                ->log('Melihat NIK lengkap');
        }

        return view('admin.masyarakat.warga-show', [
            'warga' => $warga,
            'canViewFullNik' => $canViewFullNik,
        ]);
    }

    public function edit(Warga $warga): View
    {
        return view('admin.masyarakat.warga-form', [
            'warga' => $warga,
            'rtList' => Wilayah::rt()->with(['parent', 'dusun'])->orderBy('nama')->get(),
            'keluargaList' => Keluarga::with('rt')->orderBy('id')->get(),
        ]);
    }

    public function update(WargaRequest $request, Warga $warga): RedirectResponse
    {
        $this->authorize('update', $warga);
        $data = $request->validated();

        if ($request->hasFile('foto_ktp')) {
            if ($warga->foto_ktp && Storage::disk('local')->exists($warga->foto_ktp)) {
                Storage::disk('local')->delete($warga->foto_ktp);
            }
            $data['foto_ktp'] = $request->file('foto_ktp')->store('ktp', 'local');
        }

        $warga->update($data);

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$warga->nama_lengkap} berhasil diperbarui.");
    }

    /**
     * Sajikan foto KTP dari disk privat dengan otorisasi Admin/Kades dan pencatatan ActivityLog.
     */
    public function fotoKtp(Warga $warga): BinaryFileResponse
    {
        abort_unless(Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false, 403);
        abort_if(blank($warga->foto_ktp) || ! Storage::disk('local')->exists($warga->foto_ktp), 404);

        activity('akses_nik')
            ->performedOn($warga)
            ->causedBy(Auth::user())
            ->withProperties(['user_id' => Auth::id(), 'ip_address' => request()->ip(), 'resource' => 'foto_ktp'])
            ->log('Melihat berkas foto KTP warga');

        return response()->file(Storage::disk('local')->path($warga->foto_ktp));
    }

    public function destroy(Warga $warga): RedirectResponse
    {
        $this->authorize('delete', $warga);
        $nama = $warga->nama_lengkap;
        $warga->delete();

        return redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Data warga {$nama} berhasil dihapus.");
    }

    /**
     * Catat peristiwa mutasi kependudukan (lahir, wafat, pindah masuk, pindah keluar).
     */
    public function storeMutasi(Request $request, Warga $warga): RedirectResponse
    {
        $validated = $request->validate([
            'tipe' => ['required', 'in:lahir,wafat,pindah_masuk,pindah_keluar'],
            'tanggal' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        MutasiWarga::create([
            'warga_id' => $warga->id,
            'tipe' => $validated['tipe'],
            'tanggal' => $validated['tanggal'],
            'keterangan' => $validated['keterangan'] ?? null,
            'user_id' => Auth::id(),
        ]);

        return back()->with('success', 'Catatan mutasi warga berhasil disimpan.');
    }

    /**
     * Impor data warga secara massal dari berkas Excel (.xlsx/.xls/.csv).
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        $file = $request->file('file');
        WargaImport::assertRequiredHeaders($file);

        $import = new WargaImport;
        Excel::import($import, $file);

        $imported = $import->getImportedCount();
        $rowErrors = $import->getRowErrors();

        $redirect = redirect()
            ->route('admin.masyarakat.index', ['tab' => 'warga'])
            ->with('success', "Impor selesai: {$imported} data warga berhasil ditambahkan.");

        if (! empty($rowErrors)) {
            $redirect->with('warning', count($rowErrors).' baris gagal diimpor dan dilewati.')
                ->with('import_errors', $rowErrors);
        }

        return $redirect;
    }

    /**
     * Ekspor data warga ke Excel dengan NIK tersensor default (full NIK hanya untuk admin/kades bila diminta).
     */
    public function export(Request $request): BinaryFileResponse
    {
        $fullNik = $request->boolean('full_nik') && (Auth::user()?->hasAnyRole(['admin', 'kepala_desa']) ?? false);
        $rtId = $request->filled('rt_id') ? $request->integer('rt_id') : null;
        $status = $request->filled('status') ? $request->string('status')->toString() : null;

        if ($fullNik) {
            Log::info('Export Excel warga dengan NIK lengkap', [
                'user_id' => Auth::id(),
                'rt_id' => $rtId,
                'status' => $status,
            ]);

            activity('akses_nik')
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'rt_id' => $rtId, 'status' => $status])
                ->log('Ekspor Excel warga dengan NIK lengkap');
        }

        $filename = $fullNik ? 'data-warga-lengkap.xlsx' : 'data-warga-masked.xlsx';

        return Excel::download(new WargaExport($fullNik, $rtId, $status), $filename);
    }

    /**
     * Lookup otomatis berdasarkan 16-digit NIK untuk mengisi awal form Warga, Aparatur, dan Pengguna (tetap dapat diedit).
     */
    public function lookupNik(Request $request): JsonResponse
    {
        $nik = preg_replace('/\D/', '', (string) $request->query('nik', ''));
        if (strlen($nik) !== 16) {
            return response()->json(['found' => false, 'siak_valid' => false]);
        }

        $siakInfo = SiakStandards::parseNikInfo($nik);
        $siakBirthDate = null;
        if ($siakInfo['valid'] && filled($siakInfo['tanggal_hint'])) {
            try {
                $siakBirthDate = Carbon::createFromFormat('d/m/Y', (string) $siakInfo['tanggal_hint'])?->format('Y-m-d');
            } catch (\Throwable) {
                $siakBirthDate = null;
            }
        }

        $warga = Warga::query()
            ->with(['user:id,email'])
            ->where('nik_hash', hash('sha256', $nik))
            ->first();

        if (! $warga) {
            return response()->json([
                'found' => false,
                'siak_valid' => $siakInfo['valid'],
                'kode_wilayah' => $siakInfo['kode_wilayah'],
                'jenis_kelamin' => $siakInfo['jenis_kelamin'],
                'tanggal_lahir' => $siakBirthDate,
            ]);
        }

        return response()->json([
            'found' => true,
            'siak_valid' => $siakInfo['valid'],
            'warga_id' => $warga->id,
            'nama_lengkap' => $warga->nama_lengkap,
            'jenis_kelamin' => $warga->jenis_kelamin,
            'tanggal_lahir' => $warga->tanggal_lahir?->format('Y-m-d') ?? $siakBirthDate,
            'tempat_lahir' => $warga->tempat_lahir,
            'agama' => $warga->agama,
            'pendidikan' => $warga->pendidikan,
            'pekerjaan' => $warga->pekerjaan,
            'status_perkawinan' => $warga->status_perkawinan,
            'status_keluarga' => $warga->status_keluarga,
            'status_kependudukan' => $warga->status_kependudukan,
            'golongan_darah' => $warga->golongan_darah,
            'kewarganegaraan' => $warga->kewarganegaraan,
            'no_akta_lahir' => $warga->no_akta_lahir,
            'no_akta_nikah' => $warga->no_akta_nikah,
            'disabilitas' => $warga->disabilitas,
            'rt_id' => $warga->rt_id,
            'keluarga_id' => $warga->keluarga_id,
            'no_hp' => $warga->no_hp,
            'alamat' => $warga->alamat,
            'email' => $warga->user?->email,
        ]);
    }

    /**
     * Pratinjau & cetak KTP Elektronik + Formulir Biodata Penduduk (F-1.01) sesuai format Dukcapil RI.
     */
    public function preview(Request $request, Warga $warga): View|Response
    {
        $warga->load(['rt.parent', 'rt.dusun', 'keluarga']);
        $canViewFullNik = Auth::user()?->hasRole('admin') ?? false;

        if ($canViewFullNik) {
            activity('akses_nik')
                ->performedOn($warga)
                ->causedBy(Auth::user())
                ->withProperties(['user_id' => Auth::id(), 'source' => 'cetak_ktp_biodata'])
                ->log('Membuka pratinjau cetak KTP / Biodata F-1.01');
        }

        $identitas = [
            'nama_desa' => pengaturan('nama_desa', 'Desa Contoh'),
            'kecamatan' => pengaturan('kecamatan', '-'),
            'kabupaten' => pengaturan('kabupaten', '-'),
            'provinsi' => pengaturan('provinsi', '-'),
            'kode_pos' => pengaturan('kode_pos', '-'),
        ];

        $logoBase64 = null;
        $logoPath = pengaturan('logo');
        if ($logoPath && Storage::disk('public')->exists($logoPath)) {
            $raw = Storage::disk('public')->get($logoPath);
            $mime = Storage::disk('public')->mimeType($logoPath) ?: 'image/png';
            $logoBase64 = 'data:'.$mime.';base64,'.base64_encode($raw);
        }

        $viewData = [
            'warga' => $warga,
            'canViewFullNik' => $canViewFullNik,
            'identitas' => $identitas,
            'logoBase64' => $logoBase64,
        ];

        if ($request->query('format') === 'pdf') {
            $pdf = Pdf::loadView('pdf.ktp-biodata', $viewData)->setPaper('a4', 'portrait');

            return $pdf->stream('ktp-biodata-'.$warga->id.'.pdf');
        }

        return view('admin.masyarakat.warga-preview', $viewData);
    }
}
