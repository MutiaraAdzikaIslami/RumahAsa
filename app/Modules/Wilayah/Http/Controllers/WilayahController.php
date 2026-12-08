<?php

namespace App\Modules\Wilayah\Http\Controllers;

use App\Models\RumahWarga;
use App\Models\Wilayah;
use App\Modules\Wilayah\Http\Requests\StoreWilayahRequest;
use App\Modules\Wilayah\Http\Requests\UpdateWilayahRequest;
use App\Modules\Wilayah\Services\WilayahService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class WilayahController extends Controller
{
    public function __construct(private readonly WilayahService $service)
    {
    }

    /**
     * FR-08: List wilayah dengan pagination & filter (optimized for 90k+ rows).
     */
    public function index(Request $request)
    {
        $query = Wilayah::query()->with('parent:id,kode,nama,tingkat');

        // Filter by tingkat (provinsi, kabupaten, kecamatan, dll)
        if ($tingkat = $request->query('tingkat')) {
            $query->where('tingkat', $tingkat);
        }

        // Search by nama or kode
        if ($search = $request->query('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                  ->orWhere('kode', 'like', "%{$search}%");
            });
        }

        $wilayah = $query->orderBy('tingkat')->orderBy('nama')->paginate(25)->withQueryString();
        $tingkatList = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan', 'rw', 'rt'];

        return view('wilayah.index', compact('wilayah', 'tingkatList'));
    }

    /**
     * Get tree (hanya untuk root/provinsi supaya ringan)
     */
    public function tree(): JsonResponse
    {
        // Hanya load provinsi untuk performance
        $tree = Wilayah::where('tingkat', 'provinsi')->orderBy('nama')->get();
        return response()->json($tree);
    }

    public function show(Wilayah $wilayah): JsonResponse
    {
        return response()->json(
            $wilayah->load(['parent:id,kode,nama,tingkat', 'children:id,kode,nama,tingkat,parent_id'])
        );
    }

    public function store(StoreWilayahRequest $request): JsonResponse
    {
        try {
            $wilayah = $this->service->create($request->validated());
            return response()->json($wilayah, 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function update(UpdateWilayahRequest $request, Wilayah $wilayah): JsonResponse
    {
        try {
            $updated = $this->service->update($wilayah, $request->validated());
            return response()->json($updated);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(Wilayah $wilayah): JsonResponse
    {
        try {
            $this->service->delete($wilayah);
            return response()->json(null, 204);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function descendants(Wilayah $wilayah): JsonResponse
    {
        return response()->json($this->service->getDescendants($wilayah));
    }

    /**
     * API: Ambil children langsung dari parent (untuk cascading dropdown form input rumah).
     * Accessible oleh semua role yang sudah login.
     */
    public function children(Wilayah $wilayah): JsonResponse
    {
        $children = $wilayah->children()
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama', 'tingkat']);

        return response()->json($children);
    }

    /**
     * API: Ambil list Kabupaten/Kota.
     */
    public function getKabupaten(): JsonResponse
    {
        $data = Wilayah::where('tingkat', Wilayah::TINGKAT_KABUPATEN_KOTA)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * API: Ambil list Kecamatan by kabupaten_id.
     */
    public function getKecamatan(Request $request, int $kabupatenId): JsonResponse
    {
        $data = Wilayah::where('tingkat', Wilayah::TINGKAT_KECAMATAN)
            ->where('parent_id', $kabupatenId)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * API: Ambil list Kelurahan/Desa by kecamatan_id.
     */
    public function getKelurahan(Request $request, int $kecamatanId): JsonResponse
    {
        $data = Wilayah::where('tingkat', Wilayah::TINGKAT_KELURAHAN)
            ->where('parent_id', $kecamatanId)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * SCRUM-202: Pencarian wilayah master (seeder Kemendagri) terintegrasi untuk Combobox & fallback Peta Surveyor.
     * Mengembalikan hierarki alamat untuk geocoding bertingkat sekaligus fallback koordinat rata-rata dari rumah
     * berkoordinat di wilayah tersebut (atau induknya) agar tetap bekerja saat layanan peta eksternal gagal.
     */
    public function searchForMap(Request $request): JsonResponse
    {
        $wilayahId = $request->integer('wilayah_id');
        $queryText = trim((string) $request->query('q', ''));

        if ($wilayahId > 0) {
            $wilayah = Wilayah::find($wilayahId);
            if (! $wilayah) {
                return response()->json(['success' => true, 'data' => []]);
            }

            return response()->json([
                'success' => true,
                'data' => [$this->formatWilayahMapItem($wilayah)],
            ]);
        }

        if (mb_strlen($queryText) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $needle = mb_strtolower($queryText);

        $matches = Wilayah::query()
            ->where('is_aktif', true)
            ->whereIn('tingkat', [
                Wilayah::TINGKAT_KELURAHAN,
                Wilayah::TINGKAT_KECAMATAN,
                Wilayah::TINGKAT_KABUPATEN_KOTA,
                Wilayah::TINGKAT_PROVINSI,
            ])
            ->whereRaw('LOWER(nama) LIKE ?', ['%'.$needle.'%'])
            ->orderByRaw("CASE tingkat WHEN 'kelurahan' THEN 1 WHEN 'kecamatan' THEN 2 WHEN 'kabupaten' THEN 3 WHEN 'provinsi' THEN 4 ELSE 5 END")
            ->orderBy('nama')
            ->limit(12)
            ->get(['id', 'kode', 'nama', 'tingkat', 'parent_id', 'path']);

        $items = $matches->map(fn (Wilayah $w) => $this->formatWilayahMapItem($w))->values();

        return response()->json([
            'success' => true,
            'data' => $items,
        ]);
    }

    private function formatWilayahMapItem(Wilayah $wilayah): array
    {
        // Kumpulkan rantai leluhur dari path atau parent_id
        $chain = [];
        $ids = array_values(array_filter(explode('/', $wilayah->path ?? '')));
        if (! empty($ids)) {
            $ancestors = Wilayah::whereIn('id', $ids)->get(['id', 'nama', 'tingkat', 'path'])->keyBy('id');
            foreach (array_reverse($ids) as $id) {
                $item = $ancestors->get((int) $id);
                if ($item) {
                    $chain[] = $item;
                }
            }
        } else {
            $cursor = $wilayah;
            $guard = 0;
            while ($cursor && $guard < 6) {
                $guard++;
                $chain[] = $cursor;
                $cursor = $cursor->parent_id ? Wilayah::find($cursor->parent_id) : null;
            }
        }

        // Susun query geocoding bertingkat (spesifik -> lebih luas)
        $relevantNames = [];
        foreach ($chain as $node) {
            if (in_array($node->tingkat, [
                Wilayah::TINGKAT_KELURAHAN,
                Wilayah::TINGKAT_KECAMATAN,
                Wilayah::TINGKAT_KABUPATEN_KOTA,
                Wilayah::TINGKAT_PROVINSI,
            ], true)) {
                $relevantNames[] = $node->nama;
            }
        }
        $relevantNames = array_values(array_unique($relevantNames));
        if (empty($relevantNames)) {
            $relevantNames = [$wilayah->nama];
        }

        $queries = [];
        $count = count($relevantNames);
        for ($i = 0; $i < $count; $i++) {
            $slice = array_slice($relevantNames, $i);
            $queries[] = implode(', ', $slice).', Indonesia';
        }

        // Fallback koordinat rata-rata dari rumah berkoordinat di wilayah ini atau leluhurnya
        $fallbackCoords = null;
        foreach ($chain as $candidate) {
            if (! in_array($candidate->tingkat, [
                Wilayah::TINGKAT_RT,
                Wilayah::TINGKAT_RW,
                Wilayah::TINGKAT_KELURAHAN,
                Wilayah::TINGKAT_KECAMATAN,
                Wilayah::TINGKAT_KABUPATEN_KOTA,
            ], true)) {
                continue;
            }

            $agg = RumahWarga::query()
                ->whereNotNull('latitude')
                ->whereNotNull('longitude')
                ->whereHas('wilayah', function ($q) use ($candidate) {
                    $q->where('id', $candidate->id);
                    if (! empty($candidate->path)) {
                        $q->orWhere('path', $candidate->path)
                            ->orWhere('path', 'like', $candidate->path.'/%');
                    }
                })
                ->selectRaw('AVG(latitude) as avg_lat, AVG(longitude) as avg_lng, COUNT(*) as total')
                ->first();

            if ($agg && (int) $agg->total > 0 && $agg->avg_lat !== null && $agg->avg_lng !== null) {
                $fallbackCoords = [
                    'lat' => round((float) $agg->avg_lat, 7),
                    'lng' => round((float) $agg->avg_lng, 7),
                    'source' => $candidate->nama,
                    'zoom' => match ($candidate->tingkat) {
                        Wilayah::TINGKAT_RT, Wilayah::TINGKAT_RW, Wilayah::TINGKAT_KELURAHAN => 16,
                        Wilayah::TINGKAT_KECAMATAN => 14,
                        default => 12,
                    },
                ];
                break;
            }
        }

        $tingkatLabel = match ($wilayah->tingkat) {
            Wilayah::TINGKAT_KELURAHAN => 'Kelurahan/Desa',
            Wilayah::TINGKAT_KECAMATAN => 'Kecamatan',
            Wilayah::TINGKAT_KABUPATEN_KOTA => 'Kabupaten/Kota',
            Wilayah::TINGKAT_PROVINSI => 'Provinsi',
            default => ucfirst((string) $wilayah->tingkat),
        };

        return [
            'id' => (int) $wilayah->id,
            'nama' => $wilayah->nama,
            'tingkat' => $wilayah->tingkat,
            'tingkat_label' => $tingkatLabel,
            'full_label' => implode(', ', $relevantNames),
            'queries' => $queries,
            'fallback_coords' => $fallbackCoords,
        ];
    }
}