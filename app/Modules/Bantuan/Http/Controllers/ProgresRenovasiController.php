<?php

namespace App\Modules\Bantuan\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PenerimaBantuan;
use App\Models\ProgresFoto;
use App\Models\ProgresRenovasi;
use App\Models\RumahTahapRenovasi;
use App\Models\RumahWarga;
use App\Modules\Bantuan\Services\AturanProgres;
use App\Modules\Bantuan\Services\TemplateRenovasiService;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\FotoStorageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * CRUD progres renovasi (FR-22 & FR-23: Surveyor & Verifikator).
 */
class ProgresRenovasiController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly AturanProgres $aturan,
        private readonly FotoStorageService $fotoService,
        private readonly TemplateRenovasiService $templateService,
    ) {
    }

    public function index(RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);

        $bantuan = $this->bantuan($rumah);
        $daftar = $bantuan->progres()->with('fotos')->orderBy('tanggal_progres', 'desc')->orderBy('id', 'desc')->get();

        // Pastikan rumah sudah memiliki salinan tahapan renovasi (diturunkan dari hasil survei jika belum ada)
        $this->templateService->sinkronkanTemplateUntukRumah($rumah);
        $jadwalTahapan = $this->templateService->hitungJadwalTahapan($rumah, $rumah->jadwal_progres_mulai);
        $opsiTahapCombobox = collect($jadwalTahapan['items'])->pluck('nama_tahap')->unique()->values()->all();

        $daftarRumahRenovasi = RumahWarga::whereIn('status', [
            RumahWarga::STATUS_DALAM_RENOVASI,
            RumahWarga::STATUS_PENERIMA_BANTUAN,
        ])
            ->when(auth()->user()?->isSurveyor(), fn ($q) => $q->where('surveyor_id', auth()->id()))
            ->orderBy('nama_kepala_keluarga')
            ->get();

        return view('bantuan.progres.index', [
            'rumah'               => $rumah,
            'bantuan'             => $bantuan,
            'daftar'              => $daftar,
            'daftarRumahRenovasi' => $daftarRumahRenovasi,
            'jadwalTahapan'       => $jadwalTahapan,
            'opsiTahapCombobox'   => $opsiTahapCombobox,
        ]);
    }

    public function create(RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);

        $this->templateService->sinkronkanTemplateUntukRumah($rumah);
        $jadwalTahapan = $this->templateService->hitungJadwalTahapan($rumah, $rumah->jadwal_progres_mulai);
        $opsiTahapCombobox = collect($jadwalTahapan['items'])->pluck('nama_tahap')->unique()->values()->all();

        return view('bantuan.progres.form', [
            'rumah'             => $rumah,
            'bantuan'           => $bantuan,
            'progres'           => null,
            'jadwalTahapan'     => $jadwalTahapan,
            'opsiTahapCombobox' => $opsiTahapCombobox,
        ]);
    }

    public function store(Request $request, RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);
        $data    = $this->validasi($request);

        if ($error = $this->tolak($bantuan, $data)) {
            return back()->withErrors(['persentase' => $error])->withInput();
        }

        $alasanAnomali = $rumah->evaluasiAnomaliProgres($data['tanggal_progres'], $data['persentase']);
        $isAnomali = $alasanAnomali !== null;

        $progres = $bantuan->progres()->create($data + [
            'is_di_luar_jadwal'  => $isAnomali,
            'keterangan_anomali' => $alasanAnomali,
        ]);

        $this->simpanFotoUpload($request, $bantuan, $progres);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['PROGRES_CREATE'],
            entitas:   'progres_renovasi',
            entitasId: $progres->id,
            dataBaru:  $data + [
                'rumah_id'               => $rumah->id,
                'kode_registrasi'        => $rumah->kode_registrasi,
                'nama_kepala_keluarga'   => $rumah->nama_kepala_keluarga,
                'is_di_luar_jadwal'      => $isAnomali,
                'keterangan_anomali'     => $alasanAnomali,
                'jadwal_progres_mulai'   => $rumah->jadwal_progres_mulai?->format('Y-m-d'),
                'jadwal_progres_selesai' => $rumah->jadwal_progres_selesai?->format('Y-m-d'),
            ],
            isAnomali: $isAnomali,
        );

        $redirect = redirect()->route('bantuan.progres.index', $rumah)
            ->with('success', 'Progres renovasi ditambahkan.');

        if ($isAnomali) {
            $redirect->with('warning', 'Pengisian progres dilakukan di luar jadwal estimasi dan telah ditandai sebagai aktivitas anomali pada Audit Log Admin.');
        }

        return $redirect;
    }

    public function edit(RumahWarga $rumah, ProgresRenovasi $progres)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);
        $this->pastikanMilik($bantuan, $progres);

        $this->templateService->sinkronkanTemplateUntukRumah($rumah);
        $jadwalTahapan = $this->templateService->hitungJadwalTahapan($rumah, $rumah->jadwal_progres_mulai);
        $opsiTahapCombobox = collect($jadwalTahapan['items'])->pluck('nama_tahap')->unique()->values()->all();

        return view('bantuan.progres.form', compact('rumah', 'bantuan', 'progres', 'jadwalTahapan', 'opsiTahapCombobox'));
    }

    public function update(Request $request, RumahWarga $rumah, ProgresRenovasi $progres)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);
        $this->pastikanMilik($bantuan, $progres);
        $data = $this->validasi($request);

        if ($error = $this->tolak($bantuan, $data, $progres->id)) {
            return back()->withErrors(['persentase' => $error])->withInput();
        }

        $alasanAnomali = $rumah->evaluasiAnomaliProgres($data['tanggal_progres'], $data['persentase']);
        $isAnomali = $alasanAnomali !== null;

        $dataLama = $progres->only([
            'tahap_pekerjaan',
            'persentase',
            'tanggal_progres',
            'catatan',
            'is_di_luar_jadwal',
            'keterangan_anomali',
        ]);
        $progres->update($data + [
            'is_di_luar_jadwal'  => $isAnomali,
            'keterangan_anomali' => $alasanAnomali,
        ]);

        $this->simpanFotoUpload($request, $bantuan, $progres);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['PROGRES_UPDATE'],
            entitas:   'progres_renovasi',
            entitasId: $progres->id,
            dataBaru:  $data + [
                'rumah_id'               => $rumah->id,
                'kode_registrasi'        => $rumah->kode_registrasi,
                'nama_kepala_keluarga'   => $rumah->nama_kepala_keluarga,
                'is_di_luar_jadwal'      => $isAnomali,
                'keterangan_anomali'     => $alasanAnomali,
                'jadwal_progres_mulai'   => $rumah->jadwal_progres_mulai?->format('Y-m-d'),
                'jadwal_progres_selesai' => $rumah->jadwal_progres_selesai?->format('Y-m-d'),
            ],
            dataLama:  $dataLama,
            isAnomali: $isAnomali,
        );

        $redirect = redirect()->route('bantuan.progres.index', $rumah)
            ->with('success', 'Progres renovasi diperbarui.');

        if ($isAnomali) {
            $redirect->with('warning', 'Perubahan progres berada di luar jadwal estimasi dan ditandai sebagai aktivitas anomali pada Audit Log Admin.');
        }

        return $redirect;
    }

    public function destroy(RumahWarga $rumah, ProgresRenovasi $progres)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);
        $this->pastikanMilik($bantuan, $progres);

        if ($error = $this->aturan->periksaUbah($bantuan)) {
            return back()->withErrors(['progres' => $error]);
        }

        $dataLama = $progres->only(['tahap_pekerjaan', 'persentase', 'tanggal_progres', 'catatan']);
        $progres->delete();

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['PROGRES_DELETE'],
            entitas:   'progres_renovasi',
            entitasId: $progres->id,
            dataLama:  $dataLama,
        );

        return redirect()->route('bantuan.progres.index', $rumah)->with('success', 'Progres renovasi dihapus.');
    }

    public function showFoto(ProgresFoto $foto)
    {
        return $this->fotoService->sajikan($foto->path_file);
    }

    /**
     * Surveyor menyesuaikan template tahapan renovasi khusus untuk rumah ini di lapangan
     * (tidak mengubah master template global milik Admin).
     */
    public function updateTemplate(Request $request, RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);

        if ($error = $this->aturan->periksaUbah($bantuan)) {
            return back()->withErrors(['template' => $error]);
        }

        $validated = $request->validate([
            'tahap'                       => 'required|array|min:1',
            'tahap.*.nama_tahap'          => 'required|string|max:120',
            'tahap.*.estimasi_hari'       => 'required|integer|min:1|max:365',
            'tahap.*.komponen_kode'       => 'nullable|string|max:50',
            'tahap.*.template_id'         => 'nullable|integer',
            'tahap.*.catatan_penyesuaian' => 'nullable|string|max:300',
        ], [
            'tahap.required'                 => 'Minimal harus terdapat 1 tahapan renovasi.',
            'tahap.*.nama_tahap.required'    => 'Nama tahap renovasi wajib diisi.',
            'tahap.*.estimasi_hari.required' => 'Estimasi durasi hari tiap tahap wajib diisi.',
            'tahap.*.estimasi_hari.min'      => 'Estimasi durasi tiap tahap minimal 1 hari.',
        ]);

        $items = collect($validated['tahap'])->values();
        $totalHariBaru = (int) $items->sum(fn ($row) => (int) $row['estimasi_hari']);

        // Validasi terhadap rentang Jadwal Estimasi rumah jika sudah ditetapkan
        if ($rumah->jadwal_progres_mulai && $rumah->jadwal_progres_selesai) {
            if ($errorJadwal = $this->templateService->validasiRentangJadwal(
                $rumah,
                $rumah->jadwal_progres_mulai->format('Y-m-d'),
                $rumah->jadwal_progres_selesai->format('Y-m-d'),
                $totalHariBaru
            )) {
                return back()->withErrors(['template' => $errorJadwal])->withInput();
            }
        }

        $dataLama = $rumah->tahapRenovasi()
            ->get(['nama_tahap', 'estimasi_hari', 'urutan', 'komponen_kode', 'sumber'])
            ->toArray();

        DB::transaction(function () use ($rumah, $items) {
            $rumah->tahapRenovasi()->delete();
            foreach ($items as $idx => $row) {
                $rumah->tahapRenovasi()->create([
                    'template_id'         => ! empty($row['template_id']) ? (int) $row['template_id'] : null,
                    'komponen_kode'       => ! empty($row['komponen_kode']) ? $row['komponen_kode'] : null,
                    'nama_tahap'          => trim((string) $row['nama_tahap']),
                    'estimasi_hari'       => (int) $row['estimasi_hari'],
                    'urutan'              => $idx + 1,
                    'sumber'              => RumahTahapRenovasi::SUMBER_CUSTOM_SURVEYOR,
                    'catatan_penyesuaian' => ! empty($row['catatan_penyesuaian']) ? trim((string) $row['catatan_penyesuaian']) : null,
                ]);
            }
        });

        $dataBaru = $rumah->tahapRenovasi()
            ->get(['nama_tahap', 'estimasi_hari', 'urutan', 'komponen_kode', 'sumber'])
            ->toArray();

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['RUMAH_TAHAP_UPDATE'],
            entitas:   'rumah_tahap_renovasi',
            entitasId: $rumah->id,
            dataLama:  ['rumah_id' => $rumah->id, 'tahapan' => $dataLama],
            dataBaru:  ['rumah_id' => $rumah->id, 'total_hari' => $totalHariBaru, 'tahapan' => $dataBaru],
        );

        return redirect()->route('bantuan.progres.index', $rumah)
            ->with('success', "Template tahapan renovasi khusus rumah ini berhasil diperbarui ({$items->count()} tahap, total {$totalHariBaru} hari).");
    }

    /**
     * Kembalikan tahapan renovasi rumah ini ke turunan otomatis hasil survei + master template Admin.
     */
    public function resetTemplate(RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);

        if ($error = $this->aturan->periksaUbah($bantuan)) {
            return back()->withErrors(['template' => $error]);
        }

        $dataLama = $rumah->tahapRenovasi()
            ->get(['nama_tahap', 'estimasi_hari', 'urutan'])
            ->toArray();

        $tahapanBaru = $this->templateService->sinkronkanTemplateUntukRumah($rumah, true);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['RUMAH_TAHAP_UPDATE'],
            entitas:   'rumah_tahap_renovasi',
            entitasId: $rumah->id,
            dataLama:  ['rumah_id' => $rumah->id, 'tahapan' => $dataLama],
            dataBaru:  ['rumah_id' => $rumah->id, 'aksi_khusus' => 'reset_ke_hasil_survei', 'jumlah_tahap' => $tahapanBaru->count()],
        );

        return redirect()->route('bantuan.progres.index', $rumah)
            ->with('success', 'Template tahapan renovasi dikembalikan sesuai hasil survei dan master Admin.');
    }

    private function simpanFotoUpload(Request $request, PenerimaBantuan $bantuan, ProgresRenovasi $progres): void
    {
        $files = $request->file('foto');
        if (!$files) {
            return;
        }

        $files = is_array($files) ? $files : [$files];
        foreach ($files as $file) {
            if ($file && $file->isValid()) {
                $dir = "progres-foto/{$bantuan->id}/{$progres->id}";
                $currentCount = $progres->fotos()->count();
                $res = $this->fotoService->simpan($file, $dir, $currentCount);
                $progres->fotos()->create([
                    'path_file' => $res['path_file'],
                ]);
            }
        }
    }

    private function bantuan(RumahWarga $rumah): PenerimaBantuan
    {
        $bantuan = $rumah->penerimaBantuan;
        abort_unless($bantuan, 404);

        return $bantuan;
    }

    private function pastikanSurveyorBerwenang(RumahWarga $rumah): void
    {
        $user = auth()->user();
        if ($user?->isSurveyor() && (int) $rumah->surveyor_id !== (int) $user->id) {
            abort(403, 'Anda hanya dapat mengakses progres renovasi untuk rumah yang ditugaskan kepada Anda.');
        }
    }

    private function pastikanMilik(PenerimaBantuan $bantuan, ProgresRenovasi $progres): void
    {
        abort_unless($progres->penerima_bantuan_id === $bantuan->id, 404);
    }

    private function validasi(Request $request): array
    {
        $isLainnya = $request->input('tahap_pekerjaan') === '__lainnya__';

        $data = $request->validate([
            'tahap_pekerjaan'        => 'required|string|max:150',
            'tahap_pekerjaan_custom' => $isLainnya ? 'required|string|max:150' : 'nullable|string|max:150',
            'persentase'             => 'required|integer|between:0,100',
            'tanggal_progres'        => 'required|date_format:Y-m-d',
            'catatan'                => 'nullable|string|max:1000',
            'foto'                   => 'nullable',
            'foto.*'                 => 'nullable|image|max:5120',
        ], [
            'tahap_pekerjaan_custom.required' => 'Tuliskan nama tahap pekerjaan kustom saat memilih opsi Lainnya.',
        ]);

        if ($isLainnya) {
            $data['tahap_pekerjaan'] = trim((string) $data['tahap_pekerjaan_custom']);
        }
        unset($data['tahap_pekerjaan_custom'], $data['foto']);

        $data['persentase'] = (int) $data['persentase'];

        return $data;
    }

    private function tolak(PenerimaBantuan $bantuan, array $data, ?int $abaikanId = null): ?string
    {
        return $this->aturan->periksaUbah($bantuan)
            ?? $this->aturan->periksaNilai($bantuan, $data['persentase'], $data['tanggal_progres'], $abaikanId);
    }
}
