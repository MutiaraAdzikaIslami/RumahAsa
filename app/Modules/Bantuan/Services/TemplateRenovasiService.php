<?php

namespace App\Modules\Bantuan\Services;

use App\Models\RumahTahapRenovasi;
use App\Models\RumahWarga;
use App\Models\TemplateTahapRenovasi;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Layanan manajemen template tahapan renovasi berbasis hasil survei,
 * akumulasi estimasi hari, perhitungan rentang tanggal otomatis per tahap,
 * dan validasi kecukupan rentang Jadwal Estimasi Progres Renovasi.
 */
class TemplateRenovasiService
{
    /**
     * Daftar master template aktif milik Admin, urut berdasarkan urutan.
     */
    public function masterAktif(): Collection
    {
        TemplateTahapRenovasi::ensureSeeded();

        return TemplateTahapRenovasi::query()
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    /**
     * Semua master template (aktif & nonaktif) untuk menu Admin "Kelola Data Bantuan".
     */
    public function semuaMaster(): Collection
    {
        TemplateTahapRenovasi::ensureSeeded();

        return TemplateTahapRenovasi::query()
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();
    }

    /**
     * Ambil kode komponen survei yang memiliki kondisi selain "Baik/Memadai/Layak" (urutan > 1).
     * Mengembalikan ['has_survei' => bool, 'komponen_rusak' => array<string, string>].
     */
    public function analisisHasilSurvei(RumahWarga $rumah): array
    {
        $survei = $rumah->survei()
            ->with(['komponenSurvei.komponen', 'komponenSurvei.opsiKondisi'])
            ->latest('id')
            ->first();

        if (! $survei) {
            return [
                'has_survei'     => false,
                'komponen_rusak' => [],
            ];
        }

        $terisi = $survei->komponenSurvei->filter(fn ($sk) => $sk->opsiKondisi !== null);
        if ($terisi->isEmpty()) {
            return [
                'has_survei'     => false,
                'komponen_rusak' => [],
            ];
        }

        $rusak = [];
        foreach ($terisi as $sk) {
            $komponen = $sk->komponen;
            $opsi = $sk->opsiKondisi;
            if (! $komponen || ! $opsi) {
                continue;
            }

            // Opsi kondisi urutan 1 = Baik / Memadai / Layak (tidak perlu perbaikan)
            $isNormal = (int) $opsi->urutan === 1
                || in_array(strtolower((string) $opsi->kode), ['baik', 'memadai', 'layak'], true);

            if (! $isNormal) {
                $rusak[$komponen->kode] = $opsi->label;
            }
        }

        return [
            'has_survei'     => true,
            'komponen_rusak' => $rusak,
        ];
    }

    /**
     * Susun daftar tahapan renovasi untuk sebuah rumah.
     * - Jika rumah sudah memiliki template khusus di `rumah_tahap_renovasi`, gunakan itu (mempertahankan editan Surveyor).
     * - Jika belum, turunkan otomatis dari hasil survei + master template Admin.
     * - Jika rumah belum disurvei (mis. saat input rumah baru oleh Admin), gunakan seluruh master template aktif standar.
     *
     * @return Collection<int, object>
     */
    public function rencanaTahapanUntukRumah(?RumahWarga $rumah = null): Collection
    {
        $master = $this->masterAktif();

        if (! $rumah || ! $rumah->exists) {
            return $master->values()->map(fn (TemplateTahapRenovasi $t, int $idx) => (object) [
                'id'                  => null,
                'template_id'         => $t->id,
                'komponen_kode'       => $t->komponen_kode,
                'nama_tahap'          => $t->nama_tahap,
                'estimasi_hari'       => max(1, (int) $t->estimasi_hari),
                'urutan'              => $idx + 1,
                'sumber'              => RumahTahapRenovasi::SUMBER_DEFAULT,
                'kondisi_survei'      => null,
                'catatan_penyesuaian' => null,
            ]);
        }

        $existing = $rumah->tahapRenovasi()->get();
        $analisis = $this->analisisHasilSurvei($rumah);
        $rusakMap = $analisis['komponen_rusak'];

        if ($existing->isNotEmpty()) {
            return $existing->values()->map(fn (RumahTahapRenovasi $row, int $idx) => (object) [
                'id'                  => $row->id,
                'template_id'         => $row->template_id,
                'komponen_kode'       => $row->komponen_kode,
                'nama_tahap'          => $row->nama_tahap,
                'estimasi_hari'       => max(1, (int) $row->estimasi_hari),
                'urutan'              => $idx + 1,
                'sumber'              => $row->sumber,
                'kondisi_survei'      => $row->komponen_kode ? ($rusakMap[$row->komponen_kode] ?? null) : null,
                'catatan_penyesuaian' => $row->catatan_penyesuaian,
            ]);
        }

        return $this->turunkanDariMaster($master, $analisis);
    }

    /**
     * Turunkan tahapan dari master Admin berdasarkan hasil survei.
     */
    private function turunkanDariMaster(Collection $master, array $analisis): Collection
    {
        $hasSurvei = $analisis['has_survei'];
        $rusakMap = $analisis['komponen_rusak'];

        if (! $hasSurvei) {
            return $master->values()->map(fn (TemplateTahapRenovasi $t, int $idx) => (object) [
                'id'                  => null,
                'template_id'         => $t->id,
                'komponen_kode'       => $t->komponen_kode,
                'nama_tahap'          => $t->nama_tahap,
                'estimasi_hari'       => max(1, (int) $t->estimasi_hari),
                'urutan'              => $idx + 1,
                'sumber'              => RumahTahapRenovasi::SUMBER_DEFAULT,
                'kondisi_survei'      => null,
                'catatan_penyesuaian' => null,
            ]);
        }

        $selected = $master->filter(function (TemplateTahapRenovasi $t) use ($rusakMap) {
            if ($t->is_wajib) {
                return true;
            }
            if ($t->komponen_kode && array_key_exists($t->komponen_kode, $rusakMap)) {
                return true;
            }

            return false;
        })->values();

        // Fallback aman jika tidak ada tahap terpilih sama sekali
        if ($selected->isEmpty()) {
            $selected = $master->filter(fn (TemplateTahapRenovasi $t) => $t->is_wajib)->values();
        }

        return $selected->map(fn (TemplateTahapRenovasi $t, int $idx) => (object) [
            'id'                  => null,
            'template_id'         => $t->id,
            'komponen_kode'       => $t->komponen_kode,
            'nama_tahap'          => $t->nama_tahap,
            'estimasi_hari'       => max(1, (int) $t->estimasi_hari),
            'urutan'              => $idx + 1,
            'sumber'              => RumahTahapRenovasi::SUMBER_SURVEI,
            'kondisi_survei'      => $t->komponen_kode ? ($rusakMap[$t->komponen_kode] ?? null) : null,
            'catatan_penyesuaian' => null,
        ]);
    }

    /**
     * Simpan (atau reset ulang) salinan tahapan hasil survei ke tabel `rumah_tahap_renovasi`.
     * Tidak menimpa tahapan yang sudah diedit Surveyor kecuali `$paksaReset = true`.
     */
    public function sinkronkanTemplateUntukRumah(RumahWarga $rumah, bool $paksaReset = false): Collection
    {
        if (! $paksaReset && $rumah->tahapRenovasi()->exists()) {
            return $this->rencanaTahapanUntukRumah($rumah);
        }

        $master = $this->masterAktif();
        $analisis = $this->analisisHasilSurvei($rumah);
        $turunan = $this->turunkanDariMaster($master, $analisis);

        DB::transaction(function () use ($rumah, $turunan) {
            $rumah->tahapRenovasi()->delete();
            foreach ($turunan as $idx => $item) {
                $rumah->tahapRenovasi()->create([
                    'template_id'         => $item->template_id,
                    'komponen_kode'       => $item->komponen_kode,
                    'nama_tahap'          => $item->nama_tahap,
                    'estimasi_hari'       => max(1, (int) $item->estimasi_hari),
                    'urutan'              => $idx + 1,
                    'sumber'              => $item->sumber,
                    'catatan_penyesuaian' => null,
                ]);
            }
        });

        return $this->rencanaTahapanUntukRumah($rumah);
    }

    /**
     * Hitung jadwal tanggal otomatis berurutan untuk setiap tahap berdasarkan tanggal mulai estimasi.
     *
     * @return array{items: array<int, array<string, mixed>>, total_hari: int, tanggal_selesai_minimal: ?Carbon}
     */
    public function hitungJadwalTahapan(?RumahWarga $rumah, ?CarbonInterface $tanggalMulai = null, ?Collection $overrideTahapan = null): array
    {
        $tahapan = $overrideTahapan ?? $this->rencanaTahapanUntukRumah($rumah);
        $totalHari = 0;
        $cursor = $tanggalMulai ? Carbon::instance($tanggalMulai)->startOfDay() : null;
        $items = [];

        $count = $tahapan->count();
        foreach ($tahapan->values() as $idx => $t) {
            $durasi = max(1, (int) $t->estimasi_hari);
            $totalHari += $durasi;

            $mulaiTahap = null;
            $selesaiTahap = null;
            if ($cursor) {
                $mulaiTahap = $cursor->copy();
                $selesaiTahap = $cursor->copy()->addDays($durasi - 1);
                $cursor = $selesaiTahap->copy()->addDay();
            }

            $items[] = [
                'id'                    => $t->id ?? null,
                'template_id'           => $t->template_id ?? null,
                'komponen_kode'         => $t->komponen_kode ?? null,
                'nama_tahap'            => $t->nama_tahap,
                'estimasi_hari'         => $durasi,
                'urutan'                => $idx + 1,
                'sumber'                => $t->sumber ?? RumahTahapRenovasi::SUMBER_DEFAULT,
                'kondisi_survei'        => $t->kondisi_survei ?? null,
                'catatan_penyesuaian'   => $t->catatan_penyesuaian ?? null,
                'tanggal_mulai'         => $mulaiTahap?->format('Y-m-d'),
                'tanggal_selesai'       => $selesaiTahap?->format('Y-m-d'),
                'tanggal_mulai_label'   => $mulaiTahap ? $mulaiTahap->format('d M Y') : null,
                'tanggal_selesai_label' => $selesaiTahap ? $selesaiTahap->format('d M Y') : null,
                'target_persen'         => $count > 0 ? (int) round((($idx + 1) / $count) * 100) : 100,
            ];
        }

        $selesaiMinimal = ($tanggalMulai && $totalHari > 0)
            ? Carbon::instance($tanggalMulai)->startOfDay()->addDays($totalHari - 1)
            : null;

        return [
            'items'                   => $items,
            'total_hari'              => $totalHari,
            'tanggal_selesai_minimal' => $selesaiMinimal,
        ];
    }

    /**
     * Validasi kecukupan rentang jadwal estimasi terhadap akumulasi hari seluruh tahapan renovasi.
     * Mengembalikan pesan galat jika tidak mencukupi, atau null jika valid.
     */
    public function validasiRentangJadwal(?RumahWarga $rumah, string $mulaiStr, string $selesaiStr, ?int $overrideMinHari = null): ?string
    {
        $mulai = Carbon::parse($mulaiStr)->startOfDay();
        $selesai = Carbon::parse($selesaiStr)->startOfDay();

        if ($selesai->lt($mulai)) {
            return 'Tanggal selesai estimasi tidak boleh lebih awal dari tanggal mulai estimasi.';
        }

        $rentangHari = (int) $mulai->diffInDays($selesai) + 1;
        $jadwal = $this->hitungJadwalTahapan($rumah, $mulai);
        $minHari = $overrideMinHari ?? $jadwal['total_hari'];

        if ($minHari <= 0) {
            return null;
        }

        if ($rentangHari < $minHari) {
            $minimalSelesai = $mulai->copy()->addDays($minHari - 1)->format('d M Y');
            $jumlahTahap = count($jadwal['items']);

            return sprintf(
                'Rentang jadwal estimasi terlalu singkat (%d hari). Akumulasi kebutuhan renovasi untuk %d tahap memerlukan minimal %d hari (tanggal selesai paling cepat %s).',
                $rentangHari,
                $jumlahTahap,
                $minHari,
                $minimalSelesai
            );
        }

        return null;
    }

    /**
     * Daftar opsi tahap unik untuk Combobox (dari template rumah / master aktif).
     *
     * @return array<int, string>
     */
    public function opsiComboboxTahap(?RumahWarga $rumah = null): array
    {
        $tahapan = $this->rencanaTahapanUntukRumah($rumah);

        return $tahapan->pluck('nama_tahap')->unique()->values()->all();
    }
}
