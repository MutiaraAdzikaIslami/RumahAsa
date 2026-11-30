<?php

namespace Tests\Feature;

use App\Models\KomponenPenilaian;
use App\Models\OpsiKondisi;
use App\Models\RumahWarga;
use App\Models\SurveiFoto;
use App\Models\SurveiKelayakan;
use App\Models\SurveiKomponen;
use App\Modules\Core\Exceptions\InvalidStatusTransitionException;
use App\Modules\Workflow\Services\StatusWorkflow;
use Database\Seeders\KomponenPenilaianSeeder;
use Database\Seeders\OpsiKondisiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\BuatDataBantuan;
use Tests\TestCase;

/**
 * SCRUM-40: Pengujian otomatis dan alur utama
 * - SCRUM-140: Test alur utama end-to-end (survei sampai Selesai)
 * - SCRUM-141: Test policy akses role dan wilayah
 * - SCRUM-142: Test StatusWorkflow
 * - SCRUM-143: Cek waktu muat halaman daftar dan detail (NFR-08)
 */
class AlurUtamaTest extends TestCase
{
    use RefreshDatabase, BuatDataBantuan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanRole();
        $this->seed(KomponenPenilaianSeeder::class);
        $this->seed(OpsiKondisiSeeder::class);
    }

    /**
     * SCRUM-140: Test alur utama end-to-end (survei sampai Selesai).
     */
    public function test_alur_utama_end_to_end_dari_pendataan_survei_hingga_selesai(): void
    {
        $verifikator = $this->buatUser('verifikator');

        // 1. Rumah warga baru didaftarkan
        $rumah = $this->buatRumah(RumahWarga::STATUS_DRAF, 'Warga Alur Utama');
        $surveyor = $rumah->surveyor;

        // 2. Surveyor mengisi 7 komponen kelayakan beserta foto bukti
        $survei = SurveiKelayakan::create([
            'rumah_id'       => $rumah->id,
            'surveyor_id'    => $surveyor->id,
            'tanggal_survei' => '2026-10-01',
        ]);

        $komponenPayload = [];
        foreach (KomponenPenilaian::orderBy('urutan')->get() as $komp) {
            $opsi = OpsiKondisi::where('komponen_id', $komp->id)->first();
            $sk = SurveiKomponen::create([
                'survei_id'       => $survei->id,
                'komponen_id'     => $komp->id,
                'opsi_kondisi_id' => $opsi?->id,
                'catatan'         => 'Kondisi komponen perlu perbaikan segera',
            ]);
            SurveiFoto::create([
                'survei_komponen_id' => $sk->id,
                'path_file'          => "survei/{$sk->id}/bukti.jpg",
                'nama_asli'          => 'bukti.jpg',
                'mime_type'          => 'image/jpeg',
                'ukuran_byte'        => 12000,
            ]);
            $komponenPayload[$komp->id] = [
                'opsi_kondisi_id' => $opsi?->id,
                'catatan'         => 'Kondisi komponen perlu perbaikan segera',
            ];
        }

        // Surveyor mengirimkan survei -> status menjadi Diajukan
        $this->actingAs($surveyor)
            ->put(route('survei.update', [$rumah, $survei]), [
                'komponen' => $komponenPayload,
                'action'   => 'submit',
            ])
            ->assertRedirect();
        $this->assertSame(RumahWarga::STATUS_DIAJUKAN, $rumah->fresh()->status);

        // 3. Verifikator meninjau dan menetapkan Tidak Layak Huni -> Penerima Bantuan
        $this->actingAs($verifikator)
            ->post(route('verifikator.survei.tetapkan-kategori', $rumah), [
                'kategori' => 'tidak_layak_huni',
                'catatan'  => 'Kondisi atap dan struktur rusak berat sesuai dokumen lapangan.',
            ])
            ->assertRedirect();
        $this->assertSame(RumahWarga::STATUS_PENERIMA_BANTUAN, $rumah->fresh()->status);

        // 4. Verifikator mencatat penyaluran bantuan -> Dalam Renovasi
        $this->actingAs($verifikator)
            ->post(route('bantuan.salurkan.store', $rumah), [
                'tanggal_bantuan' => '2026-10-05',
                'jenis_bantuan'   => 'Bantuan Renovasi Rumah',
                'sumber_program'  => 'APBN',
                'nominal'         => 20000000,
                'nomor_sk'        => 'SK/RTLH/2026/0099',
            ])
            ->assertRedirect(route('bantuan.index'));
        $this->assertSame(RumahWarga::STATUS_DALAM_RENOVASI, $rumah->fresh()->status);

        // 5. Surveyor melaporkan progres renovasi bertahap hingga 100%
        $this->actingAs($surveyor)
            ->post(route('bantuan.progres.store', $rumah), [
                'tahap_pekerjaan' => 'Pekerjaan Struktur & Atap',
                'persentase'      => 50,
                'tanggal_progres' => '2026-10-12',
                'catatan'         => 'Perbaikan rangka atap selesai',
            ])
            ->assertRedirect(route('bantuan.progres.index', $rumah));

        $this->actingAs($surveyor)
            ->post(route('bantuan.progres.store', $rumah), [
                'tahap_pekerjaan' => 'Finishing',
                'persentase'      => 100,
                'tanggal_progres' => '2026-10-25',
                'catatan'         => 'Seluruh pekerjaan renovasi telah tuntas 100%',
            ])
            ->assertRedirect(route('bantuan.progres.index', $rumah));

        // 6. Verifikator meninjau penyelesaian dan menetapkan status Selesai
        $this->actingAs($verifikator)
            ->post(route('bantuan.selesai', $rumah), [
                'catatan' => 'Verifikasi akhir selesai, dokumentasi lengkap.',
            ])
            ->assertRedirect(route('bantuan.show', $rumah));

        $this->assertSame(RumahWarga::STATUS_SELESAI, $rumah->fresh()->status);
        $this->assertDatabaseHas('riwayat_status', [
            'rumah_id'  => $rumah->id,
            'status_ke' => RumahWarga::STATUS_SELESAI,
        ]);
    }

    /**
     * SCRUM-141: Test policy akses role dan wilayah.
     */
    public function test_policy_akses_role_dan_pembatasan_wilayah_surveyor(): void
    {
        $admin = $this->buatUser('admin');
        $verifikator = $this->buatUser('verifikator');
        $pimpinan = $this->buatUser('pimpinan');

        $rumahA = $this->buatRumah(RumahWarga::STATUS_DRAF, 'Warga Wilayah A');
        $rumahB = $this->buatRumah(RumahWarga::STATUS_DRAF, 'Warga Wilayah B');
        $surveyorA = $rumahA->surveyor;

        // Surveyor A hanya boleh melihat rumah di wilayah A, ditolak di wilayah B
        $this->assertTrue(Gate::forUser($surveyorA)->allows('view', $rumahA));
        $this->assertFalse(Gate::forUser($surveyorA)->allows('view', $rumahB));

        // Hanya Admin yang boleh membuat dan mengubah data rumah saat berstatus Draf
        $this->assertTrue(Gate::forUser($admin)->allows('create', RumahWarga::class));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $rumahA));
        $this->assertFalse(Gate::forUser($surveyorA)->allows('create', RumahWarga::class));
        $this->assertFalse(Gate::forUser($verifikator)->allows('create', RumahWarga::class));
        $this->assertFalse(Gate::forUser($pimpinan)->allows('update', $rumahA));
    }

    /**
     * SCRUM-142: Test StatusWorkflow.
     */
    public function test_status_workflow_menolak_lompatan_status_ilegal(): void
    {
        $workflow = app(StatusWorkflow::class);
        $rumah = $this->buatRumah(RumahWarga::STATUS_DRAF, 'Warga Uji Workflow');
        $verifikator = $this->buatUser('verifikator');

        $this->expectException(InvalidStatusTransitionException::class);
        $workflow->selesaikan($rumah, 'Coba langsung selesai dari draf', $verifikator);
    }

    /**
     * SCRUM-143: Cek waktu muat halaman daftar dan detail (NFR-08).
     */
    public function test_waktu_muat_halaman_daftar_dan_detail_memenuhi_target_nfr08(): void
    {
        $verifikator = $this->buatUser('verifikator');
        $rumah = $this->buatRumah(RumahWarga::STATUS_DALAM_RENOVASI, 'Warga Uji Performa');
        $bantuan = $this->buatBantuan($rumah, '2026-10-05');
        $this->buatProgres($bantuan, 60, '2026-10-15');

        $endpoints = [
            route('rumah.index'),
            route('rumah.show', $rumah),
            route('bantuan.index'),
            route('bantuan.penerima.show', $rumah),
            route('bantuan.show', $rumah),
            route('bantuan.rekap'),
        ];

        foreach ($endpoints as $url) {
            $start = microtime(true);
            $this->actingAs($verifikator)->get($url)->assertOk();
            $elapsedMs = (microtime(true) - $start) * 1000;

            // NFR-08: Waktu respons halaman daftar & detail di bawah 2000 ms
            $this->assertLessThan(2000, $elapsedMs, "Halaman {$url} melebihi batas waktu muat NFR-08 ({$elapsedMs} ms).");
        }
    }
}
