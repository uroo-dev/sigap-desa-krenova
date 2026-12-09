<?php

namespace Tests\Feature\Rt;

use App\Enums\SuratStatus;
use App\Models\Notifikasi;
use App\Models\Surat;
use App\Models\SuratVerifikasi;
use App\Models\User;
use Database\Seeders\KadesTestSeeder;
use Database\Seeders\RtTestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RtSuratTest extends TestCase
{
    use RefreshDatabase;

    private User $rt1;

    private User $kades;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->seed(KadesTestSeeder::class);
        $this->seed(RtTestSeeder::class);
        $this->rt1 = User::where('email', 'rt1@sigap.test')->firstOrFail();
        $this->kades = User::where('email', 'kades@sigap.test')->firstOrFail();
    }

    public function test_rt_can_approve_and_reject_surat_in_own_rt_with_notifications(): void
    {
        $suratList = Surat::where('rt_id', $this->rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->orderBy('id')
            ->get();

        $this->assertGreaterThanOrEqual(2, $suratList->count());

        $this->actingAs($this->rt1)
            ->get(route('rt.surat.index'))
            ->assertOk()
            ->assertSee('Menunggu');

        Cache::put('rt_sidebar_counts_'.$this->rt1->id, ['surat' => 5], 60);

        $suratApprove = $suratList[0];
        $this->actingAs($this->rt1)
            ->post(route('rt.surat.approve', $suratApprove), [
                'catatan_rt' => 'Benar warga domisili tetap RT 01, disetujui untuk langsung terbit.',
            ])
            ->assertRedirect(route('rt.surat.show', $suratApprove));

        $suratApprove->refresh();
        $this->assertSame(SuratStatus::DITERBITKAN, $suratApprove->status);
        $this->assertNotNull($suratApprove->nomor_surat);
        $this->assertNotNull($suratApprove->file_pdf);
        Storage::disk('public')->assertExists($suratApprove->file_pdf);
        $this->assertTrue(SuratVerifikasi::where('surat_id', $suratApprove->id)->exists());
        $this->assertTrue(Notifikasi::where('user_id', $suratApprove->user_id)->where('judul', 'Surat Resmi Telah Diterbitkan')->exists());
        $this->assertFalse(Notifikasi::where('user_id', $this->kades->id)->where('judul', 'Surat Menunggu Persetujuan Kades')->exists());
        $this->assertNull(Cache::get('rt_sidebar_counts_'.$this->rt1->id));

        $suratReject = $suratList[1];
        $this->actingAs($this->rt1)
            ->post(route('rt.surat.reject', $suratReject), [
                'catatan_rt' => 'Dokumen pendukung KK belum sesuai dengan alamat domisili saat ini.',
            ])
            ->assertRedirect(route('rt.surat.show', $suratReject));

        $this->assertSame(SuratStatus::DITOLAK_RT, $suratReject->fresh()->status);
        $this->assertTrue(Notifikasi::where('user_id', $suratReject->user_id)->where('judul', 'Pengajuan Surat Ditolak Ketua RT')->exists());
    }

    public function test_rt_cannot_access_or_process_other_rt_surat_and_guards_status(): void
    {
        $rt2Surat = Surat::where('rt_id', '!=', $this->rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->firstOrFail();

        $this->actingAs($this->rt1)->get(route('rt.surat.show', $rt2Surat))->assertNotFound();
        $this->actingAs($this->rt1)->get(route('rt.surat.preview', $rt2Surat))->assertNotFound();
        $this->actingAs($this->rt1)->get(route('rt.surat.berkas', ['surat' => $rt2Surat, 'index' => 0]))->assertNotFound();
        $this->actingAs($this->rt1)->post(route('rt.surat.approve', $rt2Surat))->assertNotFound();
        $this->actingAs($this->rt1)->post(route('rt.surat.reject', $rt2Surat), [
            'catatan_rt' => 'Percobaan lintas RT wajib 404.',
        ])->assertNotFound();

        $ownSurat = Surat::where('rt_id', $this->rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->firstOrFail();

        $this->actingAs($this->rt1)
            ->get(route('rt.surat.show', $ownSurat))
            ->assertOk()
            ->assertSee('Keputusan Pengantar RT')
            ->assertSee('Pratinjau Dokumen PDF')
            ->assertSee('Setujui');

        $this->actingAs($this->rt1)
            ->get(route('rt.surat.preview', $ownSurat))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($this->rt1)
            ->post(route('rt.surat.reject', $ownSurat), ['catatan_rt' => 'Pendek'])
            ->assertSessionHasErrors('catatan_rt');
    }

    public function test_rt_surat_tabs_and_double_approve_guard(): void
    {
        foreach (['menunggu', 'disetujui', 'ditolak', 'semua'] as $tab) {
            $this->actingAs($this->rt1)
                ->get(route('rt.surat.index', ['tab' => $tab]))
                ->assertOk();
        }

        $surat = Surat::where('rt_id', $this->rt1->rt_id)
            ->where('status', SuratStatus::DIAJUKAN->value)
            ->firstOrFail();

        $this->actingAs($this->rt1)->post(route('rt.surat.approve', $surat));
        $this->actingAs($this->rt1)
            ->post(route('rt.surat.approve', $surat))
            ->assertSessionHas('error');
    }
}
