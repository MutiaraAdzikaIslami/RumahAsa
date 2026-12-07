<?php

namespace App\Modules\Users\Services;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\RumahWarga;
use App\Models\SurveiKelayakan;
use App\Models\User;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * FR-05: User management service.
 */
class UserService
{
    public function __construct(
        private readonly Hasher $hasher,
        private readonly AuditLogger $auditLogger,
    ) {
    }

    public function generatePassword(): string
    {
        $alphabet = (string) config('rumahasa.password_alphabet',
            'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789');

        $length = (int) config('rumahasa.password_length', 12);
        $length = max(8, min(64, $length));

        $alphabetLen = strlen($alphabet);
        if ($alphabetLen < 8) {
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            $alphabetLen = strlen($alphabet);
        }

        do {
            $plain = '';
            $bytes = random_bytes($length);
            for ($i = 0; $i < $length; $i++) {
                $plain .= $alphabet[ord($bytes[$i]) % $alphabetLen];
            }
        } while (
            !preg_match('/[A-Z]/', $plain)
            || !preg_match('/[a-z]/', $plain)
            || !preg_match('/[0-9]/', $plain)
        );

        return $plain;
    }

    public function hashPassword(string $plaintext): string
    {
        return $this->hasher->make($plaintext);
    }

    public function normalizeUsername(string $username): string
    {
        return strtolower(trim($username));
    }

    public function createUser(array $data): array
    {
        $plain = $this->generatePassword();
        $hashed = $this->hashPassword($plain);

        $payload = [
            'role_id'              => (int) $data['role_id'],
            'wilayah_id'           => $data['wilayah_id'] ?? null,
            'nama'                 => trim((string) $data['nama']),
            'username'             => $this->normalizeUsername((string) $data['username']),
            'email'                => isset($data['email']) && $data['email'] !== ''
                ? strtolower(trim((string) $data['email']))
                : null,
            'password'             => $hashed,
            'must_change_password' => true,
            'is_aktif'             => (bool) ($data['is_aktif'] ?? true),
            'failed_login_count'   => 0,
            'locked_until'         => null,
        ];

        $user = DB::transaction(function () use ($payload) {
            return User::create($payload);
        });

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['USER_CREATE'],
            entitas:   'users',
            entitasId: $user->id,
            dataBaru:  [
                'role_id'  => $user->role_id,
                'username' => $user->username,
                'nama'     => $user->nama,
                'is_aktif' => $user->is_aktif,
            ],
        );

