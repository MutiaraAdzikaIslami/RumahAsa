<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\Wilayah;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResponsiveNavigationTest extends TestCase
{
    use RefreshDatabase;

    private Wilayah $kabupaten;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->kabupaten = Wilayah::create([
            'kode' => '35.78',
            'nama' => 'Kota Surabaya',
            'tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA,
            'is_aktif' => true,
        ]);
        $this->kabupaten->update(['path' => '/'.$this->kabupaten->id]);
    }

    private function makeUser(string $roleKode, ?int $wilayahId = null): User
    {
        $role = Role::where('kode', $roleKode)->firstOrFail();

        return User::create([
            'nama' => 'Petugas '.ucfirst($roleKode),
            'username' => $roleKode.'_nav_'.uniqid(),
            'email' => $roleKode.'_nav_'.uniqid().'@test.local',
            'password' => bcrypt('password123'),
            'role_id' => $role->id,
            'wilayah_id' => $wilayahId,
            'must_change_password' => false,
            'is_aktif' => true,
        ]);
    }

    public function test_semua_role_memiliki_tombol_hamburger_dan_drawer_navigasi_responsif(): void
    {
        $actors = [
            'admin' => [$this->makeUser('admin'), ['Kelola Wilayah', 'Kelola User', 'Audit Log']],
            'verifikator' => [$this->makeUser('verifikator'), ['Review Survei', 'Daftar Penerima Bantuan', 'Rekap Dana']],
            'surveyor' => [$this->makeUser('surveyor', $this->kabupaten->id), ['Data Rumah', 'Progres Renovasi', 'Kota Surabaya']],
            'pimpinan' => [$this->makeUser('pimpinan'), ['Daftar Penerima Bantuan', 'Progres Renovasi', 'Rekap Dana']],
        ];

        foreach ($actors as $roleKode => [$user, $expectedLabels]) {
            $response = $this->actingAs($user)->get(route('dashboard'));

            $response->assertOk()
                ->assertSee('id="mobile-nav-toggle"', false)
                ->assertSee('id="mobile-nav-drawer"', false)
                ->assertSee('id="desktop-sidebar"', false)
                ->assertSee('aria-controls="mobile-nav-drawer"', false)
                ->assertSee('aria-label="Tutup menu navigasi"', false);

            foreach ($expectedLabels as $label) {
                $response->assertSee($label);
            }
        }
    }
}
