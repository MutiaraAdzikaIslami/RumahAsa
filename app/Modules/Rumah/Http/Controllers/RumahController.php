<?php

namespace App\Modules\Rumah\Http\Controllers;

use App\Models\AuditLog;
use App\Models\RumahWarga;
use App\Models\User;
use App\Models\Wilayah;
use App\Modules\Bantuan\Services\TemplateRenovasiService;
use App\Modules\Core\Services\AuditLogger;
use App\Modules\Core\Services\NikEncryptor;
use App\Support\NominalFormatter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\ValidationException;

class RumahController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
        private readonly TemplateRenovasiService $templateService,
    ) {
    }

    public function index(Request $request)
    {
        $baseQuery = RumahWarga::with(['wilayah.parent.parent.parent', 'surveyor', 'survei.komponenSurvei', 'penerimaBantuan.progres']);

        // Policy: Surveyor hanya lihat rumah yang ditugaskan kepadanya di wilayah tugasnya
        $user = auth()->user();
        if ($user->isSurveyor()) {
            $baseQuery->where('surveyor_id', $user->id);
            if ($user->wilayah) {
                $wilayahPath = $user->wilayah->path;
                $baseQuery->whereHas('wilayah', function ($q) use ($wilayahPath) {
                    $q->where('path', $wilayahPath)
                      ->orWhere('path', 'like', $wilayahPath . '/%');
                });
            }
        }

        // Hitung 8 kartu status alur sebelum difilter search/status
        $statusAlurCounts = array_fill_keys(RumahWarga::STATUS_ALUR_LIST, 0);
        foreach ((clone $baseQuery)->get() as $rmCount) {
            $stAlur = $rmCount->statusAlur();
            if (isset($statusAlurCounts[$stAlur])) {
                $statusAlurCounts[$stAlur]++;
            }
        }

        $query = clone $baseQuery;

        // Filter berdasarkan nama KK, kode, alamat, atau nama wilayah
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_registrasi', 'like', "%{$search}%")
                  ->orWhere('nama_kepala_keluarga', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%")
                  ->orWhereHas('wilayah', function ($q2) use ($search) {
                      $q2->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($status = $request->query('status')) {
            if ($status === RumahWarga::STATUS_MENUNGGU_SURVEI) {
                $query->where('status', RumahWarga::STATUS_DRAF)
                    ->where(function ($q) {
                        $q->whereDoesntHave('survei')
                          ->orWhereDoesntHave('survei.komponenSurvei', function ($qk) {
                              $qk->whereNotNull('opsi_kondisi_id')->orWhereNotNull('catatan');
                          });
                    });
            } else {
                $query->where('status', $status);
            }
        }

        if ($wilayahId = $request->query('wilayah_id')) {
            $wilayah = Wilayah::find($wilayahId);
            if ($wilayah) {
                $query->whereHas('wilayah', function ($q) use ($wilayah) {
                    $q->where('id', $wilayah->id)
                      ->orWhere('path', 'like', $wilayah->path . '/%');
                });
            }
        }

        $rumah = $query->latest('updated_at')->paginate(15)->withQueryString();

        // Optimasi dropdown wilayah: utamakan wilayah yang punya rumah atau berada di wilayah tugas surveyor
        $wilayahQuery = Wilayah::query();
        if ($user->isSurveyor() && $user->wilayah && $user->wilayah->path) {
            $wPath = $user->wilayah->path;
            $wilayahQuery->where(function ($q) use ($wPath) {
                $q->where('path', $wPath)->orWhere('path', 'like', $wPath . '/%');
            });
        } else {
            $wilayahQuery->where(function ($q) {
                $q->whereHas('rumahWarga')->orWhereIn('tingkat', ['kabupaten', 'kecamatan']);
            });
        }
        $wilayahList = $wilayahQuery->orderBy('tingkat')->orderBy('nama')->limit(200)->get();

        return view('rumah.index', compact('rumah', 'wilayahList', 'statusAlurCounts'));
    }

    /**
     * FR-27: Ekspor Data Rumah ke Excel (.xlsx) atau PDF (.pdf).
     * Surveyor hanya mengekspor data di wilayah tugasnya, Verifikator & Admin seluruh data.
     */
    public function ekspor(Request $request, \App\Modules\Bantuan\Services\LaporanService $laporanService)
    {
        $user = auth()->user();
        $format = strtolower((string) $request->query('format', 'excel'));

        $query = RumahWarga::with(['wilayah.parent.parent.parent', 'surveyor', 'survei.komponenSurvei', 'penerimaBantuan.progres']);

        if ($user->isSurveyor()) {
            $query->where('surveyor_id', $user->id);
            if ($user->wilayah) {
                $wilayahPath = $user->wilayah->path;
                $query->whereHas('wilayah', function ($q) use ($wilayahPath) {
                    $q->where('path', $wilayahPath)
                      ->orWhere('path', 'like', $wilayahPath . '/%');
                });
            }
        }

        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('kode_registrasi', 'like', "%{$search}%")
                  ->orWhere('nama_kepala_keluarga', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%")
                  ->orWhereHas('wilayah', function ($q2) use ($search) {
                      $q2->where('nama', 'like', "%{$search}%");
                  });
            });
        }

        if ($status = $request->query('status')) {
            if ($status === RumahWarga::STATUS_MENUNGGU_SURVEI) {
                $query->where('status', RumahWarga::STATUS_DRAF)
                    ->where(function ($q) {
                        $q->whereDoesntHave('survei')
                          ->orWhereDoesntHave('survei.komponenSurvei', function ($qk) {
                              $qk->whereNotNull('opsi_kondisi_id')->orWhereNotNull('catatan');
                          });
                    });
            } else {
                $query->where('status', $status);
            }
        }

        if ($wilayahId = $request->query('wilayah_id')) {
            $wilayah = Wilayah::find($wilayahId);
            if ($wilayah) {
                $query->whereHas('wilayah', function ($q) use ($wilayah) {
                    $q->where('id', $wilayah->id)
                      ->orWhere('path', 'like', $wilayah->path . '/%');
                });
            }
        }

        $daftarRumah = $query->latest('updated_at')->get();
        $metaFilter = $request->only(['search', 'wilayah_id', 'status']);
        $timestamp = now()->format('Ymd-His');

        if ($format === 'pdf') {
            return $laporanService->eksporPdf(
                jenis:      'rumah_warga',
                view:       'rumah.pdf.daftar-rumah',
                viewData:   ['daftarRumah' => $daftarRumah],
                filename:   "data-rumah-warga-{$timestamp}.pdf",
                metaFilter: $metaFilter,
            );
        }

        $showFullNik = $user->can('lihatNikPenuh', RumahWarga::class);

        $headings = [
            'No',
            'Kode Registrasi',
            'Nama Kepala Keluarga',
            $showFullNik ? 'NIK' : 'NIK (Tersamar)',
            'Alamat Lengkap',
            'Wilayah',
            'Status Alur',
            'Surveyor',
            'Terakhir Diperbarui',
        ];

        $rows = [];
        foreach ($daftarRumah as $idx => $r) {
            $rows[] = [
                $idx + 1,
                $r->kode_registrasi,
                $r->nama_kepala_keluarga ?? '-',
                $r->nik_enc ? $r->nikUntuk($user) : '-',
                $r->alamatLengkap(),
                $r->wilayahSingkat(),
                $r->statusAlur(),
                $r->surveyor?->nama ?? '-',
                $r->terakhirDiperbaruiLabel(),
            ];
        }

        return $laporanService->eksporExcel(
            jenis:      'rumah_warga',
            headings:   $headings,
            rows:       $rows,
            filename:   "data-rumah-warga-{$timestamp}.xlsx",
            metaFilter: $metaFilter,
        );
    }

    /**
     * SCRUM-175: Daftar surveyor aktif yang bertugas pada Kabupaten/Kota dari wilayah terpilih.
     * Menjamin tidak ada duplikasi nama surveyor dan hanya menampilkan surveyor di lokasi terkait.
     */
    public function surveyorByWilayah(Request $request)
    {
        $wilayahId = $request->query('wilayah_id') ?? $request->query('kabupaten_id');
        if (!$wilayahId) {
            return response()->json([
                'wilayah_id'   => null,
                'kabupaten_id' => null,
                'wilayah_nama' => null,
                'data'         => [],
            ]);
        }

        $wilayah = Wilayah::with('parent.parent.parent')->find($wilayahId);
        if (!$wilayah) {
            return response()->json([
                'wilayah_id'   => null,
                'kabupaten_id' => null,
                'wilayah_nama' => null,
                'data'         => [],
            ]);
        }

        $kabupaten = $wilayah->resolveKabupaten();
        $surveyors = $this->getActiveSurveyorsForWilayah($wilayah);

        return response()->json([
            'wilayah_id'   => $wilayah->id,
            'kabupaten_id' => $kabupaten?->id,
            'wilayah_nama' => $kabupaten?->nama ?? $wilayah->nama,
            'data'         => $surveyors->map(fn (User $s) => [
                'id'           => $s->id,
                'nama'         => $s->nama,
                'wilayah_nama' => $s->wilayah?->resolveKabupaten()?->nama ?? $s->wilayah?->nama ?? 'Tanpa Wilayah',
            ])->values()->all(),
        ]);
    }

    /**
     * Ambil daftar surveyor aktif (unik, tanpa duplikasi) yang wilayah tugasnya
     * mencakup wilayah rumah yang dipilih (level Kabupaten/Kota maupun hierarki lokal).
     */
    private function getActiveSurveyorsForWilayah(?Wilayah $targetWilayah)
    {
        if (!$targetWilayah) {
            return collect();
        }

        $surveyors = User::with(['role', 'wilayah.parent.parent.parent'])
            ->whereHas('role', fn ($q) => $q->where('kode', 'surveyor'))
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get()
            ->unique('id');

        return $surveyors
            ->filter(fn (User $s) => $this->isSurveyorValidForWilayah($s, $targetWilayah))
            ->values();
    }

    /**
     * Validasi bahwa surveyor aktif, ber-role surveyor, dan wilayah tugasnya mencakup lokasi rumah.
     */
    private function isSurveyorValidForWilayah(?User $surveyor, ?Wilayah $targetWilayah): bool
    {
        if (!$surveyor || !$surveyor->is_aktif || !$surveyor->isSurveyor()) {
            return false;
        }

        if (!$targetWilayah) {
            return true;
        }

        $surveyorWilayah = $surveyor->wilayah;
        if (!$surveyorWilayah) {
            return false;
        }

        if ((int) $surveyorWilayah->id === (int) $targetWilayah->id) {
            return true;
        }

        // Bandingkan di tingkat Kabupaten/Kota (aturan utama SCRUM-174 & SCRUM-178)
        $targetKab = $targetWilayah->resolveKabupaten();
        $surveyorKab = $surveyorWilayah->resolveKabupaten();

        if ($targetKab) {
            return $surveyorKab !== null && (int) $surveyorKab->id === (int) $targetKab->id;
        }

        // Fallback untuk hierarki wilayah lokal tanpa node Kabupaten (seperti test/seeder lokal)
        if ($surveyorWilayah->path && $targetWilayah->path) {
            if (str_starts_with($targetWilayah->path, $surveyorWilayah->path . '/')) {
                return true;
            }
            $surveyorRoot = explode('/', trim($surveyorWilayah->path, '/'))[0] ?? null;
            $targetRoot = explode('/', trim($targetWilayah->path, '/'))[0] ?? null;

            return $surveyorRoot !== null && $surveyorRoot === $targetRoot;
        }

        return false;
    }

    public function create()
    {
        // Cascading dropdown: load kabupaten (514 baris, cepat & ringan)
        // Kecamatan, Kelurahan, RT dimuat via AJAX /wilayah/{id}/children
        $kabupatenList = Wilayah::where('tingkat', 'kabupaten')
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        // Kecamatan tanpa parent (misal dibuat langsung di environment test/seeder khusus)
        $kecamatanDirect = Wilayah::where('tingkat', 'kecamatan')
            ->whereNull('parent_id')
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        // Jika ada old wilayah_id / kabupaten_id (setelah validasi gagal), preload path & filter surveyor
        $selectedWilayah = null;
        $preloadWilayahId = old('wilayah_id') ?: old('kelurahan_id') ?: old('kecamatan_id') ?: old('kabupaten_id');
        if ($preloadWilayahId) {
            $selectedWilayah = Wilayah::with(['parent.parent.parent'])->find($preloadWilayahId);
        }

        $surveyorList = $selectedWilayah
            ? $this->getActiveSurveyorsForWilayah($selectedWilayah)
            : collect();

        $jadwalRingkasan = $this->templateService->hitungJadwalTahapan(null);
        $templateTahapOpsi = $this->templateService->opsiComboboxTahap(null);
        $hasHasilSurvei = false;

        return view('rumah.create', compact(
            'kabupatenList',
            'kecamatanDirect',
            'surveyorList',
            'selectedWilayah',
            'jadwalRingkasan',
            'templateTahapOpsi',
            'hasHasilSurvei'
        ));
    }

    public function store(Request $request)
    {
        if ($request->has('penghasilan')) {
            $request->merge(['penghasilan' => NominalFormatter::parse($request->input('penghasilan'))]);
        }

        $isDraft = $request->input('action') === 'draft';

        $rules = [
            'nama_kepala_keluarga' => $isDraft ? 'nullable|string|max:150' : 'required|string|max:150',
            'nik'                   => $isDraft ? 'nullable|string|size:16' : 'required|string|size:16',
            'no_kk'                 => $isDraft ? 'nullable|string|size:16' : 'required|string|size:16',
            'jumlah_anggota'        => 'nullable|integer|min:1',
            'luas_rumah'            => 'nullable|numeric|min:0',
            'luas_tanah'            => 'nullable|numeric|min:0',
            'tahun_dibangun'        => 'nullable|integer|min:1900|max:' . (now()->year + 1),
            'jumlah_ruang'          => 'nullable|integer|min:0|max:99',
            'jumlah_lantai'         => 'nullable|integer|min:1|max:20',
            'pekerjaan'             => 'nullable|string|max:100',
            'penghasilan'           => 'nullable|numeric|min:0',
            'status_kepemilikan'    => 'nullable|in:milik_sendiri,sewa,menumpang,lainnya',
            'alamat'                => $isDraft ? 'nullable|string' : 'required|string',
            'wilayah_id'            => $isDraft ? 'nullable' : 'required_without:kelurahan_id|nullable|exists:wilayah,id',
            'kelurahan_id'          => 'nullable|exists:wilayah,id',
            'rw_text'               => 'nullable|string|max:10',
            'rt_text'               => 'nullable|string|max:10',
            // FIX: surveyor_id wajib diisi oleh Admin
            'surveyor_id'                 => 'required|exists:users,id',
            'jadwal_progres_mulai'        => $isDraft ? 'nullable|date' : 'required|date',
            'jadwal_progres_selesai'      => $isDraft ? 'nullable|date|after_or_equal:jadwal_progres_mulai' : 'required|date|after_or_equal:jadwal_progres_mulai',
            'target_progres_tahap'        => 'nullable|string|max:100',
            'target_progres_tahap_custom' => 'nullable|string|max:100',
        ];

        $validated = $request->validate($rules, [
            'nik.size' => 'NIK harus 16 digit.',
            'no_kk.size' => 'No. KK harus 16 digit.',
            'wilayah_id.required_without' => 'Wilayah kelurahan/RT wajib dipilih.',
            'jadwal_progres_mulai.required' => 'Tanggal mulai estimasi progres renovasi wajib diisi.',
            'jadwal_progres_selesai.required' => 'Tanggal selesai estimasi progres renovasi wajib diisi.',
            'jadwal_progres_selesai.after_or_equal' => 'Tanggal selesai estimasi tidak boleh lebih awal dari tanggal mulai estimasi.',
        ]);

        // Resolusi Combobox Target Tahap (mendukung opsi "Lainnya" kustom)
        if (($validated['target_progres_tahap'] ?? null) === '__lainnya__') {
            $custom = trim((string) ($validated['target_progres_tahap_custom'] ?? ''));
            $validated['target_progres_tahap'] = $custom !== '' ? $custom : null;
        }
        unset($validated['target_progres_tahap_custom']);

        // Validasi kecukupan rentang tanggal estimasi terhadap akumulasi hari template tahapan
        if (!empty($validated['jadwal_progres_mulai']) && !empty($validated['jadwal_progres_selesai'])) {
            if ($errorJadwal = $this->templateService->validasiRentangJadwal(
                null,
                (string) $validated['jadwal_progres_mulai'],
                (string) $validated['jadwal_progres_selesai']
            )) {
                throw ValidationException::withMessages([
                    'jadwal_progres_selesai' => $errorJadwal,
                ]);
            }
        }

        // Resolusi RT/RW hierarki sesuai Kemendagri
        if ($request->filled('kelurahan_id') && $request->filled('rt_text') && $request->filled('rw_text')) {
            $rt = $this->resolveOrCreateRtWilayah(
                (int) $request->input('kelurahan_id'),
                (string) $request->input('rt_text'),
                (string) $request->input('rw_text')
            );
            $validated['wilayah_id'] = $rt->id;
        } elseif ($request->filled('kelurahan_id') && empty($validated['wilayah_id'])) {
            $validated['wilayah_id'] = (int) $request->input('kelurahan_id');
        }
        unset($validated['kelurahan_id'], $validated['rw_text'], $validated['rt_text']);

        // SCRUM-175: Validasi surveyor aktif dan bertugas pada wilayah lokasi rumah
        $targetWilayah = !empty($validated['wilayah_id'])
            ? Wilayah::with('parent.parent.parent')->find($validated['wilayah_id'])
            : null;
        $selectedSurveyor = User::with(['role', 'wilayah.parent.parent.parent'])->find($validated['surveyor_id']);

        if (!$this->isSurveyorValidForWilayah($selectedSurveyor, $targetWilayah)) {
            throw ValidationException::withMessages([
                'surveyor_id' => 'Surveyor yang dipilih harus berstatus aktif dan bertugas pada wilayah Kabupaten/Kota lokasi rumah tersebut.',
            ]);
        }

        $nikEncryptor = app(NikEncryptor::class);
        if (!empty($validated['nik'])) {
            $nikHash = $nikEncryptor->hashNik($validated['nik']);
            $exists = RumahWarga::where('nik_hash', $nikHash)->exists();
            if ($exists) {
                return back()->withErrors(['nik' => 'NIK sudah terdaftar di sistem.'])->withInput();
            }
            $validated['nik_enc'] = $nikEncryptor->encryptNik($validated['nik']);
            $validated['nik_hash'] = $nikHash;
        }
        if (!empty($validated['no_kk'])) {
            $validated['no_kk_enc'] = $nikEncryptor->encryptNoKk($validated['no_kk']);
            $validated['no_kk_hash'] = $nikEncryptor->hashNoKk($validated['no_kk']);
        }
        unset($validated['nik'], $validated['no_kk']);

        $count = RumahWarga::withTrashed()->count() + 1;
        $validated['kode_registrasi'] = 'RUMAH-' . date('Y') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        // FIX: surveyor_id diambil dari input Admin, bukan auth()->id()
        $validated['status'] = RumahWarga::STATUS_DRAF;

        $rumah = RumahWarga::create($validated);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['RUMAH_CREATE'],
            entitas:   'rumah_warga',
            entitasId: $rumah->id,
            dataBaru:  ['kode_registrasi' => $rumah->kode_registrasi],
        );

        return redirect()->route('rumah.show', $rumah)
            ->with('success', $isDraft ? 'Draf berhasil disimpan.' : 'Data rumah berhasil disimpan.');
    }

    public function resolveOrCreateRtWilayah(int $parentKelurahanId, string $rtText, string $rwText): Wilayah
    {
        $parent = Wilayah::findOrFail($parentKelurahanId);

        $rwText = trim($rwText);
        $rtText = trim($rtText);

        $rwNama = 'RW ' . mb_strtoupper($rwText);
        $rw = Wilayah::firstOrCreate(
            ['parent_id' => $parent->id, 'nama' => $rwNama],
            [
                'kode'     => 'RW-' . $parent->id . '-' . mb_strtoupper($rwText),
                'tingkat'  => Wilayah::TINGKAT_RW,
                'path'     => null,
                'is_aktif' => true,
            ],
        );
        if (blank($rw->path)) {
            $rw->forceFill(['path' => ($parent->path ?: '/' . $parent->id) . '/' . $rw->id])->save();
        }

        $rtNama = 'RT ' . mb_strtoupper($rtText);
        $rt = Wilayah::firstOrCreate(
            ['parent_id' => $rw->id, 'nama' => $rtNama],
            [
                'kode'     => 'RT-' . $rw->id . '-' . mb_strtoupper($rtText),
                'tingkat'  => Wilayah::TINGKAT_RT,
                'path'     => null,
                'is_aktif' => true,
            ],
        );
        if (blank($rt->path)) {
            $rt->forceFill(['path' => ($rw->path ?: '/' . $rw->id) . '/' . $rt->id])->save();
        }

        return $rt->fresh();
    }

    public function show(RumahWarga $rumah)
    {
        $user = auth()->user();
        if ($user->isSurveyor() && !$user->can('view', $rumah)) {
            abort(403, 'Anda hanya dapat mengakses rumah yang ditugaskan kepada Anda.');
        }

        $rumah->load(['wilayah', 'surveyor', 'survei.komponenSurvei.komponen', 'survei.komponenSurvei.opsiKondisi', 'survei.komponenSurvei.foto', 'riwayatStatus']);
        return view('rumah.show', compact('rumah'));
    }

    public function edit(RumahWarga $rumah)
    {
        $user = auth()->user();
        if ($user->isSurveyor() && !$user->can('update', $rumah)) {
            abort(403, 'Anda hanya dapat mengubah data rumah yang ditugaskan kepada Anda.');
        }
        $kabupatenList = Wilayah::where('tingkat', 'kabupaten')
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        $kecamatanDirect = Wilayah::where('tingkat', 'kecamatan')
            ->whereNull('parent_id')
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        // Preload parent chain untuk re-select cascading dropdown saat edit
        $selectedWilayah = $rumah->wilayah_id
            ? Wilayah::with(['parent.parent.parent'])->find($rumah->wilayah_id)
            : null;

        $surveyorList = $selectedWilayah
            ? $this->getActiveSurveyorsForWilayah($selectedWilayah)
            : User::with(['role', 'wilayah.parent.parent.parent'])
                ->whereHas('role', fn ($q) => $q->where('kode', 'surveyor'))
                ->where('is_aktif', true)
                ->orderBy('nama')
                ->get()
                ->unique('id')
                ->values();

        $nikEncryptor = app(NikEncryptor::class);
        $nikPlain = $rumah->nik_enc ? $nikEncryptor->decryptNik($rumah->nik_enc) : '';
        $noKkPlain = $rumah->no_kk_enc ? $nikEncryptor->decryptNoKk($rumah->no_kk_enc) : '';

        $jadwalRingkasan = $this->templateService->hitungJadwalTahapan($rumah, $rumah->jadwal_progres_mulai);
        $templateTahapOpsi = $this->templateService->opsiComboboxTahap($rumah);
        $hasHasilSurvei = $this->templateService->analisisHasilSurvei($rumah)['has_survei'];

        return view('rumah.edit', compact(
            'rumah',
            'kabupatenList',
            'kecamatanDirect',
            'surveyorList',
            'nikPlain',
            'noKkPlain',
            'selectedWilayah',
            'jadwalRingkasan',
            'templateTahapOpsi',
            'hasHasilSurvei'
        ));
    }

    public function update(Request $request, RumahWarga $rumah)
    {
        $user = auth()->user();
        if ($user->isSurveyor() && !$user->can('update', $rumah)) {
            abort(403, 'Anda hanya dapat mengubah data rumah yang ditugaskan kepada Anda.');
        }

        if ($request->has('penghasilan')) {
            $request->merge(['penghasilan' => NominalFormatter::parse($request->input('penghasilan'))]);
        }

        $isDraft = $request->input('action') === 'draft';

        $rules = [
            'nama_kepala_keluarga' => $isDraft ? 'nullable|string|max:150' : 'required|string|max:150',
            'nik'                   => $isDraft ? 'nullable|string|size:16' : 'required|string|size:16',
            'no_kk'                 => $isDraft ? 'nullable|string|size:16' : 'required|string|size:16',
            'jumlah_anggota'        => 'nullable|integer|min:1',
            'luas_rumah'            => 'nullable|numeric|min:0',
            'luas_tanah'            => 'nullable|numeric|min:0',
            'tahun_dibangun'        => 'nullable|integer|min:1900|max:' . (now()->year + 1),
            'jumlah_ruang'          => 'nullable|integer|min:0|max:99',
            'jumlah_lantai'         => 'nullable|integer|min:1|max:20',
            'pekerjaan'             => 'nullable|string|max:100',
            'penghasilan'           => 'nullable|numeric|min:0',
            'status_kepemilikan'    => 'nullable|in:milik_sendiri,sewa,menumpang,lainnya',
            'alamat'                => $isDraft ? 'nullable|string' : 'required|string',
            'wilayah_id'            => $isDraft ? 'nullable' : 'required_without:kelurahan_id|nullable|exists:wilayah,id',
            'kelurahan_id'          => 'nullable|exists:wilayah,id',
            'rw_text'               => 'nullable|string|max:10',
            'rt_text'               => 'nullable|string|max:10',
            'surveyor_id'                 => 'required|exists:users,id',
            'jadwal_progres_mulai'        => $isDraft ? 'nullable|date' : 'required|date',
            'jadwal_progres_selesai'      => $isDraft ? 'nullable|date|after_or_equal:jadwal_progres_mulai' : 'required|date|after_or_equal:jadwal_progres_mulai',
            'target_progres_tahap'        => 'nullable|string|max:100',
            'target_progres_tahap_custom' => 'nullable|string|max:100',
        ];

        $validated = $request->validate($rules, [
            'jadwal_progres_mulai.required' => 'Tanggal mulai estimasi progres renovasi wajib diisi.',
            'jadwal_progres_selesai.required' => 'Tanggal selesai estimasi progres renovasi wajib diisi.',
            'jadwal_progres_selesai.after_or_equal' => 'Tanggal selesai estimasi tidak boleh lebih awal dari tanggal mulai estimasi.',
        ]);

        // Resolusi Combobox Target Tahap (mendukung opsi "Lainnya" kustom)
        if (($validated['target_progres_tahap'] ?? null) === '__lainnya__') {
            $custom = trim((string) ($validated['target_progres_tahap_custom'] ?? ''));
            $validated['target_progres_tahap'] = $custom !== '' ? $custom : null;
        }
        unset($validated['target_progres_tahap_custom']);

        // Validasi kecukupan rentang tanggal estimasi terhadap akumulasi hari tahapan rumah ini
        if (!empty($validated['jadwal_progres_mulai']) && !empty($validated['jadwal_progres_selesai'])) {
            if ($errorJadwal = $this->templateService->validasiRentangJadwal(
                $rumah,
                (string) $validated['jadwal_progres_mulai'],
                (string) $validated['jadwal_progres_selesai']
            )) {
                throw ValidationException::withMessages([
                    'jadwal_progres_selesai' => $errorJadwal,
                ]);
            }
        }

        // Resolusi RT/RW hierarki sesuai Kemendagri
        if ($request->filled('kelurahan_id') && $request->filled('rt_text') && $request->filled('rw_text')) {
            $rt = $this->resolveOrCreateRtWilayah(
                (int) $request->input('kelurahan_id'),
                (string) $request->input('rt_text'),
                (string) $request->input('rw_text')
            );
            $validated['wilayah_id'] = $rt->id;
        } elseif ($request->filled('kelurahan_id') && empty($validated['wilayah_id'])) {
            $validated['wilayah_id'] = (int) $request->input('kelurahan_id');
        }
        unset($validated['kelurahan_id'], $validated['rw_text'], $validated['rt_text']);

        // SCRUM-175: Validasi surveyor aktif dan bertugas pada wilayah lokasi rumah
        $targetWilayah = !empty($validated['wilayah_id'])
            ? Wilayah::with('parent.parent.parent')->find($validated['wilayah_id'])
            : null;
        $selectedSurveyor = User::with(['role', 'wilayah.parent.parent.parent'])->find($validated['surveyor_id']);

        if (!$this->isSurveyorValidForWilayah($selectedSurveyor, $targetWilayah)) {
            throw ValidationException::withMessages([
                'surveyor_id' => 'Surveyor yang dipilih harus berstatus aktif dan bertugas pada wilayah Kabupaten/Kota lokasi rumah tersebut.',
            ]);
        }

        $nikEncryptor = app(NikEncryptor::class);
        if (!empty($validated['nik'])) {
            $nikHash = $nikEncryptor->hashNik($validated['nik']);
            $exists = RumahWarga::where('nik_hash', $nikHash)
                ->where('id', '!=', $rumah->id)
                ->exists();
            if ($exists) {
                return back()->withErrors(['nik' => 'NIK sudah terdaftar di rumah lain.'])->withInput();
            }
            $validated['nik_enc'] = $nikEncryptor->encryptNik($validated['nik']);
            $validated['nik_hash'] = $nikHash;
        }
        if (!empty($validated['no_kk'])) {
            $validated['no_kk_enc'] = $nikEncryptor->encryptNoKk($validated['no_kk']);
            $validated['no_kk_hash'] = $nikEncryptor->hashNoKk($validated['no_kk']);
        }
        unset($validated['nik'], $validated['no_kk']);

        $dataLama = $rumah->only(['nama_kepala_keluarga', 'wilayah_id', 'surveyor_id', 'status']);
        $rumah->update($validated);
        $dataBaru = $rumah->only(['nama_kepala_keluarga', 'wilayah_id', 'surveyor_id', 'status']);

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['RUMAH_UPDATE'],
            entitas:   'rumah_warga',
            entitasId: $rumah->id,
            dataBaru:  $dataBaru,
            dataLama:  $dataLama,
        );

        return redirect()->route('rumah.show', $rumah)
            ->with('success', 'Data rumah berhasil diperbarui.');
    }
}