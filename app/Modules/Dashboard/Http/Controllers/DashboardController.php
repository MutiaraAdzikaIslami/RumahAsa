<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Models\PenerimaBantuan;
use App\Models\RiwayatStatus;
use App\Models\RumahWarga;
use App\Models\User;
use App\Models\Wilayah;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isVerifikator()) {
            return $this->verifikatorDashboard($user);
        }

        if ($user->isSurveyor()) {
            return $this->surveyorDashboard($user);
        }

        if ($user->isPimpinan()) {
            return $this->pimpinanDashboard($user);
        }

        // Admin dan role lainnya: tampilkan dashboard admin/placeholder tanpa heatmap
        return view('dashboard.placeholder', ['user' => $user]);
    }

    private function verifikatorDashboard(User $user)
    {
        // 6 Kartu Ringkasan
        $pengajuanBaruCount = RumahWarga::where('status', RumahWarga::STATUS_DIAJUKAN)->count();
        $perluDitinjauCount = $pengajuanBaruCount;
        $perluPerbaikanCount = RumahWarga::where('status', RumahWarga::STATUS_PERLU_PERBAIKAN)->count();
        $tidakLayakCount = RumahWarga::where('status', RumahWarga::STATUS_LAYAK_HUNI)->count();
        $dalamRenovasiCount = RumahWarga::where('status', RumahWarga::STATUS_DALAM_RENOVASI)->count();
        $selesaiCount = RumahWarga::where('status', RumahWarga::STATUS_SELESAI)->count();

        $antreanAktifCount = $perluDitinjauCount + $perluPerbaikanCount;

        // Pengajuan Menunggu Verifikasi
        $pengajuanMenunggu = RumahWarga::with(['wilayah.parent.parent.parent', 'survei.komponenSurvei.foto'])
            ->where('status', RumahWarga::STATUS_DIAJUKAN)
            ->latest()
            ->take(5)
            ->get();

        // Target Hari Ini (Simulasi / Riwayat Status hari ini oleh verifikator)
        $todayReviewsCount = RiwayatStatus::where('user_id', $user->id)
            ->whereDate('created_at', Carbon::today())
            ->count();
        $targetTotal = max(8, $todayReviewsCount + $pengajuanMenunggu->count());
        $targetSelesai = min($todayReviewsCount > 0 ? $todayReviewsCount : 5, $targetTotal);

        // Aktivitas Terbaru
        $aktivitasTerbaru = RiwayatStatus::with(['user', 'rumah.wilayah'])
            ->latest('created_at')
            ->take(4)
            ->get();

        // Progres Renovasi Terbaru
        $progresTerbaru = RumahWarga::with(['wilayah.parent.parent.parent', 'penerimaBantuan.progres'])
            ->whereIn('status', [RumahWarga::STATUS_DALAM_RENOVASI, RumahWarga::STATUS_SELESAI])
            ->latest('updated_at')
            ->take(3)
            ->get();

        // Daftar wilayah yang benar-benar memiliki data rumah (hierarki Kabupaten/Kecamatan/Kelurahan)
        $wilayahList = $this->buildHeatmapWilayahOptions();

        $sumberProgramList = ['APBN', 'APBD'];

        return view('dashboard.verifikator', compact(
            'user',
            'pengajuanBaruCount',
            'perluDitinjauCount',
            'perluPerbaikanCount',
            'tidakLayakCount',
            'dalamRenovasiCount',
            'selesaiCount',
            'antreanAktifCount',
            'pengajuanMenunggu',
            'targetSelesai',
            'targetTotal',
            'aktivitasTerbaru',
            'progresTerbaru',
            'wilayahList',
            'sumberProgramList'
        ));
    }

    private function surveyorDashboard(User $user)
    {
        $wilayah = $user->wilayah;
        $path = $wilayah?->path;

        $scopedQuery = RumahWarga::query()->where('surveyor_id', $user->id);
        if ($path) {
            $scopedQuery->whereHas('wilayah', function ($q) use ($path) {
                $q->where('path', $path)
                    ->orWhere('path', 'like', $path.'/%');
            });
        }

        // 6 Kartu Ringkasan Wilayah Tugas
        $menungguSurveiCount = (clone $scopedQuery)->where(function ($q) {
            $q->where('status', 'Menunggu Disurvei')
                ->orWhere(fn ($q2) => $q2->where('status', RumahWarga::STATUS_DRAF)->whereDoesntHave('survei'));
        })->count();

        $drafCount = (clone $scopedQuery)->where('status', RumahWarga::STATUS_DRAF)
            ->whereHas('survei')
            ->count();

        $diajukanCount = (clone $scopedQuery)->where('status', RumahWarga::STATUS_DIAJUKAN)->count();
        $perluPerbaikanCount = (clone $scopedQuery)->where('status', RumahWarga::STATUS_PERLU_PERBAIKAN)->count();
        $dalamRenovasiCount = (clone $scopedQuery)->where('status', RumahWarga::STATUS_DALAM_RENOVASI)->count();
        $selesaiCount = (clone $scopedQuery)->where('status', RumahWarga::STATUS_SELESAI)->count();

        // Data Rumah Terbaru di Wilayah Tugas
        $dataRumahTerbaru = (clone $scopedQuery)
            ->with(['wilayah', 'survei'])
            ->latest('updated_at')
            ->take(6)
            ->get();

        // Progres Renovasi
        $progresRenovasi = (clone $scopedQuery)
            ->with('wilayah')
            ->whereIn('status', [RumahWarga::STATUS_DALAM_RENOVASI, RumahWarga::STATUS_SELESAI])
            ->latest('updated_at')
            ->take(5)
            ->get();

        // Opsi sub-wilayah di dalam wilayah tugas Surveyor yang memiliki data rumah milik surveyor ini
        $wilayahList = $wilayah ? $this->buildHeatmapWilayahOptions($wilayah, $user) : collect();

        $sumberProgramList = ['APBN', 'APBD'];

        return view('dashboard.surveyor', compact(
            'user',
            'wilayah',
            'menungguSurveiCount',
            'drafCount',
            'diajukanCount',
            'perluPerbaikanCount',
            'dalamRenovasiCount',
            'selesaiCount',
            'dataRumahTerbaru',
            'progresRenovasi',
            'wilayahList',
            'sumberProgramList'
        ));
    }

    private function pimpinanDashboard(User $user)
    {
        // 3 Kartu Atas: Dana Tersalur, Rumah Penerima, Rata-rata (data riil database tanpa fallback dummy)
        $totalDana = (float) PenerimaBantuan::sum('nominal');
        $totalPenerima = PenerimaBantuan::count();
        $rataRata = $totalPenerima > 0 ? ($totalDana / $totalPenerima) : 0;

        // Dana per Sumber Program
        $danaApbn = (float) PenerimaBantuan::where('sumber_program', 'APBN')->sum('nominal');
        $countApbn = PenerimaBantuan::where('sumber_program', 'APBN')->count();

        $danaApbd = (float) PenerimaBantuan::where('sumber_program', 'APBD')->sum('nominal');
        $countApbd = PenerimaBantuan::where('sumber_program', 'APBD')->count();

        // Penyaluran Terbaru
        $penyaluranTerbaru = PenerimaBantuan::with(['rumah.wilayah'])
            ->latest('tanggal_bantuan')
            ->take(5)
            ->get();

        // Daftar wilayah yang benar-benar memiliki data rumah (hierarki Kabupaten/Kecamatan/Kelurahan)
        $wilayahList = $this->buildHeatmapWilayahOptions();

        $sumberProgramList = ['APBN', 'APBD'];

        return view('dashboard.pimpinan', compact(
            'user',
            'totalDana',
            'totalPenerima',
            'rataRata',
            'danaApbn',
            'countApbn',
            'danaApbd',
            'countApbd',
            'penyaluranTerbaru',
            'wilayahList',
            'sumberProgramList'
        ));
    }

    /**
     * Membangun daftar opsi filter wilayah heatmap yang relevan (hanya wilayah
     * yang memiliki data rumah dalam cakupan role, tanpa wilayah kosong acak).
     */
    private function buildHeatmapWilayahOptions(?Wilayah $scopeWilayah = null, ?User $scopeSurveyor = null): \Illuminate\Support\Collection
    {
        $rumahQuery = RumahWarga::query()->whereNotNull('wilayah_id');

        if ($scopeSurveyor) {
            $rumahQuery->where('surveyor_id', $scopeSurveyor->id);
        }

        if ($scopeWilayah) {
            $scopePath = $scopeWilayah->path;
            $rumahQuery->whereHas('wilayah', function ($q) use ($scopeWilayah, $scopePath) {
                $q->where('id', $scopeWilayah->id);
                if (! empty($scopePath)) {
                    $q->orWhere('path', $scopePath)
                        ->orWhere('path', 'like', $scopePath.'/%');
                }
            });
        }

        $leafIds = $rumahQuery->distinct()->pluck('wilayah_id')->filter()->values();
        if ($leafIds->isEmpty()) {
            return collect();
        }

        $leafWilayahs = Wilayah::whereIn('id', $leafIds)->get(['id', 'nama', 'tingkat', 'path', 'parent_id']);

        $allIds = $leafIds->all();
        foreach ($leafWilayahs as $lw) {
            foreach (array_filter(explode('/', $lw->path ?? '')) as $seg) {
                $allIds[] = (int) $seg;
            }
        }

        $wilayahMap = Wilayah::whereIn('id', array_unique($allIds))
            ->get(['id', 'nama', 'tingkat', 'path', 'parent_id'])
            ->keyBy('id');

        $allowedTingkat = $scopeWilayah
            ? [Wilayah::TINGKAT_KECAMATAN, Wilayah::TINGKAT_KELURAHAN, Wilayah::TINGKAT_RW, Wilayah::TINGKAT_RT]
            : [Wilayah::TINGKAT_KABUPATEN_KOTA, Wilayah::TINGKAT_KECAMATAN, Wilayah::TINGKAT_KELURAHAN];

        $tingkatOrder = [
            Wilayah::TINGKAT_KABUPATEN_KOTA => 1,
            Wilayah::TINGKAT_KECAMATAN => 2,
            Wilayah::TINGKAT_KELURAHAN => 3,
            Wilayah::TINGKAT_RW => 4,
            Wilayah::TINGKAT_RT => 5,
        ];

        $options = collect();
        foreach ($wilayahMap as $w) {
            if (! in_array($w->tingkat, $allowedTingkat, true)) {
                continue;
            }

            // Untuk Surveyor, hanya tampilkan sub-wilayah di bawah wilayah tugasnya (bukan induk atau wilayah tugas itu sendiri karena sudah jadi default)
            if ($scopeWilayah) {
                if ($w->id === $scopeWilayah->id) {
                    continue;
                }
                if (! empty($scopeWilayah->path) && ! str_starts_with($w->path ?? '', $scopeWilayah->path.'/')) {
                    continue;
                }
            }

            $parent = $w->parent_id ? ($wilayahMap[$w->parent_id] ?? null) : null;
            $label = match ($w->tingkat) {
                Wilayah::TINGKAT_KABUPATEN_KOTA => $w->nama,
                Wilayah::TINGKAT_KECAMATAN => 'Kec. '.$w->nama.($parent ? ' — '.$parent->nama : ''),
                Wilayah::TINGKAT_KELURAHAN => 'Kel. '.$w->nama.($parent ? ' — Kec. '.$parent->nama : ''),
                Wilayah::TINGKAT_RW => $w->nama.($parent ? ' — '.$parent->nama : ''),
                Wilayah::TINGKAT_RT => $w->nama.($parent ? ' — '.$parent->nama : ''),
                default => $w->nama,
            };

            $w->display_nama = $label;
            $w->sort_rank = $tingkatOrder[$w->tingkat] ?? 99;
            $options->push($w);
        }

        // Fallback jika struktur wilayah uji hanya memiliki tingkat RT/RW tanpa induk kelurahan/kecamatan
        if ($options->isEmpty() && ! $scopeWilayah) {
            foreach ($leafWilayahs as $lw) {
                $lw->display_nama = $lw->nama;
                $lw->sort_rank = $tingkatOrder[$lw->tingkat] ?? 99;
                $options->push($lw);
            }
        }

        return $options
            ->sortBy([['sort_rank', 'asc'], ['display_nama', 'asc']])
            ->values();
    }
}
