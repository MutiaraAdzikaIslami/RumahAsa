<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuatDataBantuan;
use Tests\TestCase;

class BantuanIndexTest extends TestCase
{
    use RefreshDatabase, BuatDataBantuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanRole();
    }

    public function test_verifikator_melihat_hanya_rumah_penerima_bantuan(): void
    {
        $this->buatRumah('Penerima Bantuan', 'Budi Penerima');
        $this->buatRumah('Layak Huni', 'Warga Layak');

        $this->actingAs($this->buatUser('verifikator'))
            ->get('/bantuan')
            ->assertOk()
            ->assertSee('Budi Penerima')
            ->assertDontSee('Warga Layak');
    }

    public function test_admin_dan_pimpinan_bisa_melihat_daftar(): void
    {
        $this->actingAs($this->buatUser('admin'))->get('/bantuan')->assertOk();
        $this->actingAs($this->buatUser('pimpinan'))->get('/bantuan')->assertOk();
    }

    public function test_surveyor_ditolak(): void
    {
        $this->actingAs($this->buatUser('surveyor'))->get('/bantuan')->assertForbidden();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/bantuan')->assertRedirect('/login');
    }

    public function test_nik_penuh_untuk_admin_verifikator_pimpinan_dan_tersamar_khusus_surveyor(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan', 'Budi Penerima');
        $admin       = $this->buatUser('admin');
        $verifikator = $this->buatUser('verifikator');
        $pimpinan    = $this->buatUser('pimpinan');
        $surveyor    = $rumah->surveyor;

        // Policy: Admin, Verifikator, dan Pimpinan boleh melihat NIK penuh; hanya Surveyor yang disensor
        $this->assertTrue($admin->can('lihatNikPenuh', \App\Models\RumahWarga::class));
        $this->assertTrue($verifikator->can('lihatNikPenuh', \App\Models\RumahWarga::class));
        $this->assertTrue($pimpinan->can('lihatNikPenuh', \App\Models\RumahWarga::class));
        $this->assertFalse($surveyor->can('lihatNikPenuh', \App\Models\RumahWarga::class));

        // Admin, Verifikator, dan Pimpinan melihat NIK penuh pada Daftar & Detail Penerima Bantuan
        foreach ([$admin, $verifikator, $pimpinan] as $privilegedUser) {
            $this->actingAs($privilegedUser)
                ->get('/bantuan')
                ->assertOk()
                ->assertSee('3578010101900001')
                ->assertDontSee('357801******0001');

            $this->actingAs($privilegedUser)
                ->get(route('bantuan.penerima.show', $rumah))
                ->assertOk()
                ->assertSee('3578010101900001')
                ->assertDontSee('357801******0001');
        }

        // Verifikator juga melihat NIK penuh pada Data Rumah, Detail Rumah, dan Form Catat Bantuan
        $this->actingAs($verifikator)
            ->get('/rumah')
            ->assertOk()
            ->assertSee('3578010101900001');

        $this->actingAs($verifikator)
            ->get(route('rumah.show', $rumah))
            ->assertOk()
            ->assertSee('3578010101900001');

        $this->actingAs($verifikator)
            ->get(route('bantuan.salurkan.create', $rumah))
            ->assertOk()
            ->assertSee('3578010101900001');

        // Hanya Surveyor yang melihat NIK tersamar (disensor) pada Data Rumah & Detail Rumah
        $this->actingAs($surveyor)
            ->get('/rumah')
            ->assertOk()
            ->assertSee('357801******0001')
            ->assertDontSee('3578010101900001');

        $this->actingAs($surveyor)
            ->get(route('rumah.show', $rumah))
            ->assertOk()
            ->assertSee('357801******0001')
            ->assertDontSee('3578010101900001');
    }

    public function test_pencarian_menyaring_nama(): void
    {
        $this->buatRumah('Penerima Bantuan', 'Budi Penerima');
        $this->buatRumah('Penerima Bantuan', 'Siti Lain');

        $this->actingAs($this->buatUser('verifikator'))
            ->get('/bantuan?search=Budi')
            ->assertSee('Budi Penerima')
            ->assertDontSee('Siti Lain');
    }

    public function test_pencarian_menyaring_alamat_dan_kode(): void
    {
        $rumah1 = $this->buatRumah('Penerima Bantuan', 'Warga Satu');
        $rumah2 = $this->buatRumah('Penerima Bantuan', 'Warga Dua');

        $this->actingAs($this->buatUser('verifikator'))
            ->get("/bantuan?search={$rumah1->kode_registrasi}")
            ->assertSee('Warga Satu')
            ->assertDontSee('Warga Dua');

        $this->actingAs($this->buatUser('verifikator'))
            ->get("/bantuan?search={$rumah2->alamat}")
            ->assertSee('Warga Dua')
            ->assertDontSee('Warga Satu');
    }

    public function test_filter_status_menyaring_rumah(): void
    {
        $this->buatRumah('Penerima Bantuan', 'Budi Calon');
        $this->buatRumah('Dalam Renovasi', 'Agus Renovasi');
        $this->buatRumah('Selesai', 'Dewi Selesai');

        $response = $this->actingAs($this->buatUser('verifikator'))
            ->get('/bantuan?status=Dalam Renovasi');

        $response->assertOk()
            ->assertSee('Agus Renovasi')
            ->assertDontSee('Budi Calon')
            ->assertDontSee('Dewi Selesai');
    }

    public function test_filter_wilayah_menyaring_rumah(): void
    {
        $rumah1 = $this->buatRumah('Penerima Bantuan', 'Warga Wilayah A');
        $rumah2 = $this->buatRumah('Penerima Bantuan', 'Warga Wilayah B');

        $response = $this->actingAs($this->buatUser('verifikator'))
            ->get("/bantuan?wilayah_id={$rumah1->wilayah_id}");

        $response->assertOk()
            ->assertSee('Warga Wilayah A')
            ->assertDontSee('Warga Wilayah B');
    }

    public function test_tampilkan_status_bantuan_dan_persentase_progres_terakhir(): void
    {
        $rumah = $this->buatRumah('Dalam Renovasi', 'Warga Progres');
        $bantuan = $this->buatBantuan($rumah);
        $this->buatProgres($bantuan, 30, '2026-10-10');
        $this->buatProgres($bantuan, 65, '2026-10-20');

        $this->actingAs($this->buatUser('verifikator'))
            ->get('/bantuan')
            ->assertOk()
            ->assertSee('Progres Penerima Bantuan')
            ->assertSee('DETAIL MONITORING')
            ->assertSee('Review Penyelesaian Renovasi')
            ->assertSee('Warga Progres')
            ->assertSee('Dalam Renovasi')
            ->assertSee('65%');
    }

    public function test_verifikator_dan_pimpinan_bisa_melihat_rekap_dana(): void
    {
        $rumah = $this->buatRumah('Dalam Renovasi', 'Warga Rekap Dana');
        $this->buatBantuan($rumah, '2026-10-01');

        $this->actingAs($this->buatUser('verifikator'))
            ->get('/bantuan/rekap-dana')
            ->assertOk()
            ->assertSee('Rekap Dana Bantuan')
            ->assertSee('Ringkasan per Sumber Program')
            ->assertSee('Rumah Penerima Dana')
            ->assertSee('Warga Rekap Dana')
            ->assertSee('APBD');
    }

    public function test_ekspor_rekap_dana_excel_dan_pdf_mencatat_audit_log(): void
    {
        $rumah = $this->buatRumah('Dalam Renovasi', 'Warga Ekspor Dana');
        $this->buatBantuan($rumah, '2026-10-01');
        $verifikator = $this->buatUser('verifikator');

        $resExcel = $this->actingAs($verifikator)
            ->get('/bantuan/rekap-dana/ekspor?format=excel&tahun=2026');
        $resExcel->assertOk();
        $this->assertDatabaseHas('audit_log', [
            'aksi'    => 'EKSPOR_EXCEL',
            'entitas' => 'rekap_dana',
        ]);

        $resPdf = $this->actingAs($verifikator)
            ->get('/bantuan/rekap-dana/ekspor?format=pdf&tahun=2026');
        $resPdf->assertOk();
        $this->assertDatabaseHas('audit_log', [
            'aksi'    => 'EKSPOR_PDF',
            'entitas' => 'rekap_dana',
        ]);
    }

    public function test_ekspor_daftar_penerima_bantuan_excel_dan_pdf(): void
    {
        $rumah = $this->buatRumah('Penerima Bantuan', 'Warga Ekspor Daftar');
        $verifikator = $this->buatUser('verifikator');

        $this->actingAs($verifikator)
            ->get('/bantuan/ekspor?format=excel')
            ->assertOk();
        $this->assertDatabaseHas('audit_log', [
            'aksi'    => 'EKSPOR_EXCEL',
            'entitas' => 'penerima_bantuan',
        ]);

        $this->actingAs($verifikator)
            ->get('/bantuan/ekspor?format=pdf&mode=progres')
            ->assertOk();
        $this->assertDatabaseHas('audit_log', [
            'aksi'    => 'EKSPOR_PDF',
            'entitas' => 'progres_renovasi',
        ]);
    }

    public function test_perhitungan_rekap_dana_triwulan_termasuk_batas_31_maret_dan_1_april(): void
    {
        $rumahTw1 = $this->buatRumah('Dalam Renovasi', 'Warga Batas Akhir Maret');
        $this->buatBantuan($rumahTw1, '2026-03-31');

        $rumahTw2 = $this->buatRumah('Dalam Renovasi', 'Warga Batas Awal April');
        $this->buatBantuan($rumahTw2, '2026-04-01');

        $pimpinan = $this->buatUser('pimpinan');

        // Triwulan 1 (Jan-Mar): memuat 31 Maret, tidak memuat 1 April
        $this->actingAs($pimpinan)
            ->get('/bantuan/rekap-dana?tahun=2026&triwulan=1')
            ->assertOk()
            ->assertSee('Warga Batas Akhir Maret')
            ->assertDontSee('Warga Batas Awal April');

        // Triwulan 2 (Apr-Jun): memuat 1 April, tidak memuat 31 Maret
        $this->actingAs($pimpinan)
            ->get('/bantuan/rekap-dana?tahun=2026&triwulan=2')
            ->assertOk()
            ->assertSee('Warga Batas Awal April')
            ->assertDontSee('Warga Batas Akhir Maret');
    }

    public function test_pimpinan_melihat_tabel_penerima_dana_dengan_nik_penuh_tanpa_tautan_detail_rumah(): void
    {
        $rumah = $this->buatRumah('Dalam Renovasi', 'Siti Penerima Pimpinan');
        $this->buatBantuan($rumah, '2026-05-15');
        $pimpinan = $this->buatUser('pimpinan');

        $this->actingAs($pimpinan)
            ->get('/bantuan/rekap-dana?tahun=2026&triwulan=2')
            ->assertOk()
            ->assertSee($rumah->kode_registrasi)
            ->assertSee('Siti Penerima Pimpinan')
            ->assertSee($rumah->nikPenuh())
            ->assertDontSee($rumah->nikTersamar())
            ->assertDontSee('href="' . route('bantuan.show', $rumah) . '"', false)
            ->assertDontSee('href="' . route('rumah.show', $rumah) . '"', false);

        // Verifikator & Admin pada rekap dana juga melihat NIK penuh sesuai RBAC
        foreach ([$this->buatUser('verifikator'), $this->buatUser('admin')] as $privUser) {
            $this->actingAs($privUser)
                ->get('/bantuan/rekap-dana?tahun=2026&triwulan=2')
                ->assertOk()
                ->assertSee($rumah->nikPenuh())
                ->assertDontSee($rumah->nikTersamar());
        }

        // Pimpinan tidak dapat membuka halaman detail rumah secara langsung (FR-29 / SCRUM-155)
        $this->actingAs($pimpinan)
            ->get(route('rumah.show', $rumah))
            ->assertForbidden();

        $this->actingAs($pimpinan)
            ->get(route('rumah.index'))
            ->assertForbidden();

        // Ekspor PDF & Excel rekap dana oleh Pimpinan berhasil
        $this->actingAs($pimpinan)
            ->get('/bantuan/rekap-dana/ekspor?format=pdf&tahun=2026&triwulan=2')
            ->assertOk();

        $this->actingAs($pimpinan)
            ->get('/bantuan/rekap-dana/ekspor?format=excel&tahun=2026&triwulan=2')
            ->assertOk();
    }

    public function test_pimpinan_dan_admin_hanya_lihat_pada_detail_penerima_dan_monitoring_renovasi(): void
    {
        $rumah = $this->buatRumah('Dalam Renovasi', 'Didik Purwanto');
        $bantuan = $this->buatBantuan($rumah, '2026-10-05');
        $this->buatProgres($bantuan, 100, '2026-10-20');

        $pimpinan = $this->buatUser('pimpinan');
        $admin    = $this->buatUser('admin');
        $verifikator = $this->buatUser('verifikator');

        // Pimpinan & Admin tidak melihat tombol "Review Penyelesaian Renovasi" maupun "Tetapkan Selesai"
        foreach ([$pimpinan, $admin] as $roUser) {
            $this->actingAs($roUser)
                ->get(route('bantuan.penerima.show', $rumah))
                ->assertOk()
                ->assertSee('Lihat Monitoring Renovasi')
                ->assertDontSee('Review Penyelesaian Renovasi');

            $this->actingAs($roUser)
                ->get(route('bantuan.show', $rumah))
                ->assertOk()
                ->assertSee('DETAIL MONITORING RENOVASI (HANYA-LIHAT)')
                ->assertDontSee('Tetapkan Selesai');

            $this->actingAs($roUser)
                ->post(route('bantuan.selesai', $rumah))
                ->assertForbidden();
        }

        // Verifikator melihat tombol Review Penyelesaian & Tetapkan Selesai
        $this->actingAs($verifikator)
            ->get(route('bantuan.penerima.show', $rumah))
            ->assertOk()
            ->assertSee('Review Penyelesaian Renovasi');

        $this->actingAs($verifikator)
            ->get(route('bantuan.show', $rumah))
            ->assertOk()
            ->assertSee('REVIEW PENYELESAIAN RENOVASI')
            ->assertSee('Tetapkan Selesai');
    }
}
