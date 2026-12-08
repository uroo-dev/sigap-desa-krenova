<?php

namespace App\Http\Controllers\Rt;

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
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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
            'jenisList' => JenisSurat::query()->orderBy('nama')->get(),
        ]);
    }

    public function show(Surat $surat): View
    {
        $this->ensureOwnedByCurrentRt($surat->rt_id);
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
        $this->ensureOwnedByCurrentRt($surat->rt_id);
        $this->authorize('view', $surat);

        return $this->suratService->renderPreview($surat);
    }

    public function berkas(Request $request, Surat $surat, int $index): StreamedResponse
    {
        $this->ensureOwnedByCurrentRt($surat->rt_id);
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
        $this->ensureOwnedByCurrentRt($surat->rt_id);
        $this->authorize('view', $surat);

        if ($surat->status !== SuratStatus::DIAJUKAN) {
            return back()->with('error', 'Hanya permohonan surat berstatus Diajukan yang dapat disetujui pengantar RT.');
        }

        $validated = $request->validate([
            'catatan_rt' => ['nullable', 'string', 'max:1000'],
        ]);

        $catatan = filled($validated['catatan_rt'] ?? null)
            ? $validated['catatan_rt']
            : 'Disetujui dan diberi pengantar Ketua RT.';

        $surat->update([
            'status' => SuratStatus::MENUNGGU_KADES,
            'catatan_rt' => $catatan,
        ]);

        activity('rt_surat')
            ->performedOn($surat)
            ->causedBy(Auth::user())
            ->withProperties(['surat_id' => $surat->id, 'jenis' => $surat->jenis?->nama])
            ->log("RT menyetujui pengantar surat #{$surat->id} ({$surat->jenis?->nama}).");

        $this->notifyWargaPemohon(
            $surat,
            'Pengantar Surat Disetujui RT',
            "Pengajuan {$surat->jenis?->nama} Anda telah disetujui Ketua RT dan diteruskan ke Kepala Desa.",
            'success'
        );

        $this->notifyKepalaDesa(
            'Surat Menunggu Persetujuan Kades',
            "Ketua RT menyetujui pengantar surat #{$surat->id} ({$surat->jenis?->nama}) untuk diputuskan Kepala Desa.",
            'info',
            route('kades.surat.show', $surat)
        );

        $waSent = false;
        $waAttachmentSent = false;
        $waWarning = null;
        if ($this->whatsappService->shouldSendOnRtApprove() && $this->whatsappService->isConfigured()) {
            $freshSurat = $surat->fresh(['jenis', 'rt', 'user.warga']);
            $pemohonPhone = $freshSurat->user?->no_hp ?: $freshSurat->user?->warga?->no_hp;

            if (filled($pemohonPhone)) {
                try {
                    $pdfBytes = $this->whatsappService->shouldSendAttachment()
                        ? $this->suratService->renderPdfBytes($freshSurat)
                        : null;
                    $waRes = $this->whatsappService->sendSuratPengantarRtPdf(
                        (string) $pemohonPhone,
                        (string) ($freshSurat->user?->name ?? 'Warga'),
                        $freshSurat,
                        $pdfBytes,
                        route('surat.layanan.show', $freshSurat),
                        route('surat.layanan.pdf', ['surat' => $freshSurat, 'download' => 1])
                    );
                    $waSent = (bool) ($waRes['success'] ?? false);
                    $waAttachmentSent = $waSent && ($waRes['attachment_sent'] ?? false);
                    if (! $waSent || filled($waRes['warning'] ?? null)) {
                        $waWarning = $waRes['warning'] ?? $waRes['error'] ?? null;
                    }
                } catch (Throwable $e) {
                    Log::warning('Gagal mengirim notifikasi surat via WhatsApp saat RT approve: '.$e->getMessage(), [
                        'surat_id' => $surat->id,
                    ]);
                    $waWarning = $e->getMessage();
                }
            }
        }

        $this->clearRtSidebarCache();

        $flashMessage = $waAttachmentSent
            ? 'Pengantar surat disetujui, file PDF berhasil dikirim ke WhatsApp pemohon dan diteruskan ke Kepala Desa.'
            : ($waSent
                ? 'Pengantar surat disetujui, notifikasi & tautan unduh surat dikirim ke WhatsApp pemohon dan diteruskan ke Kepala Desa.'
                : 'Pengantar surat disetujui dan diteruskan ke Kepala Desa.');

        if ($waWarning) {
            $flashMessage .= " (Catatan WA: {$waWarning})";
        }

        return redirect()
            ->route('rt.surat.show', $surat)
            ->with('success', $flashMessage);
    }

    public function reject(Request $request, Surat $surat): RedirectResponse
    {
        $this->ensureOwnedByCurrentRt($surat->rt_id);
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
