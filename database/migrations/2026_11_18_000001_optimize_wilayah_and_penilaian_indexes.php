<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            // 1. Hapus indeks duplikat pada wilayah.path dan tambahkan indeks pattern_ops untuk query LIKE 'prefix%'
            DB::statement('DROP INDEX IF EXISTS wilayah_path_idx;');
            DB::statement('CREATE INDEX IF NOT EXISTS wilayah_path_pattern_idx ON wilayah (path varchar_pattern_ops);');

            // 2. Tambahkan indeks selektif (parent_id, tingkat) untuk endpoint cascading wilayah
            DB::statement('CREATE INDEX IF NOT EXISTS wilayah_parent_id_tingkat_idx ON wilayah (parent_id, tingkat);');

            // 3. Tambahkan indeks composite untuk relasi RumahWarga::penilaianAktif() & histori penilaian
            DB::statement('CREATE INDEX IF NOT EXISTS penilaian_rumah_id_is_aktif_idx ON penilaian (rumah_id, is_aktif);');

            if (Schema::hasColumn('penilaian', 'verifikator_id')) {
                DB::statement('CREATE INDEX IF NOT EXISTS penilaian_verifikator_id_idx ON penilaian (verifikator_id);');
            }
        } else {
            Schema::table('wilayah', function (Blueprint $table) {
                if (Schema::hasIndex('wilayah', 'wilayah_path_idx')) {
                    $table->dropIndex('wilayah_path_idx');
                }
                if (! Schema::hasIndex('wilayah', 'wilayah_path_pattern_idx')) {
                    $table->index('path', 'wilayah_path_pattern_idx');
                }
                if (! Schema::hasIndex('wilayah', 'wilayah_parent_id_tingkat_idx')) {
                    $table->index(['parent_id', 'tingkat'], 'wilayah_parent_id_tingkat_idx');
                }
            });

            Schema::table('penilaian', function (Blueprint $table) {
                if (! Schema::hasIndex('penilaian', 'penilaian_rumah_id_is_aktif_idx')) {
                    $table->index(['rumah_id', 'is_aktif'], 'penilaian_rumah_id_is_aktif_idx');
                }
                if (Schema::hasColumn('penilaian', 'verifikator_id') && ! Schema::hasIndex('penilaian', 'penilaian_verifikator_id_idx')) {
                    $table->index('verifikator_id', 'penilaian_verifikator_id_idx');
                }
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS penilaian_verifikator_id_idx;');
            DB::statement('DROP INDEX IF EXISTS penilaian_rumah_id_is_aktif_idx;');
            DB::statement('DROP INDEX IF EXISTS wilayah_parent_id_tingkat_idx;');
            DB::statement('DROP INDEX IF EXISTS wilayah_path_pattern_idx;');
            DB::statement('CREATE INDEX IF NOT EXISTS wilayah_path_idx ON wilayah (path);');
        } else {
            Schema::table('penilaian', function (Blueprint $table) {
                if (Schema::hasIndex('penilaian', 'penilaian_verifikator_id_idx')) {
                    $table->dropIndex('penilaian_verifikator_id_idx');
                }
                if (Schema::hasIndex('penilaian', 'penilaian_rumah_id_is_aktif_idx')) {
                    if (! Schema::hasIndex('penilaian', 'penilaian_rumah_id_foreign') && ! Schema::hasIndex('penilaian', 'penilaian_rumah_id_index')) {
                        $table->index('rumah_id', 'penilaian_rumah_id_index');
                    }
                    $table->dropIndex('penilaian_rumah_id_is_aktif_idx');
                }
            });

            Schema::table('wilayah', function (Blueprint $table) {
                if (Schema::hasIndex('wilayah', 'wilayah_parent_id_tingkat_idx')) {
                    if (! Schema::hasIndex('wilayah', 'wilayah_parent_id_foreign') && ! Schema::hasIndex('wilayah', 'wilayah_parent_id_index')) {
                        $table->index('parent_id', 'wilayah_parent_id_index');
                    }
                    $table->dropIndex('wilayah_parent_id_tingkat_idx');
                }
                if (Schema::hasIndex('wilayah', 'wilayah_path_pattern_idx')) {
                    $table->dropIndex('wilayah_path_pattern_idx');
                }
                if (! Schema::hasIndex('wilayah', 'wilayah_path_idx')) {
                    $table->index('path', 'wilayah_path_idx');
                }
            });
        }
    }
};