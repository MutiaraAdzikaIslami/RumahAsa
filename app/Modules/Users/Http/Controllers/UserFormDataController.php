<?php

namespace App\Modules\Users\Http\Controllers;

use App\Models\Role;
use App\Models\Wilayah;
use App\Modules\Wilayah\Services\WilayahService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/**
 * FR-06 & SCRUM-178: Endpoint untuk hydrate form user (roles + daftar Kabupaten/Kota).
 */
class UserFormDataController extends Controller
{
    public function __construct(private readonly WilayahService $wilayahService)
    {
    }

    public function index(): JsonResponse
    {
        $roles = Role::orderBy('nama')->get(['id', 'kode', 'nama']);
        $wilayahTree = $this->wilayahService->getTree();
        $kabupatenList = Wilayah::where('tingkat', Wilayah::TINGKAT_KABUPATEN_KOTA)
            ->where('is_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'kode', 'nama']);

        return response()->json([
            'roles' => $roles,
            'wilayah_tree' => $wilayahTree,
            'kabupaten_list' => $kabupatenList,
            'rules' => [
                'roles_wajib_wilayah' => ['surveyor'],
                'surveyor_wilayah_tingkat' => Wilayah::TINGKAT_KABUPATEN_KOTA,
                'roles_lihat_semua_wilayah' => ['verifikator', 'admin', 'pimpinan'],
            ],
        ]);
    }
}