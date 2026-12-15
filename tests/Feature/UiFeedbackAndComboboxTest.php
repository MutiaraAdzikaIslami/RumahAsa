<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UiFeedbackAndComboboxTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function makeUser(string $roleKode): User
    {
        $role = Role::where('kode', $roleKode)->firstOrFail();

        return User::factory()->create([
            'role_id'              => $role->id,
            'must_change_password' => false,
            'is_aktif'             => true,
        ]);
    }

    public function test_bar_status_crud_memiliki_auto_hide_5_detik_di_seluruh_role(): void
    {
        foreach (['admin', 'verifikator', 'surveyor', 'pimpinan'] as $roleKode) {
            $user = $this->makeUser($roleKode);

            $this->actingAs($user)
                ->withSession(['success' => 'Data berhasil diperbarui.'])
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-flash-banner="success"', false)
                ->assertSee('data-auto-dismiss="5000"', false)
                ->assertSee('setTimeout(() => show = false, 5000)', false)
                ->assertSee('Data berhasil diperbarui.');

            $this->actingAs($user)
                ->withSession(['warning' => 'Peringatan sementara.'])
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-flash-banner="warning"', false)
                ->assertSee('data-auto-dismiss="5000"', false)
                ->assertSee('Peringatan sementara.');
        }
    }

    public function test_auto_combobox_global_untuk_dropdown_lebih_dari_10_isian_tersedia_di_semua_role(): void
    {
        foreach (['admin', 'verifikator', 'surveyor', 'pimpinan'] as $roleKode) {
            $user = $this->makeUser($roleKode);

            $this->actingAs($user)
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('window.raAutoCombobox', false)
                ->assertSee('const THRESHOLD = 10;', false)
                ->assertSee('data-ra-combobox-portal', false)
                ->assertSee('document.body.appendChild(dropdown)', false);
        }
    }
}
