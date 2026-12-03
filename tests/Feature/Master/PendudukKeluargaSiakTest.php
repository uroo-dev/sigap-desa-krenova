<?php

namespace Tests\Feature\Master;

use App\Enums\RoleName;
use App\Exports\KeluargaExport;
use App\Exports\WargaExport;
use App\Imports\WargaImport;
use App\Livewire\Admin\KeluargaTable;
use App\Livewire\Admin\WargaTable;
use App\Models\Keluarga;
use App\Models\User;
use App\Models\Warga;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class PendudukKeluargaSiakTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Wilayah $rt;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->admin = User::where('email', 'admin@sigap.test')->firstOrFail();

        $desa = Wilayah::create(['tipe' => 'desa', 'nama' => 'Desa Sukamaju', 'kode' => 'DESA-01']);
        $dusun = Wilayah::create(['parent_id' => $desa->id, 'tipe' => 'dusun', 'nama' => 'Dusun Krajan', 'kode' => 'DSN-01']);
        $rw = Wilayah::create(['parent_id' => $dusun->id, 'dusun_id' => $dusun->id, 'tipe' => 'rw', 'nama' => 'RW 01', 'kode' => 'RW-01']);
        $this->rt = Wilayah::create(['parent_id' => $rw->id, 'dusun_id' => $dusun->id, 'tipe' => 'rt', 'nama' => 'RT 01', 'kode' => 'RT-01']);
    }

    public function test_admin_can_create_siak_warga_with_private_foto_ktp_and_soft_delete(): void
    {
        Storage::fake('local');

        $kk = Keluarga::create([
            'no_kk' => '3301010101100001',
            'rt_id' => $this->rt->id,
            'alamat' => 'Jl. Kenanga No. 5',
            'tanggal_terbit_kk' => '2024-02-15',
            'status_kk' => 'aktif',
            'kode_klasifikasi' => 'KK-001',
        ]);

        $response = $this->actingAs($this->admin)->post(route('admin.masyarakat.warga.store'), [
            'nik' => '3301011205920001',
            'nama_lengkap' => 'Slamet Widodo',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1992-05-12',
            'tempat_lahir' => 'Cilacap',
            'agama' => 'Islam',
            'pendidikan' => 'D4/S1',
            'pekerjaan' => 'Petani',
            'status_perkawinan' => 'Kawin',
            'status_keluarga' => 'kepala_keluarga',
            'status_kependudukan' => 'aktif',
            'golongan_darah' => 'O',
            'kewarganegaraan' => 'WNI',
            'no_akta_lahir' => 'AL-3301-1992-01',
            'no_akta_nikah' => 'AN-3301-2018-09',
            'disabilitas' => 'Tidak Ada',
            'rt_id' => $this->rt->id,
            'keluarga_id' => $kk->id,
            'no_hp' => '081234567890',
            'alamat' => 'Jl. Kenanga No. 5',
            'foto_ktp' => UploadedFile::fake()->image('ktp-slamet.jpg', 600, 400),
        ]);

        $response->assertRedirect(route('admin.masyarakat.index', ['tab' => 'warga']));

        $warga = Warga::where('nik_hash', hash('sha256', '3301011205920001'))->firstOrFail();
        $this->assertSame('D4/S1', $warga->pendidikan);
        $this->assertSame('O', $warga->golongan_darah);
        $this->assertSame($warga->id, $kk->fresh()->kepala_warga_id);
        $this->assertNotNull($warga->foto_ktp);
        Storage::disk('local')->assertExists($warga->foto_ktp);

        // Hanya Admin/Kades yang dapat membuka foto KTP privat dan aksesnya tercatat
        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.warga.ktp', $warga))
            ->assertOk();

        $this->assertTrue(
            Activity::where('log_name', 'akses_nik')
                ->where('subject_id', $warga->id)
                ->exists()
        );

        $masyarakat = User::factory()->create();
        $masyarakat->assignRole(RoleName::MASYARAKAT->value);
        $this->actingAs($masyarakat)
            ->get(route('admin.masyarakat.warga.ktp', $warga))
            ->assertForbidden();

        // SoftDeletes aktif pada Warga
        $this->actingAs($this->admin)
            ->delete(route('admin.masyarakat.warga.destroy', $warga))
            ->assertRedirect();

        $this->assertSoftDeleted('warga', ['id' => $warga->id]);
    }

    public function test_siak_nik_validation_rejects_invalid_structure_and_duplicate_kepala_keluarga(): void
    {
        $kk = Keluarga::create([
            'no_kk' => '3301010101100002',
            'rt_id' => $this->rt->id,
        ]);

        Warga::create([
            'keluarga_id' => $kk->id,
            'rt_id' => $this->rt->id,
            'nik' => '3301010101900001',
            'nama_lengkap' => 'Kepala Pertama',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1990-01-01',
            'status_keluarga' => 'kepala_keluarga',
        ]);

        // Struktur NIK tidak valid (kode wilayah 000000 dan tanggal 99)
        Livewire::actingAs($this->admin)
            ->test(WargaTable::class)
            ->call('openCreateModal')
            ->set('nik', '0000009913900000')
            ->set('nama_lengkap', 'Uji Invalid')
            ->set('jenis_kelamin', 'L')
            ->set('tanggal_lahir', '1990-01-01')
            ->call('save')
            ->assertHasErrors('nik');

        // Menambah kepala_keluarga kedua pada KK yang sama harus ditolak
        Livewire::actingAs($this->admin)
            ->test(WargaTable::class)
            ->call('openCreateModal')
            ->set('nik', '3301014202910002')
            ->set('nama_lengkap', 'Kepala Ganda')
            ->set('jenis_kelamin', 'P')
            ->set('tanggal_lahir', '1991-02-02')
            ->set('keluarga_id', (string) $kk->id)
            ->set('status_keluarga', 'kepala_keluarga')
            ->call('save')
            ->assertHasErrors('status_keluarga');

        // Sebagai istri pada KK yang sama diperbolehkan
        Livewire::actingAs($this->admin)
            ->test(WargaTable::class)
            ->call('openCreateModal')
            ->set('nik', '3301014202910002')
            ->set('nama_lengkap', 'Siti Aminah')
            ->set('jenis_kelamin', 'P')
            ->set('tanggal_lahir', '1991-02-02')
            ->set('keluarga_id', (string) $kk->id)
            ->set('status_keluarga', 'istri')
            ->set('status_kependudukan', 'hilang')
            ->call('save')
            ->assertDispatched('sigap-toast', type: 'success');

        $this->assertDatabaseHas('warga', [
            'nama_lengkap' => 'Siti Aminah',
            'status_keluarga' => 'istri',
            'status_kependudukan' => 'hilang',
        ]);
    }

    public function test_keluarga_detail_logs_akses_kk_and_exports_mask_by_default(): void
    {
        $kk = Keluarga::create([
            'no_kk' => '3301010101100099',
            'rt_id' => $this->rt->id,
            'alamat' => '=DANGEROUS()',
            'tanggal_terbit_kk' => '2025-01-10',
            'status_kk' => 'gabung',
            'kode_klasifikasi' => 'ARS-99',
        ]);

        Livewire::actingAs($this->admin)
            ->test(KeluargaTable::class)
            ->call('openDetailModal', $kk->id);

        $this->assertTrue(
            Activity::where('log_name', 'akses_kk')
                ->where('subject_id', $kk->id)
                ->exists()
        );

        $this->actingAs($this->admin)
            ->get(route('admin.masyarakat.keluarga.show', $kk))
            ->assertOk()
            ->assertSee('3301010101100099')
            ->assertSee('Gabung');

        $warga = Warga::create([
            'keluarga_id' => $kk->id,
            'rt_id' => $this->rt->id,
            'nik' => '3301010505880003',
            'nama_lengkap' => '=FORMULA_TEST',
            'jenis_kelamin' => 'L',
            'tanggal_lahir' => '1988-05-05',
            'status_keluarga' => 'kepala_keluarga',
        ]);

        $wargaRow = (new WargaExport(false))->map($warga);
        $this->assertSame($warga->masked_nik, $wargaRow[1]);
        $this->assertSame("'=FORMULA_TEST", $wargaRow[3]);

        $kkRow = (new KeluargaExport(false))->map($kk->fresh(['rt', 'kepalaKeluarga', 'anggota']));
        $this->assertSame($kk->masked_no_kk, $kkRow[1]);
        $this->assertSame("'=DANGEROUS()", $kkRow[6]);
    }

    public function test_warga_import_rejects_duplicate_kepala_keluarga_in_same_kk(): void
    {
        $import = new WargaImport;

        $rows = [
            2 => $import->prepareForValidation([
                'nik' => '3301010101850001',
                'nama_lengkap' => 'Budi Satu',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1985-01-01',
                'rt' => 'RT 01',
                'nama_keluarga' => 'KK Budi',
                'no_kk' => '3301010101859001',
                'status_keluarga' => 'kepala_keluarga',
            ], 2),
            3 => $import->prepareForValidation([
                'nik' => '3301010202860002',
                'nama_lengkap' => 'Budi Dua',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1986-02-02',
                'rt' => 'RT 01',
                'nama_keluarga' => 'KK Budi',
                'no_kk' => '3301010101859001',
                'status_keluarga' => 'kepala_keluarga',
            ], 3),
        ];

        $rules = collect($import->rules())->mapWithKeys(fn ($r, $k) => ["*.{$k}" => $r])->all();
        $validator = Validator::make($rows, $rules);
        $import->withValidator($validator);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('3.status_keluarga', $validator->errors()->toArray());
    }
}
