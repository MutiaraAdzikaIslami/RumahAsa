<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\RumahWarga;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RumahManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $surveyor;
    private Wilayah $rt;

    public function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);

        // Bikin wilayah RT
        $kec = Wilayah::create(['kode' => 'KEC-T', 'nama' => 'Kec Test', 'tingkat' => 'kecamatan', 'parent_id' => null]);
        $kec->update(['path' => '/' . $kec->id]);
        $this->rt = Wilayah::create(['kode' => 'RT-T', 'nama' => 'RT 01', 'tingkat' => 'rt', 'parent_id' => $kec->id]);
        $this->rt->update(['path' => $kec->path . '/' . $this->rt->id]);

        // Bikin admin (input rumah dilakukan Admin, memilih surveyor)
        $roleAdmin = Role::where('kode', 'admin')->first();
        $this->admin = User::factory()->create([
            'role_id'              => $roleAdmin->id,
            'must_change_password' => false,
        ]);

        // Bikin surveyor
        $role = Role::where('kode', 'surveyor')->first();
        $this->surveyor = User::factory()->create([
            'role_id'              => $role->id,
            'wilayah_id'           => $this->rt->id,
            'must_change_password' => false,
        ]);
    }

    public function test_admin_bisa_buat_rumah_lengkap(): void
    {
        $response = $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga'  => 'Budi Santoso',
            'nik'                   => '1234567890123456',
            'no_kk'                 => '6543210987654321',
            'jumlah_anggota'        => 4,
            'alamat'                => 'Jl. Test No. 123',
            'wilayah_id'            => $this->rt->id,
            'surveyor_id'           => $this->surveyor->id,
            'jadwal_progres_mulai'  => '2027-01-01',
            'jadwal_progres_selesai'=> '2027-03-15',
            'action'                => 'save',
        ]);

        $response->assertRedirect(); // redirect ke rumah.show
        $this->assertDatabaseHas('rumah_warga', ['nama_kepala_keluarga' => 'Budi Santoso']);
    }

    public function test_admin_bisa_simpan_draf_kosong(): void
    {
        $response = $this->actingAs($this->admin)->post('/rumah', [
            'action'      => 'draft',
            'surveyor_id' => $this->surveyor->id,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rumah_warga', ['status' => 'Draf']);
    }

    public function test_cek_duplikat_nik_ditolak(): void
    {
        // Bikin rumah dengan NIK tertentu secara manual (tanpa factory)
        $nikEncryptor = app(\App\Modules\Core\Services\NikEncryptor::class);
        $nik = '1111222233334444';

        RumahWarga::create([
            'kode_registrasi'      => 'RUMAH-2026-9999',
            'nama_kepala_keluarga' => 'Existing User',
            'nik_enc'              => $nikEncryptor->encryptNik($nik),
            'nik_hash'             => $nikEncryptor->hashNik($nik),
            'no_kk_enc'            => $nikEncryptor->encryptNoKk('9999888877776666'),
            'no_kk_hash'           => $nikEncryptor->hashNoKk('9999888877776666'),
            'jumlah_anggota'       => 2,
            'alamat'               => 'Jl. Existing',
            'wilayah_id'           => $this->rt->id,
            'surveyor_id'          => $this->surveyor->id,
            'status'               => RumahWarga::STATUS_DRAF,
        ]);

        // Coba input rumah lagi dengan NIK yang sama
        $response = $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga'  => 'Duplicate User',
            'nik'                   => '1111222233334444',
            'no_kk'                 => '9999888877776666',
            'jumlah_anggota'        => 2,
            'alamat'                => 'Jl. Duplicate',
            'wilayah_id'            => $this->rt->id,
            'surveyor_id'           => $this->surveyor->id,
            'jadwal_progres_mulai'  => '2027-01-01',
            'jadwal_progres_selesai'=> '2027-03-15',
            'action'                => 'save',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('nik');
    }

    public function test_surveyor_tidak_bisa_lihat_rumah_di_luar_wilayahnya(): void
    {
        // Bikin wilayah lain
        $kec2 = Wilayah::create(['kode' => 'KEC-T2', 'nama' => 'Kec Test 2', 'tingkat' => 'kecamatan', 'parent_id' => null]);
        $kec2->update(['path' => '/' . $kec2->id]);
        $rt2 = Wilayah::create(['kode' => 'RT-T2', 'nama' => 'RT 02', 'tingkat' => 'rt', 'parent_id' => $kec2->id]);
        $rt2->update(['path' => $kec2->path . '/' . $rt2->id]);

        // Bikin rumah di wilayah lain
        $nikEncryptor = app(\App\Modules\Core\Services\NikEncryptor::class);
        $rumahLain = RumahWarga::create([
            'kode_registrasi'      => 'RUMAH-2026-8888',
            'nama_kepala_keluarga' => 'User Wilayah Lain',
            'nik_enc'              => $nikEncryptor->encryptNik('1234567890123456'),
            'nik_hash'             => $nikEncryptor->hashNik('1234567890123456'),
            'no_kk_enc'            => $nikEncryptor->encryptNoKk('6543210987654321'),
            'no_kk_hash'           => $nikEncryptor->hashNoKk('6543210987654321'),
            'jumlah_anggota'       => 3,
            'alamat'               => 'Jl. Lain',
            'wilayah_id'           => $rt2->id,
            'surveyor_id'          => $this->surveyor->id,
            'status'               => RumahWarga::STATUS_DRAF,
        ]);

        // Surveyor akses daftar rumah
        $response = $this->actingAs($this->surveyor)->get('/rumah');

        // Pastikan rumah di wilayah lain TIDAK muncul
        $response->assertDontSee($rumahLain->nama_kepala_keluarga);
    }

    public function test_input_rumah_mencatat_audit_log(): void
    {
        $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga'  => 'Audit Test',
            'nik'                   => '1234567890123456',
            'no_kk'                 => '6543210987654321',
            'jumlah_anggota'        => 4,
            'alamat'                => 'Jl. Audit',
            'wilayah_id'            => $this->rt->id,
            'surveyor_id'           => $this->surveyor->id,
            'jadwal_progres_mulai'  => '2027-01-01',
            'jadwal_progres_selesai'=> '2027-03-15',
            'action'                => 'save',
        ]);

        $this->assertDatabaseHas('audit_log', [
            'user_id'  => $this->admin->id,
            'aksi'     => 'RUMAH_CREATE',
            'entitas'  => 'rumah_warga',
        ]);
    }

    public function test_non_admin_tidak_bisa_input_rumah(): void
    {
        $response = $this->actingAs($this->surveyor)->get('/rumah/create');
        $response->assertStatus(403);

        $responsePost = $this->actingAs($this->surveyor)->post('/rumah', [
            'nama_kepala_keluarga' => 'Non Admin User',
            'wilayah_id'           => $this->rt->id,
            'action'               => 'draft',
        ]);
        $responsePost->assertStatus(403);
    }

    public function test_admin_bisa_buat_rumah_dengan_kelurahan_dan_rt_rw_otomatis(): void
    {
        $kel = Wilayah::create([
            'kode'      => '35.15.12.2001',
            'nama'      => 'Becirongengor',
            'tingkat'   => 'kelurahan',
            'parent_id' => $this->rt->parent_id,
            'path'      => '/' . $this->rt->parent_id,
        ]);
        $kel->update(['path' => $kel->path . '/' . $kel->id]);

        $response = $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga' => 'Siti Kemendagri',
            'nik'                  => '3515120000000001',
            'no_kk'                => '3515120000000002',
            'jumlah_anggota'       => 3,
            'alamat'               => 'Jl. Desa No. 5',
            'kelurahan_id'         => $kel->id,
            'rw_text'              => '005',
            'rt_text'              => '003',
            'surveyor_id'          => $this->surveyor->id,
            'jadwal_progres_mulai' => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'               => 'save',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('rumah_warga', ['nama_kepala_keluarga' => 'Siti Kemendagri']);
        $this->assertDatabaseHas('wilayah', ['nama' => 'RW 005', 'tingkat' => 'rw', 'parent_id' => $kel->id]);
        $this->assertDatabaseHas('wilayah', ['nama' => 'RT 003', 'tingkat' => 'rt']);
    }

    public function test_admin_tidak_mengisi_koordinat_gps_saat_input_atau_edit_rumah(): void
    {
        $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga' => 'Budi Tanpa GPS Admin',
            'nik'                  => '3515120000000099',
            'no_kk'                => '3515120000000098',
            'jumlah_anggota'       => 3,
            'alamat'               => 'Jl. Alamat Saja No. 9',
            'wilayah_id'           => $this->rt->id,
            'surveyor_id'          => $this->surveyor->id,
            'latitude'             => -7.1234567,
            'longitude'            => 112.7654321,
            'jadwal_progres_mulai' => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'               => 'save',
        ])->assertRedirect();

        $rumah = RumahWarga::where('nama_kepala_keluarga', 'Budi Tanpa GPS Admin')->firstOrFail();
        $this->assertNull($rumah->latitude);
        $this->assertNull($rumah->longitude);

        // Setelah Surveyor mengisi koordinat, Admin mengubah alamat tidak menimpa koordinat GPS
        $rumah->update(['latitude' => -7.3168500, 'longitude' => 112.7852100]);

        $this->actingAs($this->admin)->put("/rumah/{$rumah->id}", [
            'nama_kepala_keluarga' => 'Budi Alamat Diubah',
            'nik'                  => '3515120000000099',
            'no_kk'                => '3515120000000098',
            'alamat'               => 'Jl. Alamat Baru No. 10',
            'wilayah_id'           => $this->rt->id,
            'surveyor_id'          => $this->surveyor->id,
            'latitude'             => -6.0000000,
            'longitude'            => 106.0000000,
            'action'               => 'draft',
        ])->assertRedirect();

        $fresh = $rumah->fresh();
        $this->assertEquals(-7.31685, (float) $fresh->latitude);
        $this->assertEquals(112.78521, (float) $fresh->longitude);

        // Koordinat tampil hanya-lihat pada detail rumah untuk Admin
        $this->actingAs($this->admin)
            ->get(route('rumah.show', $fresh))
            ->assertOk()
            ->assertSee('-7.3168500')
            ->assertSee('112.7852100');
    }

    public function test_endpoint_surveyor_by_wilayah_hanya_tampilkan_surveyor_aktif_di_lokasi_tersebut(): void
    {
        $roleSurveyor = Role::where('kode', 'surveyor')->firstOrFail();

        $kabSby = Wilayah::create(['kode' => '3578', 'nama' => 'Kota Surabaya', 'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA]);
        $kabSby->update(['path' => '/' . $kabSby->id]);
        $kecRungkut = Wilayah::create(['kode' => '357801', 'nama' => 'Rungkut', 'tingkat' => Wilayah::TINGKAT_KECAMATAN, 'parent_id' => $kabSby->id]);
        $kecRungkut->update(['path' => $kabSby->path . '/' . $kecRungkut->id]);

        $kabSda = Wilayah::create(['kode' => '3515', 'nama' => 'Kabupaten Sidoarjo', 'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA]);
        $kabSda->update(['path' => '/' . $kabSda->id]);

        $sbyAktif = User::factory()->create([
            'nama'       => 'Surveyor Surabaya Aktif',
            'role_id'    => $roleSurveyor->id,
            'wilayah_id' => $kabSby->id,
            'is_aktif'   => true,
        ]);
        $sbyNonaktif = User::factory()->create([
            'nama'       => 'Surveyor Surabaya Nonaktif',
            'role_id'    => $roleSurveyor->id,
            'wilayah_id' => $kabSby->id,
            'is_aktif'   => false,
        ]);
        $sdaAktif = User::factory()->create([
            'nama'       => 'Surveyor Sidoarjo Aktif',
            'role_id'    => $roleSurveyor->id,
            'wilayah_id' => $kabSda->id,
            'is_aktif'   => true,
        ]);

        // Filter menggunakan Kabupaten maupun Kecamatan turunannya harus mengembalikan surveyor Surabaya aktif saja
        $res = $this->actingAs($this->admin)->getJson('/rumah/surveyor-by-wilayah?wilayah_id=' . $kecRungkut->id);
        $res->assertOk();

        $ids = collect($res->json('data'))->pluck('id')->all();
        $this->assertEquals([$sbyAktif->id], $ids);
        $this->assertNotContains($sbyNonaktif->id, $ids);
        $this->assertNotContains($sdaAktif->id, $ids);
    }

    public function test_admin_ditolak_menugaskan_surveyor_dari_kabupaten_berbeda(): void
    {
        $roleSurveyor = Role::where('kode', 'surveyor')->firstOrFail();

        $kabSby = Wilayah::create(['kode' => '3578', 'nama' => 'Kota Surabaya', 'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA]);
        $kabSby->update(['path' => '/' . $kabSby->id]);
        $kelSby = Wilayah::create(['kode' => '3578011001', 'nama' => 'Kedung Baruk', 'tingkat' => Wilayah::TINGKAT_KELURAHAN, 'parent_id' => $kabSby->id]);
        $kelSby->update(['path' => $kabSby->path . '/' . $kelSby->id]);

        $kabSda = Wilayah::create(['kode' => '3515', 'nama' => 'Kabupaten Sidoarjo', 'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA]);
        $kabSda->update(['path' => '/' . $kabSda->id]);

        $surveyorSda = User::factory()->create([
            'nama'       => 'Surveyor Sidoarjo',
            'role_id'    => $roleSurveyor->id,
            'wilayah_id' => $kabSda->id,
            'is_aktif'   => true,
        ]);
        $surveyorSby = User::factory()->create([
            'nama'       => 'Surveyor Surabaya',
            'role_id'    => $roleSurveyor->id,
            'wilayah_id' => $kabSby->id,
            'is_aktif'   => true,
        ]);

        // Penugasan lintas kabupaten harus ditolak
        $resGagal = $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga' => 'Warga Surabaya',
            'nik'                  => '3578010000000101',
            'no_kk'                => '3578010000000102',
            'alamat'               => 'Jl. Rungkut No. 1',
            'wilayah_id'           => $kelSby->id,
            'surveyor_id'          => $surveyorSda->id,
            'jadwal_progres_mulai' => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'               => 'save',
        ]);
        $resGagal->assertSessionHasErrors('surveyor_id');

        // Penugasan surveyor kabupaten yang sama harus berhasil
        $resSukses = $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga' => 'Warga Surabaya',
            'nik'                  => '3578010000000101',
            'no_kk'                => '3578010000000102',
            'alamat'               => 'Jl. Rungkut No. 1',
            'wilayah_id'           => $kelSby->id,
            'surveyor_id'          => $surveyorSby->id,
            'jadwal_progres_mulai' => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'               => 'save',
        ]);
        $resSukses->assertRedirect();
        $this->assertDatabaseHas('rumah_warga', [
            'nama_kepala_keluarga' => 'Warga Surabaya',
            'surveyor_id'          => $surveyorSby->id,
        ]);
    }

    public function test_penghasilan_rumah_mendukung_format_desimal_indonesia(): void
    {
        $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga' => 'Warga Penghasilan Desimal',
            'nik'                  => '3515120000000201',
            'no_kk'                => '3515120000000202',
            'penghasilan'          => '1.750.500,50',
            'alamat'               => 'Jl. Desimal No. 1',
            'wilayah_id'           => $this->rt->id,
            'surveyor_id'          => $this->surveyor->id,
            'jadwal_progres_mulai' => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'               => 'save',
        ])->assertRedirect();

        $rumah = RumahWarga::where('nama_kepala_keluarga', 'Warga Penghasilan Desimal')->firstOrFail();
        $this->assertEquals('1750500.50', $rumah->penghasilan);

        $this->actingAs($this->admin)
            ->get(route('rumah.show', $rumah))
            ->assertOk()
            ->assertSee('Rp 1.750.500,50');
    }

    public function test_surveyor_di_kabupaten_sama_hanya_melihat_rumah_tugasnya_sendiri_kecuali_setelah_turnover(): void
    {
        $roleSurveyor = Role::where('kode', 'surveyor')->firstOrFail();

        $kabSby = Wilayah::create(['kode' => '3578', 'nama' => 'Kota Surabaya', 'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA]);
        $kabSby->update(['path' => '/' . $kabSby->id]);
        $kelSby = Wilayah::create(['kode' => '3578011001', 'nama' => 'Kedung Baruk', 'tingkat' => Wilayah::TINGKAT_KELURAHAN, 'parent_id' => $kabSby->id]);
        $kelSby->update(['path' => $kabSby->path . '/' . $kelSby->id]);

        $dini = User::factory()->create([
            'nama'                 => 'Dini Rahmawati',
            'role_id'              => $roleSurveyor->id,
            'wilayah_id'           => $kabSby->id,
            'must_change_password' => false,
            'is_aktif'             => true,
        ]);
        $andriawan = User::factory()->create([
            'nama'                 => 'Andriawan',
            'role_id'              => $roleSurveyor->id,
            'wilayah_id'           => $kabSby->id,
            'must_change_password' => false,
            'is_aktif'             => true,
        ]);

        // Admin menugaskan rumah Hanum Mega khusus kepada Dini
        $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga' => 'Hanum Mega',
            'nik'                  => '3578010000000888',
            'no_kk'                => '3578010000000889',
            'alamat'               => 'Jl. Kedung Baruk Asri No. 77',
            'wilayah_id'           => $kelSby->id,
            'surveyor_id'          => $dini->id,
            'jadwal_progres_mulai' => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'               => 'save',
        ])->assertRedirect();

        $rumahHanum = RumahWarga::where('nama_kepala_keluarga', 'Hanum Mega')->firstOrFail();

        // Dini bisa melihat di daftar, dashboard, detail rumah, dan form survei
        $this->actingAs($dini)->get('/rumah')->assertOk()->assertSee('Hanum Mega');
        $this->actingAs($dini)->get('/dashboard')->assertOk()->assertSee('Hanum Mega');
        $this->actingAs($dini)->get(route('rumah.show', $rumahHanum))->assertOk();
        $this->actingAs($dini)->get(route('survei.create', $rumahHanum))->assertOk();

        // Andriawan (meski sama-sama Kota Surabaya) TIDAK boleh melihat atau membuka rumah Dini
        $this->actingAs($andriawan)->get('/rumah')->assertOk()->assertDontSee('Hanum Mega');
        $this->actingAs($andriawan)->get('/dashboard')->assertOk()->assertDontSee('Hanum Mega');
        $this->actingAs($andriawan)->get(route('rumah.show', $rumahHanum))->assertForbidden();
        $this->actingAs($andriawan)->get(route('survei.create', $rumahHanum))->assertForbidden();

        // Setelah Dini dinonaktifkan dan tugasnya di-turnover ke Andriawan, Andriawan kini berhak mengakses
        $this->actingAs($this->admin)
            ->patchJson("/users/{$dini->id}/toggle-aktif", ['replacement_surveyor_id' => $andriawan->id])
            ->assertOk();

        $this->actingAs($andriawan)->get('/rumah')->assertOk()->assertSee('Hanum Mega');
        $this->actingAs($andriawan)->get(route('rumah.show', $rumahHanum))->assertOk();
    }

    public function test_admin_bisa_mengisi_dan_mengubah_data_fisik_rumah_opsional(): void
    {
        $this->actingAs($this->admin)->post('/rumah', [
            'nama_kepala_keluarga'   => 'Warga Data Fisik',
            'nik'                    => '3515120000000771',
            'no_kk'                  => '3515120000000772',
            'luas_rumah'             => 42.50,
            'luas_tanah'             => 75.25,
            'tahun_dibangun'         => 2012,
            'jumlah_ruang'           => 5,
            'jumlah_lantai'          => 2,
            'alamat'                 => 'Jl. Fisik Aktual No. 7',
            'wilayah_id'             => $this->rt->id,
            'surveyor_id'            => $this->surveyor->id,
            'jadwal_progres_mulai'   => '2027-01-01',
            'jadwal_progres_selesai' => '2027-03-15',
            'action'                 => 'save',
        ])->assertRedirect();

        $rumah = RumahWarga::where('nama_kepala_keluarga', 'Warga Data Fisik')->firstOrFail();
        $this->assertEquals('75.25', $rumah->luas_tanah);
        $this->assertSame(2012, $rumah->tahun_dibangun);
        $this->assertSame(5, $rumah->jumlah_ruang);
        $this->assertSame(2, $rumah->jumlah_lantai);

        $this->actingAs($this->admin)
            ->get(route('rumah.show', $rumah))
            ->assertOk()
            ->assertSee('75.25 m²')
            ->assertSee('2012')
            ->assertSee('5 ruang')
            ->assertSee('2 lantai');
    }
}
