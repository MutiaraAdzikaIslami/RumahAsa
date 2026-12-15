<?php

namespace App\Modules\Bantuan\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KomponenPenilaian;
use App\Models\RumahWarga;
use App\Models\TemplateTahapRenovasi;
use App\Modules\Bantuan\Services\TemplateRenovasiService;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

/**
 * Menu Admin "Kelola Data Bantuan":
 * Mengelola master template tahapan renovasi (estimasi hari per tahap berbasis komponen survei)
 * serta memantau kesesuaian jadwal estimasi rumah penerima bantuan.
 */
class KelolaDataBantuanController extends Controller
{
    public function __construct(
        private readonly TemplateRenovasiService $templateService,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function index()
    {
        $templates = $this->templateService->semuaMaster();
        $komponenList = KomponenPenilaian::orderBy('urutan')->get(['kode', 'nama']);
        $komponenMap = $komponenList->pluck('nama', 'kode')->all();

        $totalHariAktif = (int) $templates->where('is_aktif', true)->sum('estimasi_hari');
        $totalTahapAktif = $templates->where('is_aktif', true)->count();

        $daftarRumah = RumahWarga::query()
            ->with(['wilayah', 'surveyor', 'penerimaBantuan', 'tahapRenovasi', 'survei.komponenSurvei.komponen', 'survei.komponenSurvei.opsiKondisi'])
            ->whereIn('status', [
                RumahWarga::STATUS_PENERIMA_BANTUAN,
                RumahWarga::STATUS_DALAM_RENOVASI,
                RumahWarga::STATUS_SELESAI,
            ])
            ->latest('updated_at')
            ->limit(25)
            ->get()
            ->map(function (RumahWarga $rumah) {
                $jadwal = $this->templateService->hitungJadwalTahapan($rumah, $rumah->jadwal_progres_mulai);
                $rentangHari = ($rumah->jadwal_progres_mulai && $rumah->jadwal_progres_selesai)
                    ? (int) $rumah->jadwal_progres_mulai->diffInDays($rumah->jadwal_progres_selesai) + 1
                    : null;
                $rumah->ringkasan_template = [
                    'jumlah_tahap' => count($jadwal['items']),
                    'total_hari'   => $jadwal['total_hari'],
                    'rentang_hari' => $rentangHari,
                    'cukup'        => $rentangHari !== null ? ($rentangHari >= $jadwal['total_hari']) : false,
                ];

                return $rumah;
            });

        return view('bantuan.kelola.index', compact(
            'templates',
            'komponenList',
            'komponenMap',
            'totalHariAktif',
            'totalTahapAktif',
            'daftarRumah'
        ));
    }

    public function storeTemplate(Request $request)
    {
        $data = $request->validate([
            'nama_tahap'    => 'required|string|max:120',
            'komponen_kode' => 'nullable|string|max:50|exists:komponen_penilaian,kode',
            'estimasi_hari' => 'required|integer|min:1|max:365',
            'urutan'        => 'required|integer|min:1|max:99',
            'is_wajib'      => 'nullable|boolean',
            'is_aktif'      => 'nullable|boolean',
            'deskripsi'     => 'nullable|string|max:500',
        ]);

        $baseKode = Str::slug($data['nama_tahap'], '_');
        $kode = $baseKode ?: 'tahap_kustom';
        $suffix = 1;
        while (TemplateTahapRenovasi::where('kode', $kode)->exists()) {
            $kode = ($baseKode ?: 'tahap_kustom').'_'.(++$suffix);
        }

        $template = TemplateTahapRenovasi::create([
            'kode'          => $kode,
            'nama_tahap'    => trim($data['nama_tahap']),
            'komponen_kode' => $data['komponen_kode'] ?: null,
            'estimasi_hari' => (int) $data['estimasi_hari'],
            'urutan'        => (int) $data['urutan'],
            'is_wajib'      => $request->boolean('is_wajib', empty($data['komponen_kode'])),
            'is_aktif'      => $request->boolean('is_aktif', true),
            'deskripsi'     => $data['deskripsi'] ? trim($data['deskripsi']) : null,
        ]);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['TEMPLATE_TAHAP_CREATE'],
            entitas:   'template_tahap_renovasi',
            entitasId: $template->id,
            dataBaru:  $template->only(['kode', 'nama_tahap', 'komponen_kode', 'estimasi_hari', 'urutan', 'is_wajib', 'is_aktif']),
        );

        return redirect()->route('kelola-bantuan.index')
            ->with('success', "Template tahap \"{$template->nama_tahap}\" ({$template->estimasi_hari} hari) berhasil ditambahkan.");
    }

    public function updateTemplate(Request $request, TemplateTahapRenovasi $template)
    {
        $data = $request->validate([
            'nama_tahap'    => 'required|string|max:120',
            'estimasi_hari' => 'required|integer|min:1|max:365',
            'urutan'        => 'required|integer|min:1|max:99',
            'is_wajib'      => 'nullable|boolean',
            'is_aktif'      => 'nullable|boolean',
            'deskripsi'     => 'nullable|string|max:500',
        ]);

        $dataLama = $template->only(['nama_tahap', 'estimasi_hari', 'urutan', 'is_wajib', 'is_aktif', 'deskripsi']);

        $template->update([
            'nama_tahap'    => trim($data['nama_tahap']),
            'estimasi_hari' => (int) $data['estimasi_hari'],
            'urutan'        => (int) $data['urutan'],
            'is_wajib'      => $request->has('is_wajib') ? $request->boolean('is_wajib') : $template->is_wajib,
            'is_aktif'      => $request->has('is_aktif') ? $request->boolean('is_aktif') : $template->is_aktif,
            'deskripsi'     => array_key_exists('deskripsi', $data) ? ($data['deskripsi'] ? trim($data['deskripsi']) : null) : $template->deskripsi,
        ]);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['TEMPLATE_TAHAP_UPDATE'],
            entitas:   'template_tahap_renovasi',
            entitasId: $template->id,
            dataLama:  $dataLama,
            dataBaru:  $template->only(['nama_tahap', 'estimasi_hari', 'urutan', 'is_wajib', 'is_aktif', 'deskripsi']),
        );

        return redirect()->route('kelola-bantuan.index')
            ->with('success', "Estimasi tahap \"{$template->nama_tahap}\" berhasil diperbarui menjadi {$template->estimasi_hari} hari.");
    }

    public function destroyTemplate(TemplateTahapRenovasi $template)
    {
        $kodeBawaan = ['persiapan', 'struktur', 'atap', 'dinding', 'lantai', 'luas_ruang', 'pencahayaan', 'sanitasi', 'finishing'];
        if (in_array($template->kode, $kodeBawaan, true)) {
            return redirect()->route('kelola-bantuan.index')
                ->with('warning', 'Template bawaan standar RTLH tidak dapat dihapus permanen. Ubah statusnya menjadi nonaktif jika tidak digunakan.');
        }

        $dataLama = $template->only(['kode', 'nama_tahap', 'komponen_kode', 'estimasi_hari', 'urutan']);
        $nama = $template->nama_tahap;
        $id = $template->id;
        $template->delete();

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['TEMPLATE_TAHAP_DELETE'],
            entitas:   'template_tahap_renovasi',
            entitasId: $id,
            dataLama:  $dataLama,
        );

        return redirect()->route('kelola-bantuan.index')
            ->with('success', "Template tahap \"{$nama}\" berhasil dihapus.");
    }
}