        return [
            'user'               => $user,
            'password_plaintext' => $plain,
        ];
    }

    public function updateUser(User $user, array $data): User
    {
        $dataLama = $user->only(['role_id', 'wilayah_id', 'nama', 'username', 'email', 'is_aktif']);

        $user->forceFill([
            'role_id'    => (int) $data['role_id'],
            'wilayah_id' => array_key_exists('wilayah_id', $data) ? $data['wilayah_id'] : $user->wilayah_id,
            'nama'       => trim((string) $data['nama']),
            'username'   => $this->normalizeUsername((string) $data['username']),
            'email'      => isset($data['email']) && $data['email'] !== ''
                ? strtolower(trim((string) $data['email']))
                : null,
            'is_aktif'   => (bool) ($data['is_aktif'] ?? $user->is_aktif),
        ])->save();

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['USER_UPDATE'],
            entitas:   'users',
            entitasId: $user->id,
            dataBaru:  $user->fresh()->only(['role_id', 'wilayah_id', 'nama', 'username', 'email', 'is_aktif']),
            dataLama:  $dataLama,
        );

        return $user->fresh();
    }

    public function resetPassword(User $user): array
    {
        $plain  = $this->generatePassword();
        $hashed = $this->hashPassword($plain);

        $user->forceFill([
            'password'             => $hashed,
            'must_change_password' => true,
            'password_changed_at'  => null,
            'failed_login_count'   => 0,
            'locked_until'         => null,
        ]);
        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['PASSWORD_RESET_BY_ADMIN'],
            entitas:   'users',
            entitasId: $user->id,
            dataBaru:  ['reset_at' => now()->toDateTimeString()],
        );

        return [
            'user'               => $user->fresh(),
            'password_plaintext' => $plain,
        ];
    }

    public function deleteUser(User $user): void
    {
        DB::transaction(function () use ($user) {
            $user->delete();

            $this->auditLogger->catat(
                aksi:      AuditLog::AKSI['USER_DELETE'],
                entitas:   'users',
                entitasId: $user->id,
                dataLama:  ['username' => $user->username, 'nama' => $user->nama],
            );
        });
    }

    public function restoreUser(int $userId): ?User
    {
        $user = User::withTrashed()->find($userId);
        if (!$user) {
            return null;
        }

        $user->restore();

        $this->auditLogger->catat(
            aksi:      AuditLog::AKSI['USER_RESTORE'],
            entitas:   'users',
            entitasId: $user->id,
        );

        return $user->fresh();
    }

    /**
     * SCRUM-187: Daftar rumah (tugas aktif) yang sedang ditangani surveyor
     * (selain status terminal Selesai & Layak Huni).
     */
    public function getActiveSurveyorTasks(User $user): Collection
    {
        return RumahWarga::where('surveyor_id', $user->id)
            ->whereNotIn('status', [RumahWarga::STATUS_SELESAI, RumahWarga::STATUS_LAYAK_HUNI])
            ->orderBy('id')
            ->get(['id', 'kode_registrasi', 'nama_kepala_keluarga', 'status', 'wilayah_id']);
    }

    /**
     * SCRUM-187: Daftar surveyor aktif lain yang bertugas di Kabupaten/Kota yang sama.
     */
    public function getReplacementSurveyors(User $user): Collection
    {
        $user->loadMissing('wilayah.parent.parent.parent');
        $targetKab = $user->wilayah?->resolveKabupaten();
        $targetWilayahId = $user->wilayah_id;

        $candidates = User::with(['role', 'wilayah.parent.parent.parent'])
            ->whereHas('role', fn ($q) => $q->where('kode', 'surveyor'))
            ->where('is_aktif', true)
            ->where('id', '!=', $user->id)
            ->orderBy('nama')
            ->get();

        $matched = $candidates->filter(function (User $candidate) use ($targetKab, $targetWilayahId) {
            if ($targetKab) {
                $candKab = $candidate->wilayah?->resolveKabupaten();
                return $candKab !== null && (int) $candKab->id === (int) $targetKab->id;
            }
            return $targetWilayahId !== null && (int) $candidate->wilayah_id === (int) $targetWilayahId;
        })->values();

        if ($matched->isEmpty()) {
            return collect();
        }

        // Hitung beban tugas aktif tiap kandidat surveyor pengganti
        $counts = RumahWarga::whereIn('surveyor_id', $matched->pluck('id'))
            ->whereNotIn('status', [RumahWarga::STATUS_SELESAI, RumahWarga::STATUS_LAYAK_HUNI])
            ->selectRaw('surveyor_id, COUNT(*) as total')
            ->groupBy('surveyor_id')
            ->pluck('total', 'surveyor_id');

        return $matched->map(function (User $candidate) use ($counts) {
            $candidate->setAttribute('tugas_aktif_count', (int) ($counts[$candidate->id] ?? 0));
            return $candidate;
        });
    }

    /**
     * SCRUM-188: Informasi lengkap untuk menentukan modal penonaktifan & turnover.
     */
    public function getTurnoverInfo(User $user): array
    {
        $user->loadMissing(['role', 'wilayah.parent.parent.parent']);
        $wilayahNama = $user->wilayah?->resolveKabupaten()?->nama ?? $user->wilayah?->nama ?? 'Tanpa Wilayah';

        if (!$user->is_aktif) {
            return [
                'user_id'            => $user->id,
                'nama'               => $user->nama,
                'is_surveyor'        => $user->isSurveyor(),
                'is_aktif'           => false,
                'wilayah_nama'       => $wilayahNama,
                'active_tasks_count' => 0,
                'summary'            => ['belum_disurvei' => 0, 'sedang_diproses' => 0],
                'tasks_preview'      => [],
                'replacements'       => [],
                'modal_type'         => 'activate',
            ];
        }

        if (!$user->isSurveyor()) {
            return [
                'user_id'            => $user->id,
                'nama'               => $user->nama,
                'is_surveyor'        => false,
                'is_aktif'           => true,
                'wilayah_nama'       => $wilayahNama,
                'active_tasks_count' => 0,
                'summary'            => ['belum_disurvei' => 0, 'sedang_diproses' => 0],
                'tasks_preview'      => [],
                'replacements'       => [],
                'modal_type'         => 'simple_deactivate',
            ];
        }

        $activeTasks = $this->getActiveSurveyorTasks($user);
        $replacements = $activeTasks->isNotEmpty()
            ? $this->getReplacementSurveyors($user)
            : collect();

        $belumDisurvei = $activeTasks->whereIn('status', [
            RumahWarga::STATUS_DRAF,
            RumahWarga::STATUS_PERLU_PERBAIKAN,
        ])->count();
        $sedangDiproses = $activeTasks->count() - $belumDisurvei;

        $modalType = 'simple_deactivate';
        if ($activeTasks->isNotEmpty()) {
            $modalType = $replacements->isNotEmpty() ? 'turnover' : 'no_replacement';
        }

        return [
            'user_id'            => $user->id,
            'nama'               => $user->nama,
            'is_surveyor'        => true,
            'is_aktif'           => true,
            'wilayah_nama'       => $wilayahNama,
            'active_tasks_count' => $activeTasks->count(),
            'summary'            => [
                'belum_disurvei'  => $belumDisurvei,
                'sedang_diproses' => $sedangDiproses,
            ],
            'tasks_preview'      => $activeTasks->take(5)->map(fn ($r) => [
                'id'              => $r->id,
                'kode_registrasi' => $r->kode_registrasi,
                'nama_kk'         => $r->nama_kepala_keluarga ?? '-',
                'status'          => $r->status,
            ])->values()->all(),
            'replacements'       => $replacements->map(fn (User $c) => [
                'id'                => $c->id,
                'nama'              => $c->nama,
                'username'          => $c->username,
                'wilayah_nama'      => $c->wilayah?->resolveKabupaten()?->nama ?? $c->wilayah?->nama ?? '-',
                'tugas_aktif_count' => (int) $c->getAttribute('tugas_aktif_count'),
            ])->values()->all(),
            'modal_type'         => $modalType,
        ];
    }

    public function toggleAktif(User $user, ?int $replacementSurveyorId = null): User
    {
        return DB::transaction(function () use ($user, $replacementSurveyorId) {
            if ($user->isAdmin() && $user->is_aktif) {
                $adminAktifCount = User::whereHas('role', fn ($q) => $q->where('kode', 'admin'))
                    ->where('is_aktif', true)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->get(['id'])
                    ->count();

                if ($adminAktifCount <= 1) {
                    throw new \RuntimeException('Tidak dapat menonaktifkan admin terakhir yang aktif.');
                }
            }

            $turnoverMeta = null;

            // SCRUM-188: Saat menonaktifkan Surveyor dengan tugas aktif, wajib alihkan ke surveyor pengganti di lokasi sama
            if ($user->isSurveyor() && $user->is_aktif) {
                $activeTasks = RumahWarga::where('surveyor_id', $user->id)
                    ->whereNotIn('status', [RumahWarga::STATUS_SELESAI, RumahWarga::STATUS_LAYAK_HUNI])
                    ->lockForUpdate()
                    ->get(['id', 'kode_registrasi', 'status']);

                if ($activeTasks->isNotEmpty()) {
                    $user->loadMissing('wilayah.parent.parent.parent');
                    $wilayahNama = $user->wilayah?->resolveKabupaten()?->nama ?? $user->wilayah?->nama ?? 'wilayah tugasnya';
                    $replacements = $this->getReplacementSurveyors($user);

                    if ($replacements->isEmpty()) {
                        throw new \RuntimeException(
                            "Tidak dapat menonaktifkan surveyor karena masih memiliki {$activeTasks->count()} tugas aktif dan belum ada surveyor pengganti aktif di {$wilayahNama}."
                        );
                    }

                    if ($replacementSurveyorId === null) {
                        throw new \RuntimeException(
                            "Surveyor masih memiliki {$activeTasks->count()} tugas aktif. Pilih surveyor pengganti di {$wilayahNama} terlebih dahulu."
                        );
                    }

                    $replacement = $replacements->firstWhere('id', $replacementSurveyorId);
                    if (!$replacement) {
                        throw new \RuntimeException(
                            "Surveyor pengganti tidak valid atau tidak bertugas pada wilayah {$wilayahNama}."
                        );
                    }

                    $taskIds = $activeTasks->pluck('id')->all();

                    RumahWarga::whereIn('id', $taskIds)->update([
                        'surveyor_id' => $replacement->id,
                    ]);

                    SurveiKelayakan::whereIn('rumah_id', $taskIds)
                        ->where('surveyor_id', $user->id)
                        ->update([
                            'surveyor_id' => $replacement->id,
                        ]);

                    $turnoverMeta = [
                        'replacement_surveyor_id'   => $replacement->id,
                        'replacement_surveyor_nama' => $replacement->nama,
                        'transferred_count'         => count($taskIds),
                        'transferred_rumah_ids'     => $taskIds,
                    ];

                    $this->auditLogger->catat(
                        aksi:      AuditLog::AKSI['SURVEYOR_TURNOVER'],
                        entitas:   'users',
                        entitasId: $user->id,
                        dataBaru:  $turnoverMeta,
                        dataLama:  [
                            'surveyor_id'   => $user->id,
                            'surveyor_nama' => $user->nama,
                        ],
                    );
                }
            }

            $baru = !$user->is_aktif;
            $user->forceFill(['is_aktif' => $baru])->save();

            $auditPayload = ['is_aktif' => $baru];
            if ($turnoverMeta !== null) {
                $auditPayload['turnover'] = $turnoverMeta;
            }

            $this->auditLogger->catat(
                aksi:      $baru ? AuditLog::AKSI['USER_ACTIVATE'] : AuditLog::AKSI['USER_DEACTIVATE'],
                entitas:   'users',
                entitasId: $user->id,
                dataBaru:  $auditPayload,
            );

            $fresh = $user->fresh();
            if ($turnoverMeta !== null) {
                $fresh->setAttribute('turnover_meta', $turnoverMeta);
            }

            return $fresh;
        });
    }

    public function listRoles(): array
    {
        return Role::orderBy('id')->get(['id', 'kode', 'nama'])->toArray();
    }
}