<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataBantuan;
use Tests\TestCase;

class PenyaluranBantuanTest extends TestCase
{
    use RefreshDatabase, BuatDataBantuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanRole();
    }

    private function dataValid(): array
    {
        return [
            'tanggal_bantuan' => '2026-10-05',
            'jenis_bantuan'   => 'Bantuan Stimulan',
            'sumber_program'  => 'APBD',
            'nominal'         => 20000000,
            'nomor_sk'        => 'SK/001/2026',
        ];
    }

    public function test_verifikator_bisa_membuka_form_penyaluran(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');

        $this->actingAs($this->buatUser('verifikator'))
            ->get("/bantuan/{$rumah->id}/salurkan")
            ->assertOk()
            ->assertSee('Catat Bantuan');
    }

    public function test_penyaluran_membuat_catatan_dan_memulai_renovasi(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');

        $this->actingAs($this->buatUser('verifikator'))
            ->post("/bantuan/{$rumah->id}/salurkan", $this->dataValid())
            ->assertRedirect(route('bantuan.index'));

        $this->assertDatabaseHas('penerima_bantuan', [
            'rumah_id'       => $rumah->id,
            'nomor_sk'       => 'SK/001/2026',
            'sumber_program' => 'APBD',
        ]);
        $this->assertSame('Dalam Renovasi', $rumah->fresh()->status);
        $this->assertDatabaseHas('riwayat_status', ['rumah_id' => $rumah->id, 'status_ke' => 'Dalam Renovasi']);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'BANTUAN_CREATE', 'entitas' => 'penerima_bantuan']);
    }

    public function test_rumah_bukan_penerima_bantuan_ditolak(): void
    {
        $rumah = $this->buatRumah('Layak Huni');

        $this->actingAs($this->buatUser('verifikator'))
            ->post("/bantuan/{$rumah->id}/salurkan", $this->dataValid())
            ->assertRedirect(route('bantuan.index'));

        $this->assertDatabaseCount('penerima_bantuan', 0);
        $this->assertSame('Layak Huni', $rumah->fresh()->status);
    }

    public function test_penyaluran_ganda_ditolak(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');
        $this->buatBantuan($rumah);

        $this->actingAs($this->buatUser('verifikator'))
            ->post("/bantuan/{$rumah->id}/salurkan", $this->dataValid())
            ->assertRedirect(route('bantuan.index'));

        $this->assertDatabaseCount('penerima_bantuan', 1);
    }

    public function test_validasi_wajib_diisi(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');

        $this->actingAs($this->buatUser('verifikator'))
            ->post("/bantuan/{$rumah->id}/salurkan", [])
            ->assertSessionHasErrors(['tanggal_bantuan', 'jenis_bantuan', 'sumber_program', 'nominal', 'nomor_sk']);
    }

    public function test_admin_dan_pimpinan_tidak_bisa_mencatat_penyaluran(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');

        $this->actingAs($this->buatUser('pimpinan'))
            ->post("/bantuan/{$rumah->id}/salurkan", $this->dataValid())
            ->assertForbidden();
        $this->actingAs($this->buatUser('admin'))
            ->post("/bantuan/{$rumah->id}/salurkan", $this->dataValid())
            ->assertForbidden();

        $this->assertDatabaseCount('penerima_bantuan', 0);
    }

    public function test_input_nominal_format_desimal_dan_ribuan_indonesia_tersimpan_presisi(): void
    {
        $verifikator = $this->buatUser('verifikator');

        // 1. Format Indonesia dengan pemisah ribuan dan desimal koma
        $rumah1 = $this->buatRumah('Penerima Bantuan');
        $this->actingAs($verifikator)
            ->post("/bantuan/{$rumah1->id}/salurkan", array_merge($this->dataValid(), [
                'nominal'  => '20.500.000,75',
                'nomor_sk' => 'SK/DESIMAL/001',
            ]))
            ->assertRedirect(route('bantuan.index'));

        $bantuan1 = $rumah1->fresh()->penerimaBantuan;
        $this->assertEquals('20500000.75', $bantuan1->nominal);

        // Pastikan tampilan menampilkan format desimal yang konsisten
        $this->actingAs($verifikator)
            ->get(route('bantuan.penerima.show', $rumah1))
            ->assertOk()
            ->assertSee('Rp 20.500.000,75');

        // 2. Format ribuan tanpa desimal (bilangan bulat)
        $rumah2 = $this->buatRumah('Penerima Bantuan');
        $this->actingAs($verifikator)
            ->post("/bantuan/{$rumah2->id}/salurkan", array_merge($this->dataValid(), [
                'nominal'  => '15.000.000',
                'nomor_sk' => 'SK/BULAT/002',
            ]))
            ->assertRedirect(route('bantuan.index'));
        $this->assertEquals('15000000.00', $rumah2->fresh()->penerimaBantuan->nominal);

        // 3. Nilai nol tetap valid
        $rumah3 = $this->buatRumah('Penerima Bantuan');
        $this->actingAs($verifikator)
            ->post("/bantuan/{$rumah3->id}/salurkan", array_merge($this->dataValid(), [
                'nominal'  => '0',
                'nomor_sk' => 'SK/NOL/003',
            ]))
            ->assertRedirect(route('bantuan.index'));
        $this->assertEquals('0.00', $rumah3->fresh()->penerimaBantuan->nominal);

        // 4. Nilai tidak valid ditolak
        $rumah4 = $this->buatRumah('Penerima Bantuan');
        $this->actingAs($verifikator)
            ->post("/bantuan/{$rumah4->id}/salurkan", array_merge($this->dataValid(), [
                'nominal'  => 'abc-invalid',
                'nomor_sk' => 'SK/INVALID/004',
            ]))
            ->assertSessionHasErrors('nominal');
    }

    public function test_verifikator_tidak_mengubah_jadwal_rumah_saat_catat_bantuan_dan_template_tahap_tersinkron(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');
        $rumah->update([
            'jadwal_progres_mulai'   => '2026-10-01',
            'jadwal_progres_selesai' => '2026-12-10',
            'target_progres_tahap'   => 'Finishing',
        ]);
        $verifikator = $this->buatUser('verifikator');

        // Meski payload dikirim dengan jadwal berbeda, RBAC Verifikator tidak boleh menimpa data rumah milik Admin
        $this->actingAs($verifikator)
            ->post("/bantuan/{$rumah->id}/salurkan", array_merge($this->dataValid(), [
                'jadwal_progres_mulai'   => '2026-10-05',
                'jadwal_progres_selesai' => '2026-11-30',
                'target_progres_tahap'   => 'Tahap Ilegal',
            ]))
            ->assertRedirect(route('bantuan.index'));

        $fresh = $rumah->fresh();
        $this->assertEquals('2026-10-01', $fresh->jadwal_progres_mulai?->format('Y-m-d'));
        $this->assertEquals('2026-12-10', $fresh->jadwal_progres_selesai?->format('Y-m-d'));
        $this->assertSame('Finishing', $fresh->target_progres_tahap);
        $this->assertGreaterThan(0, $fresh->tahapRenovasi()->count());
    }

    public function test_halaman_dan_modal_catat_bantuan_tidak_membocorkan_label_fr20(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan');
        $verifikator = $this->buatUser('verifikator');

        $this->actingAs($verifikator)
            ->get(route('bantuan.salurkan.create', $rumah))
            ->assertOk()
            ->assertSee('Catat Bantuan')
            ->assertDontSee('FR-20');

        $this->actingAs($verifikator)
            ->get(route('bantuan.penerima.show', $rumah))
            ->assertOk()
            ->assertSee('Catat Bantuan')
            ->assertDontSee('FR-20');
    }
}
