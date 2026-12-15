<?php

namespace App\Modules\Survei\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KomponenPenilaian;
use App\Models\RumahWarga;
use App\Models\SurveiKelayakan;
use App\Models\SurveiKomponen;
use App\Modules\Bantuan\Services\TemplateRenovasiService;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Workflow\Services\StatusWorkflow;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class SurveiController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly StatusWorkflow $workflow,
        private readonly TemplateRenovasiService $templateService,
    ) {
    }

    public function create(RumahWarga $rumah)
    {
        abort_unless(
            (int) $rumah->surveyor_id === (int) auth()->id(),
            403,
            'Anda hanya dapat mengisi survei untuk rumah yang ditugaskan kepada Anda.'
        );

        $komponenList = KomponenPenilaian::with('opsiKondisi')->orderBy('urutan')->get();

        $survei = $rumah->survei()->first();
        if (!$survei) {
            $survei = SurveiKelayakan::create([
                'rumah_id'      => $rumah->id,
                'surveyor_id'    => auth()->id(),
                'tanggal_survei' => now(),
            ]);
            foreach ($komponenList as $k) {
                SurveiKomponen::create([
                    'survei_id'   => $survei->id,
                    'komponen_id' => $k->id,
                ]);
            }
        }

        $survei->load(['komponenSurvei.komponen.opsiKondisi', 'komponenSurvei.opsiKondisi', 'komponenSurvei.foto']);

        return view('survei.create', compact('rumah', 'survei', 'komponenList'));
    }

    public function update(Request $request, RumahWarga $rumah, SurveiKelayakan $survei)
    {
        abort_unless(
            (int) $rumah->surveyor_id === (int) auth()->id(),
            403,
            'Anda hanya dapat mengubah survei untuk rumah yang ditugaskan kepada Anda.'
        );

        $isDraft = $request->input('action') === 'draft';

        $rules = [
            'latitude'       => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'      => ['nullable', 'numeric', 'between:-180,180'],
            'tanggal_survei' => ['nullable', 'date'],
        ];
        foreach ($request->input('komponen', []) as $komponenId => $data) {
            $rules["komponen.{$komponenId}.opsi_kondisi_id"] = 'nullable|exists:opsi_kondisi,id';
            $rules["komponen.{$komponenId}.catatan"] = 'nullable|string';
        }
        $validated = $request->validate($rules);

        if ($request->filled('tanggal_survei')) {
            $survei->update(['tanggal_survei' => $validated['tanggal_survei']]);
        }

        $tanggalEvaluasi = $validated['tanggal_survei']
            ?? $survei->tanggal_survei
            ?? now();
        $alasanAnomali = $rumah->evaluasiAnomaliSurvei($tanggalEvaluasi);
        $isAnomali     = $alasanAnomali !== null;

        if ($request->filled('latitude') && $request->filled('longitude')) {
            $rumah->update([
                'latitude'  => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ]);
        }

        // FIX: Pakai $request->input('komponen', []) bukan $validated['komponen']
        $komponenData = $request->input('komponen', []);
        foreach ($komponenData as $komponenId => $data) {
            SurveiKomponen::where('survei_id', $survei->id)
                ->where('komponen_id', $komponenId)
                ->update([
                    'opsi_kondisi_id' => $data['opsi_kondisi_id'] ?? null,
                    'catatan'          => $data['catatan'] ?? null,
                ]);
        }

        $auditPayload = [
            'rumah_id'           => $rumah->id,
            'kode_registrasi'    => $rumah->kode_registrasi,
            'tanggal_survei'     => \Carbon\Carbon::parse($tanggalEvaluasi)->format('Y-m-d'),
            'keterangan_anomali' => $alasanAnomali,
        ];

        if (!$isDraft) {
            $survei->refresh();
            if (!$survei->apakahLengkap()) {
                return back()->withErrors(['msg' => 'Survei belum lengkap. Pastikan 7 komponen sudah dinilai dan ada minimal 1 foto per komponen.'])->withInput();
            }

            $survei->update(['dikirim_at' => now()]);
            $this->workflow->ajukan($rumah);
            $this->templateService->sinkronkanTemplateUntukRumah($rumah, true);

            $this->auditLogger->catat(
                aksi:      AuditLog::AKSI['SURVEI_SUBMIT'],
                entitas:   'survei_kelayakan',
                entitasId: $survei->id,
                dataBaru:  $auditPayload,
                isAnomali: $isAnomali,
            );

            $redirect = redirect()->route('rumah.show', $rumah)->with('success', 'Survei berhasil dikirim ke Verifikator.');
            if ($isAnomali) {
                $redirect->with('warning', 'Tanggal pengisian survei terdeteksi anomali dan telah ditandai di Audit Log Admin.');
            }
            return $redirect;
        }

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['SURVEI_DRAFT_SAVE'],
            entitas:   'survei_kelayakan',
            entitasId: $survei->id,
            dataBaru:  $auditPayload,
            isAnomali: $isAnomali,
        );

        $redirect = redirect()->route('rumah.show', $rumah)->with('success', 'Draf survei berhasil disimpan.');
        if ($isAnomali) {
            $redirect->with('warning', 'Tanggal pengisian survei terdeteksi anomali dan telah ditandai di Audit Log Admin.');
        }
        return $redirect;
    }
}