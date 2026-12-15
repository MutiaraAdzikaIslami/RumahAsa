<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rumah_warga', function (Blueprint $table) {
            $table->decimal('luas_tanah', 8, 2)->nullable()->after('luas_rumah');
            $table->unsignedSmallInteger('tahun_dibangun')->nullable()->after('luas_tanah');
            $table->unsignedTinyInteger('jumlah_ruang')->nullable()->after('tahun_dibangun');
            $table->unsignedTinyInteger('jumlah_lantai')->nullable()->after('jumlah_ruang');
        });
    }

    public function down(): void
    {
        Schema::table('rumah_warga', function (Blueprint $table) {
            $table->dropColumn([
                'luas_tanah',
                'tahun_dibangun',
                'jumlah_ruang',
                'jumlah_lantai',
            ]);
        });
    }
};
