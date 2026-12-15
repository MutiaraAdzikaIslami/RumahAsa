<?php

namespace Tests\Feature;

use App\Models\KomponenPenilaian;
use App\Models\OpsiKondisi;
use App\Models\PenerimaBantuan;
use App\Models\Role;
use App\Models\RumahWarga;
use App\Models\SurveiKelayakan;
use App\Models\SurveiKomponen;
use App\Models\TemplateTahapRenovasi;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KomponenPenilaianSeeder;
use Database\Seeders\OpsiKondisiSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\TemplateTahapRenovasiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class TemplateJadwalRenovasiTest extends TestCase
{
    use RefreshDatabase;

    private Wilayah $kabupaten;

    private Wilayah $kelurahan;

    private User $admin;

    private User $surveyor;

    private User $verifikator;

    private User $pimpinan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(KomponenPenilaianSeeder::class);
        $this->seed(OpsiKondisiSeeder::class);
        $this->seed(TemplateTahapRenovasiSeeder::class);

        $this->kabupaten = Wilayah::create([
            'kode'    => '35.78',
            'nama'    => 'Kota Surabaya',
            'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA,
            'is_aktif'=> true,
        ]);
        $this->kabupaten->update(['path' => '/'.$this->kabupaten->id]);

        $this->kelurahan = Wilayah::create([
            'kode'      => '35.78.03.1003',
            'nama'      => 'Kedung Baruk',
            'tingkat'   => Wilayah::TINGKAT_KELURAHAN,
            'parent_id' => $this->kabupaten->id,
            'is_aktif'  => true,
        ]);
        $this->kelurahan->update(['path' => $this->kabupaten->path.'/'.$this->kelurahan->id]);

        $this->admin = $this->buatUser('admin');
        $this->surveyor = $this->buatUser('surveyor', $this->kabupaten->id);
        $this->verifikator = $this->buatUser('verifikator');
        $this->pimpinan = $this->buatUser('pimpinan');
    }

    private function buatUser(string $roleKode, ?int $wilayahId = null): User
    {
        $role = Role::where('kode', $roleKode)->firstOrFail();

        return User::factory()->create([
            'role_id'              => $role->id,
            'wilayah_id'           => $wilayahId,
            'must_change_password' => false,
            'is_aktif'             => true,
        ]);
    }

    private function buatRumahDenganSurvei(array $komponenRusakKode): RumahWarga
    {
        $nik = '357803'.str_pad((string) rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
        $rumah = RumahWarga::create([
            'kode_registrasi'        => 'RUMAH-2027-'.uniqid(),
            'nama_kepala_keluarga'   => 'Warga Template '.uniqid(),
            'nik_enc'                => Crypt::encryptString($nik),
            'nik_hash'               => hash_hmac('sha256', $nik, 'test'),
            'alamat'                 => 'Jl. Renovasi No. 12',
            'wilayah_id'             => $this->kelurahan->id,
            'surveyor_id'            => $this->surveyor->id,
            'status'                 => RumahWarga::STATUS_DALAM_RENOVASI,
            'jadwal_progres_mulai'   => '2027-01-01',
            'jadwal_progres_selesai' => '2027-02-28',
        ]);

        $survei = SurveiKelayakan::create([
            'rumah_id'       => $rumah->id,
            'surveyor_id'    => $this->surveyor->id,
            'tanggal_survei' => '2026-12-20',
            'dikirim_at'     => now(),
        ]);

        foreach (KomponenPenilaian::orderBy('urutan')->get() as $komp) {
            $isRusak = in_array($komp->kode, $komponenRusakKode, true);
            $opsi = $isRusak
                ? OpsiKondisi::where('komponen_id', $komp->id)->where('urutan', '>', 1)->first()
                : OpsiKondisi::where('komponen_id', $komp->id)->where('urutan', 1)->first();

            SurveiKomponen::create([
                'survei_id'       => $survei->id,
                'komponen_id'     => $komp->id,
                'opsi_kondisi_id' => $opsi->id,
            ]);
        }

        PenerimaBantuan::create([
            'rumah_id'        => $rumah->id,
            'tanggal_bantuan' => '2027-01-01',
            'jenis_bantuan'   => 'BSPS',
            'sumber_program'  => 'APBN',
            'nominal'         => 20000000,
            'nomor_sk'        => 'SK/TPL/'.uniqid(),
            'status_bantuan'  => 'Disalurkan',
        ]);

        return $rumah;
    }

    public function test_jadwal_estimasi_wajib_tanpa_target_persentase_dan_combobox_target_tahap_kustom(): void
    {
        // Form Admin tidak lagi punya target_progres_persentase dan punya Combobox + Lainnya
        $this->actingAs($this->admin)
            ->get(route('rumah.create'))
            ->assertOk()
            ->assertDontSee('name="target_progres_persentase"', false)
            ->assertSee('name="target_progres_tahap"', false)
            ->assertSee('value="__lainnya__"', false);

        // Tanpa tanggal mulai & selesai -> ditolak (wajib!)
        $this->actingAs($this->admin)
            ->post(route('rumah.store'), [
                'nama_kepala_keluarga' => 'Warga Tanpa Jadwal',
                'nik'                  => '3578030000001111',
                'no_kk'                => '3578030000002222',
                'alamat'               => 'Jl. Wajib Jadwal No. 1',
                'wilayah_id'           => $this->kelurahan->id,
                'surveyor_id'          => $this->surveyor->id,
                'action'               => 'save',
            ])
            ->assertSessionHasErrors(['jadwal_progres_mulai', 'jadwal_progres_selesai']);

        // Rentang jadwal terlalu singkat (< akumulasi 55 hari template standar) -> ditolak!
        $this->actingAs($this->admin)
            ->post(route('rumah.store'), [
                'nama_kepala_keluarga'   => 'Warga Jadwal Singkat',
                'nik'                    => '3578030000001112',
                'no_kk'                  => '3578030000002223',
                'alamat'                 => 'Jl. Jadwal Singkat No. 2',
                'wilayah_id'             => $this->kelurahan->id,
                'surveyor_id'            => $this->surveyor->id,
                'jadwal_progres_mulai'   => '2027-01-01',
                'jadwal_progres_selesai' => '2027-01-30', // hanya 30 hari vs 55 hari standar
                'action'                 => 'save',
            ])
            ->assertSessionHasErrors('jadwal_progres_selesai');

        // Rentang jadwal cukup + Target Tahap pilih Lainnya (kustom) -> berhasil disimpan
        $this->actingAs($this->admin)
            ->post(route('rumah.store'), [
                'nama_kepala_keluarga'        => 'Warga Target Kustom',
                'nik'                         => '3578030000001113',
                'no_kk'                       => '3578030000002224',
                'alamat'                      => 'Jl. Kustom No. 3',
                'wilayah_id'                  => $this->kelurahan->id,
                'surveyor_id'                 => $this->surveyor->id,
                'jadwal_progres_mulai'        => '2027-01-01',
                'jadwal_progres_selesai'      => '2027-03-10',
                'target_progres_tahap'        => '__lainnya__',
                'target_progres_tahap_custom' => 'Pengecatan Eksterior Khusus',
                'action'                      => 'save',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('rumah_warga', [
            'nama_kepala_keluarga' => 'Warga Target Kustom',
            'target_progres_tahap' => 'Pengecatan Eksterior Khusus',
        ]);
    }

    public function test_menu_kelola_data_bantuan_hanya_admin_dan_dapat_mengubah_estimasi_hari(): void
    {
        // Role selain Admin ditolak
        foreach ([$this->surveyor, $this->verifikator, $this->pimpinan] as $nonAdmin) {
            $this->actingAs($nonAdmin)
                ->get(route('kelola-bantuan.index'))
                ->assertForbidden();
        }

        // Admin bisa membuka menu Kelola Data Bantuan & sidebar menampilkannya
        $this->actingAs($this->admin)
            ->get(route('kelola-bantuan.index'))
            ->assertOk()
            ->assertSee('Kelola Data Bantuan')
            ->assertSee('Pekerjaan Atap');

        $tplAtap = TemplateTahapRenovasi::where('kode', 'atap')->firstOrFail();

        $this->actingAs($this->admin)
            ->put(route('kelola-bantuan.template.update', $tplAtap), [
                'nama_tahap'    => 'Pekerjaan Atap',
                'estimasi_hari' => 4,
                'urutan'        => 3,
                'is_wajib'      => 0,
                'is_aktif'      => 1,
            ])
            ->assertRedirect(route('kelola-bantuan.index'));

        $this->assertSame(4, $tplAtap->fresh()->estimasi_hari);
        $this->assertDatabaseHas('audit_log', [
            'aksi'    => 'TEMPLATE_TAHAP_UPDATE',
            'entitas' => 'template_tahap_renovasi',
        ]);
    }

    public function test_template_progres_surveyor_hanya_munculkan_komponen_rusak_dan_tanggal_otomatis(): void
    {
        // Hanya Atap (7h) dan Dinding (8h) rusak; lainnya Baik/Memadai/Layak
        // Ditambah Persiapan (3h) + Finishing (4h) = total 22 hari (1 Jan s.d. 22 Jan 2027)
        $rumah = $this->buatRumahDenganSurvei(['atap', 'dinding']);

        $res = $this->actingAs($this->surveyor)->get(route('bantuan.progres.index', $rumah));

        $res->assertOk()
            ->assertSee('Persiapan')
            ->assertSee('Pekerjaan Atap')
            ->assertSee('Pekerjaan Dinding')
            ->assertSee('Finishing')
            ->assertSee('Total estimasi')
            ->assertSee('22 hari')
            ->assertSee('01 Jan 2027')
            ->assertSee('22 Jan 2027')
            ->assertDontSee('Perbaikan Struktur Bangunan')
            ->assertDontSee('Pekerjaan Lantai')
            ->assertDontSee('Perbaikan Fasilitas Sanitasi');

        // Admin edit rumah: rentang 20 hari ditolak karena akumulasi survei butuh minimal 22 hari!
        $this->actingAs($this->admin)
            ->put(route('rumah.update', $rumah), [
                'nama_kepala_keluarga'   => $rumah->nama_kepala_keluarga,
                'nik'                    => '3578030000005555',
                'no_kk'                  => '3578030000006666',
                'alamat'                 => $rumah->alamat,
                'wilayah_id'             => $this->kelurahan->id,
                'surveyor_id'            => $this->surveyor->id,
                'jadwal_progres_mulai'   => '2027-01-01',
                'jadwal_progres_selesai' => '2027-01-20', // 20 hari < 22 hari
                'action'                 => 'save',
            ])
            ->assertSessionHasErrors('jadwal_progres_selesai');
    }

    public function test_surveyor_dapat_edit_template_khusus_rumah_tanpa_mengubah_master_admin_dan_isi_progres_lainnya(): void
    {
        $rumah = $this->buatRumahDenganSurvei(['atap']);
        // Rentang jadwal 2027-01-01 s.d. 2027-02-28 = 59 hari

        $masterAtapSebelum = TemplateTahapRenovasi::where('kode', 'atap')->firstOrFail()->estimasi_hari;

        // 1. Jika total hari penyesuaian Surveyor melebihi batas rentang jadwal (59 hari) -> ditolak
        $this->actingAs($this->surveyor)
            ->put(route('bantuan.progres.template.update', $rumah), [
                'tahap' => [
                    ['nama_tahap' => 'Persiapan', 'estimasi_hari' => 30],
                    ['nama_tahap' => 'Pekerjaan Atap Darurat', 'estimasi_hari' => 40],
                ],
            ])
            ->assertSessionHasErrors('template');

        // 2. Penyesuaian valid oleh Surveyor hanya mengubah rumah ini, TIDAK mengubah master Admin
        $this->actingAs($this->surveyor)
            ->put(route('bantuan.progres.template.update', $rumah), [
                'tahap' => [
                    ['nama_tahap' => 'Persiapan Lapangan', 'estimasi_hari' => 2],
                    ['nama_tahap' => 'Pekerjaan Atap Baja Ringan', 'estimasi_hari' => 12, 'komponen_kode' => 'atap', 'catatan_penyesuaian' => 'Cuaca hujan'],
                    ['nama_tahap' => 'Finishing', 'estimasi_hari' => 3],
                ],
            ])
            ->assertRedirect(route('bantuan.progres.index', $rumah));

        $this->assertDatabaseHas('rumah_tahap_renovasi', [
            'rumah_id'      => $rumah->id,
            'nama_tahap'    => 'Pekerjaan Atap Baja Ringan',
            'estimasi_hari' => 12,
        ]);
        $this->assertSame($masterAtapSebelum, TemplateTahapRenovasi::where('kode', 'atap')->firstOrFail()->estimasi_hari);

        // 3. Surveyor menambah progres dengan Combobox opsi "Lainnya" (kustom)
        $this->actingAs($this->surveyor)
            ->post(route('bantuan.progres.store', $rumah), [
                'tahap_pekerjaan'        => '__lainnya__',
                'tahap_pekerjaan_custom' => 'Pemasangan Talang Air Tambahan',
                'persentase'             => 35,
                'tanggal_progres'        => '2027-01-10',
                'catatan'                => 'Penambahan talang air karena curah hujan tinggi.',
            ])
            ->assertRedirect(route('bantuan.progres.index', $rumah));

        $this->assertDatabaseHas('progres_renovasi', [
            'penerima_bantuan_id' => $rumah->penerimaBantuan->id,
            'tahap_pekerjaan'     => 'Pemasangan Talang Air Tambahan',
            'persentase'          => 35,
        ]);

        // 4. Surveyor dapat mereset template rumah kembali ke hasil survei
        $this->actingAs($this->surveyor)
            ->post(route('bantuan.progres.template.reset', $rumah))
            ->assertRedirect(route('bantuan.progres.index', $rumah));

        $this->assertDatabaseHas('rumah_tahap_renovasi', [
            'rumah_id'   => $rumah->id,
            'nama_tahap' => 'Pekerjaan Atap',
        ]);
    }
}
