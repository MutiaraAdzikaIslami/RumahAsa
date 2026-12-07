<?php

namespace App\Modules\Bantuan\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PenerimaBantuan;
use App\Models\RumahWarga;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Workflow\Services\StatusWorkflow;
use App\Support\NominalFormatter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * UC-13: Verifikator mencatat penyaluran bantuan
 * (rumah Penerima Bantuan -> Dalam Renovasi).
 */
class PenyaluranController extends Controller
{
    public function __construct(
        private readonly StatusWorkflow $workflow,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function create(RumahWarga $rumah)
    {
        if ($tolak = $this->tolakJikaTidakBisa($rumah)) {
            return $tolak;
        }

        return view('bantuan.salurkan', compact('rumah'));
    }

    public function store(Request $request, RumahWarga $rumah)
    {
        if ($tolak = $this->tolakJikaTidakBisa($rumah)) {
            return $tolak;
        }

        if ($request->has('nominal')) {
            $request->merge(['nominal' => NominalFormatter::parse($request->input('nominal'))]);
        }

        $data = $request->validate([
            'tanggal_bantuan'           => 'required|date_format:Y-m-d',
            'jenis_bantuan'             => 'required|string|max:100',
            'sumber_program'            => 'required|string|max:100',
            'nominal'                   => 'required|numeric|min:0',
            'nomor_sk'                  => 'required|string|max:100',
            'jadwal_progres_mulai'      => 'nullable|date',
            'jadwal_progres_selesai'    => 'nullable|date|after_or_equal:jadwal_progres_mulai',
            'target_progres_persentase' => 'nullable|integer|between:0,100',
            'target_progres_tahap'      => 'nullable|string|max:100',
        ]);

        $jadwalData = [];
        foreach (['jadwal_progres_mulai', 'jadwal_progres_selesai', 'target_progres_persentase', 'target_progres_tahap'] as $jadwalKey) {
            if ($request->filled($jadwalKey)) {
                $jadwalData[$jadwalKey] = $data[$jadwalKey];
            }
            unset($data[$jadwalKey]);
        }

        DB::transaction(function () use ($rumah, $data, $jadwalData) {
            $bantuan = PenerimaBantuan::create($data + [
                'rumah_id'       => $rumah->id,
                'status_bantuan' => 'Disalurkan',
            ]);

            if (!empty($jadwalData)) {
                $rumah->update($jadwalData);
            }

            $this->workflow->mulaiRenovasi(
                $rumah,
                "Bantuan disalurkan: {$data['jenis_bantuan']} (SK {$data['nomor_sk']})"
            );

            $this->auditLogger->catat(
                aksi:      AuditLog::AKSI['BANTUAN_CREATE'],
                entitas:   'penerima_bantuan',
                entitasId: $bantuan->id,
                dataBaru:  ['rumah_id' => $rumah->id] + $data + $jadwalData,
            );
        });

        return redirect()->route('bantuan.index')
            ->with('success', 'Penyaluran bantuan dicatat. Rumah masuk tahap renovasi.');
    }

    private function tolakJikaTidakBisa(RumahWarga $rumah)
    {
        if ($rumah->status !== RumahWarga::STATUS_PENERIMA_BANTUAN || $rumah->penerimaBantuan()->exists()) {
            return redirect()->route('bantuan.index')->with(
                'warning',
                'Penyaluran hanya dapat dicatat untuk rumah berstatus Penerima Bantuan yang belum disalurkan.'
            );
        }

        return null;
    }
}
