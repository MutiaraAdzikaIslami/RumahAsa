<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\RumahWarga;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\KomponenPenilaianSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class GpsMapSearchTest extends TestCase
{
    use RefreshDatabase;

    private Wilayah $provinsi;

    private Wilayah $kabupaten;

    private Wilayah $kecamatan;

    private Wilayah $kelurahan;

    private User $surveyor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->seed(KomponenPenilaianSeeder::class);

        $roleSurveyor = Role::where('kode', 'surveyor')->firstOrFail();

        $this->provinsi = Wilayah::create([
            'kode' => '35',
            'nama' => 'Jawa Timur',
            'tingkat' => Wilayah::TINGKAT_PROVINSI,
            'is_aktif' => true,
        ]);
        $this->provinsi->update(['path' => '/'.$this->provinsi->id]);

        $this->kabupaten = Wilayah::create([
            'kode' => '35.78',
            'nama' => 'Kota Surabaya',
            'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA,
            'parent_id' => $this->provinsi->id,
            'is_aktif' => true,
        ]);
        $this->kabupaten->update(['path' => $this->provinsi->path.'/'.$this->kabupaten->id]);

        $this->kecamatan = Wilayah::create([
            'kode' => '35.78.03',
            'nama' => 'Rungkut',
            'tingkat' => Wilayah::TINGKAT_KECAMATAN,
            'parent_id' => $this->kabupaten->id,
            'is_aktif' => true,
        ]);
        $this->kecamatan->update(['path' => $this->kabupaten->path.'/'.$this->kecamatan->id]);

        $this->kelurahan = Wilayah::create([
            'kode' => '35.78.03.1003',
            'nama' => 'Kedung Baruk',
            'tingkat' => Wilayah::TINGKAT_KELURAHAN,
            'parent_id' => $this->kecamatan->id,
            'is_aktif' => true,
        ]);
        $this->kelurahan->update(['path' => $this->kecamatan->path.'/'.$this->kelurahan->id]);

        $this->surveyor = User::create([
            'nama' => 'Surveyor Lapangan',
            'username' => 'surveyor_gps_'.uniqid(),
            'email' => 'surveyor_gps_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'role_id' => $roleSurveyor->id,
            'wilayah_id' => $this->kabupaten->id,
            'must_change_password' => false,
            'is_aktif' => true,
        ]);
    }

    public function test_endpoint_pencarian_peta_wilayah_memerlukan_autentikasi(): void
    {
        $this->getJson(route('api.wilayah.search-map', ['q' => 'Kedung']))
            ->assertStatus(401);
    }

    public function test_pencarian_combobox_mengembalikan_wilayah_seeder_dan_fallback_koordinat_db(): void
    {
        $nik = '3578031234567890';
        RumahWarga::create([
            'kode_registrasi' => 'RUMAH-2026-GPS1',
            'nama_kepala_keluarga' => 'Budi Santoso',
            'nik_enc' => Crypt::encryptString($nik),
            'nik_hash' => hash_hmac('sha256', $nik, 'test'),
            'wilayah_id' => $this->kelurahan->id,
            'surveyor_id' => $this->surveyor->id,
            'latitude' => -7.3168500,
            'longitude' => 112.7852100,
            'status' => RumahWarga::STATUS_DIAJUKAN,
        ]);

        $res = $this->actingAs($this->surveyor)
            ->getJson(route('api.wilayah.search-map', ['q' => 'kedung']));

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $this->kelurahan->id)
            ->assertJsonPath('data.0.nama', 'Kedung Baruk')
            ->assertJsonPath('data.0.tingkat', Wilayah::TINGKAT_KELURAHAN)
            ->assertJsonPath('data.0.fallback_coords.lat', -7.31685)
            ->assertJsonPath('data.0.fallback_coords.lng', 112.78521);

        $queries = $res->json('data.0.queries');
        $this->assertIsArray($queries);
        $this->assertGreaterThanOrEqual(2, count($queries));
        $this->assertStringContainsString('Kedung Baruk', $queries[0]);
        $this->assertStringContainsString('Kota Surabaya', $queries[0]);
    }

    public function test_lookup_wilayah_id_mengembalikan_query_bertingkat_untuk_cari_di_peta(): void
    {
        $res = $this->actingAs($this->surveyor)
            ->getJson(route('api.wilayah.search-map', ['wilayah_id' => $this->kelurahan->id]));

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', $this->kelurahan->id)
            ->assertJsonPath('data.0.full_label', 'Kedung Baruk, Rungkut, Kota Surabaya, Jawa Timur');
    }

    public function test_halaman_survei_merender_panduan_gps_non_https_dan_combobox_pencarian_peta(): void
    {
        $nik = '3578039876543210';
        $rumah = RumahWarga::create([
            'kode_registrasi' => 'RUMAH-2026-GPS2',
            'nama_kepala_keluarga' => 'Siti Aminah',
            'nik_enc' => Crypt::encryptString($nik),
            'nik_hash' => hash_hmac('sha256', $nik, 'test'),
            'wilayah_id' => $this->kelurahan->id,
            'surveyor_id' => $this->surveyor->id,
            'status' => RumahWarga::STATUS_DRAF,
        ]);

        $this->actingAs($this->surveyor)
            ->get(route('survei.create', $rumah))
            ->assertOk()
            ->assertSee('gps-troubleshooting-guide')
            ->assertSee('gps-location-combobox')
            ->assertSee('Panduan GPS')
            ->assertSee('Buka Versi HTTPS')
            ->assertSee('data-wilayah-id="'.$this->kelurahan->id.'"', false);
    }
}
