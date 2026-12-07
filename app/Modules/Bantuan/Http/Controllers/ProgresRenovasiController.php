<?php

namespace App\Modules\Bantuan\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PenerimaBantuan;
use App\Models\ProgresFoto;
use App\Models\ProgresRenovasi;
use App\Models\RumahWarga;
use App\Modules\Bantuan\Services\AturanProgres;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\FotoStorageService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * CRUD progres renovasi (FR-22 & FR-23: Surveyor & Verifikator).
 */
class ProgresRenovasiController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly AturanProgres $aturan,
        private readonly FotoStorageService $fotoService,
    ) {
    }

    public function index(RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);

        $bantuan = $this->bantuan($rumah);
        $daftar = $bantuan->progres()->with('fotos')->orderBy('tanggal_progres', 'desc')->orderBy('id', 'desc')->get();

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
        ]);
    }

    public function create(RumahWarga $rumah)
    {
        $this->pastikanSurveyorBerwenang($rumah);
        $bantuan = $this->bantuan($rumah);

        return view('bantuan.progres.form', ['rumah' => $rumah, 'bantuan' => $bantuan, 'progres' => null]);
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

        return view('bantuan.progres.form', compact('rumah', 'bantuan', 'progres'));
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
        $data = $request->validate([
            'tahap_pekerjaan' => 'required|string|max:150',
            'persentase'      => 'required|integer|between:0,100',
            'tanggal_progres' => 'required|date_format:Y-m-d',
            'catatan'         => 'nullable|string|max:1000',
            'foto'            => 'nullable',
            'foto.*'          => 'nullable|image|max:5120',
        ]);
        $data['persentase'] = (int) $data['persentase'];
        unset($data['foto']);

        return $data;
    }

    private function tolak(PenerimaBantuan $bantuan, array $data, ?int $abaikanId = null): ?string
    {
        return $this->aturan->periksaUbah($bantuan)
            ?? $this->aturan->periksaNilai($bantuan, $data['persentase'], $data['tanggal_progres'], $abaikanId);
    }
}
