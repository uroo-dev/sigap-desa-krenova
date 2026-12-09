<?php

namespace App\Http\Controllers\Rt;

use App\Enums\AlurPersetujuanSurat;
use App\Enums\SuratStatus;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Rt\Concerns\InteractsWithRtScope;
use App\Models\JenisSurat;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Services\SuratService;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SuratRtController extends Controller
{
    use InteractsWithRtScope;

    public function __construct(
        private readonly SuratService $suratService,
        private readonly WhatsAppService $whatsappService,
    ) {}

    public function index(Request $request): View
    {
        $rtId = $this->currentRtId();
        $activeTab = (string) $request->query('tab', 'menunggu');

        $query = Surat::query()
            ->with(['jenis', 'user.warga'])
            ->where('rt_id', $rtId)
            ->whereHas('jenis', fn ($jq) => $jq->where('alur_persetujuan', AlurPersetujuanSurat::RT->value))
            ->when($request->filled('jenis_surat_id'), fn ($q) => $q->where('jenis_surat_id', $request->integer('jenis_surat_id')))
            ->when($request->filled('tanggal_dari'), fn ($q) => $q->whereDate('created_at', '>=', $request->string('tanggal_dari')->toString()))
            ->when($request->filled('tanggal_sampai'), fn ($q) => $q->whereDate('created_at', '<=', $request->string('tanggal_sampai')->toString()));

        match ($activeTab) {
            'menunggu' => $query->where('status', SuratStatus::DIAJUKAN->value),
            'disetujui' => $query->whereIn('status', [
                SuratStatus::DIVERIFIKASI_RT->value,
                SuratStatus::MENUNGGU_KADES->value,
                SuratStatus::DISETUJUI_KADES->value,
                SuratStatus::DITERBITKAN->value,
            ]),
            'ditolak' => $query->whereIn('status', [
                SuratStatus::DITOLAK_RT->value,
                SuratStatus::DITOLAK_KADES->value,
            ]),
            default => null,
        };

        return view('rt.surat.index', [
            'surat' => $query->latest()->paginate(15)->withQueryString(),
            'activeTab' => $activeTab,
            'jenisList' => JenisSurat::query()
                ->where('alur_persetujuan', AlurPersetujuanSurat::RT->value)
                ->orderBy('nama')
                ->get(),
        ]);
    }

    public function show(Surat $surat): View
    {
        $this->ensureRtHandlesSurat($surat);
        $this->authorize('view', $surat);

        $surat->load(['jenis', 'user.warga', 'rt']);

        $logs = Activity::query()
            ->where('subject_type', Surat::class)
            ->where('subject_id', $surat->id)
            ->with('causer')
            ->latest()
            ->get();

        return view('rt.surat.show', [
            'surat' => $surat,
            'logs' => $logs,
        ]);
    }

    public function preview(Surat $surat): Response
    {
        $this->ensureRtHandlesSurat($surat);
        $this->authorize('view', $surat);

        return $this->suratService->renderPreview($surat);
    }

    public function berkas(Request $request, Surat $surat, int $index): StreamedResponse
    {
        $this->ensureRtHandlesSurat($surat);
        $this->authorize('view', $surat);

        $berkasList = is_array($surat->data_isian['_berkas'] ?? null) ? $surat->data_isian['_berkas'] : [];
        $item = $berkasList[$index] ?? null;

        abort_if(
            ! is_array($item) || blank($item['path'] ?? null) || ! Storage::disk('local')->exists((string) $item['path']),
            404,
            'Berkas persyaratan tidak ditemukan.'
        );

        if ($request->boolean('inline')) {
            return Storage::disk('local')->response((string) $item['path']);
        }

        $filename = (string) ($item['original_name'] ?? basename((string) $item['path']));

        return Storage::disk('local')->download((string) $item['path'], $filename);
    }

    public function approve(Request $request, Surat $surat): RedirectResponse
    {
        $this->ensureRtHandlesSurat($surat);
        $this->authorize('view', $surat);

        if ($surat->status !== SuratStatus::DIAJUKAN) {
            return back()->with('error', 'Hanya permohonan surat berstatus Diajukan yang dapat disetujui RT.');
        }

        $validated = $request->validate([
            'catatan_rt' => ['nullable', 'string', 'max:1000'],
        ]);

        $catatan = filled($validated['catatan_rt'] ?? null)
            ? $validated['catatan_rt']
            : 'Disetujui Ketua RT dan diterbitkan otomatis.';

        $surat = $this->suratService->terbitkanSurat($surat, [
            'catatan_rt' => $catatan,
        ]);

        activity('rt_surat')
            ->performedOn($surat)
            ->causedBy(Auth::user())
            ->withProperties([
                'surat_id' => $surat->id,
                'jenis' => $surat->jenis?->nama,
                'nomor_surat' => $surat->nomor_surat,
                'file_pdf' => $surat->file_pdf,
            ])
            ->log("RT menyetujui dan menerbitkan otomatis surat #{$surat->id} ({$surat->nomor_surat}).");

        $this->notifyWargaPemohon(
            $surat,
            'Surat Resmi Telah Diterbitkan',
            "Pengajuan {$surat->jenis?->nama} Anda telah disetujui Ketua RT dan langsung diterbitkan resmi ({$surat->nomor_surat}) dengan QR Verifikasi. Unduh di menu Layanan Surat.",
            'success'
        );

        $waResult = ($this->whatsappService->shouldSendOnRtApprove() || $this->whatsappService->shouldSendOnKadesTerbit())
            ? $this->suratService->kirimWhatsAppTerbitkan($surat, $this->whatsappService)
            : ['sent' => false, 'attachment_sent' => false, 'warning' => null];

        $this->clearRtSidebarCache();

        $flashMessage = $waResult['attachment_sent']
            ? "Surat disetujui RT dan langsung diterbitkan ({$surat->nomor_surat}). File PDF resmi berhasil dikirim ke WhatsApp pemohon."
            : ($waResult['sent']
                ? "Surat disetujui RT dan langsung diterbitkan ({$surat->nomor_surat}). Notifikasi & tautan unduh PDF dikirim ke WhatsApp pemohon."
                : "Surat disetujui RT dan langsung diterbitkan resmi ({$surat->nomor_surat}) beserta QR Verifikasi.");

        if ($waResult['warning']) {
            $flashMessage .= " (Catatan WA: {$waResult['warning']})";
        }

        return redirect()
            ->route('rt.surat.show', $surat)
            ->with('success', $flashMessage);
    }

    public function reject(Request $request, Surat $surat): RedirectResponse
    {
        $this->ensureRtHandlesSurat($surat);
        $this->authorize('view', $surat);

        if ($surat->status !== SuratStatus::DIAJUKAN) {
            return back()->with('error', 'Surat ini tidak dalam status pengajuan awal ke RT.');
        }

        $validated = $request->validate([
            'catatan_rt' => ['required', 'string', 'min:20', 'max:2000'],
        ], [
            'catatan_rt.required' => 'Alasan penolakan pengantar surat wajib diisi.',
            'catatan_rt.min' => 'Alasan penolakan minimal 20 karakter.',
        ]);

        $surat->update([
            'status' => SuratStatus::DITOLAK_RT,
            'catatan_rt' => $validated['catatan_rt'],
        ]);

        activity('rt_surat')
            ->performedOn($surat)
            ->causedBy(Auth::user())
            ->withProperties(['surat_id' => $surat->id])
            ->log("RT menolak pengantar surat #{$surat->id}.");

        $this->notifyWargaPemohon(
            $surat,
            'Pengajuan Surat Ditolak Ketua RT',
            "Pengajuan {$surat->jenis?->nama} ditolak Ketua RT: {$validated['catatan_rt']}",
            'danger'
        );

        $this->clearRtSidebarCache();

        return redirect()
            ->route('rt.surat.show', $surat)
            ->with('info', 'Pengajuan surat ditolak dengan catatan untuk pemohon.');
    }

    private function ensureRtHandlesSurat(Surat $surat): void
    {
        $this->ensureOwnedByCurrentRt($surat->rt_id);
        $surat->loadMissing('jenis');

        abort_if(
            $surat->jenis?->requiresKadesApproval() ?? false,
            403,
            'Jenis surat ini diproses langsung oleh Kepala Desa tanpa melalui Ketua RT.'
        );
    }

    private function notifyWargaPemohon(Surat $surat, string $judul, string $pesan, string $tipe): void
    {
        if (! $surat->user_id) {
            return;
        }

        Notifikasi::create([
            'user_id' => $surat->user_id,
            'judul' => $judul,
            'pesan' => $pesan,
            'tipe' => $tipe,
            'url' => route('surat.layanan.show', $surat),
        ]);
    }
}
