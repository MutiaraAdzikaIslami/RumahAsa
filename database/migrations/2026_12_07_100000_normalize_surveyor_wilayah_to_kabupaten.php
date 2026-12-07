<?php

use App\Models\Role;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $surveyorRole = Role::where('kode', 'surveyor')->first();
        if (! $surveyorRole) {
            return;
        }

        $surveyors = User::withTrashed()
            ->where('role_id', $surveyorRole->id)
            ->whereNotNull('wilayah_id')
            ->with('wilayah.parent.parent.parent')
            ->get();

        foreach ($surveyors as $surveyor) {
            $wilayah = $surveyor->wilayah;
            if (! $wilayah || $wilayah->tingkat === Wilayah::TINGKAT_KABUPATEN_KOTA) {
                continue;
            }

            $kabupaten = $wilayah->resolveKabupaten();
            if ($kabupaten) {
                $surveyor->forceFill(['wilayah_id' => $kabupaten->id])->saveQuietly();
            }
        }
    }

    public function down(): void
    {
        // Normalisasi data wilayah surveyor ke Kabupaten/Kota bersifat satu arah.
    }
};
