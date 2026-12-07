<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rumah_warga', function (Blueprint $table) {
            $table->date('jadwal_progres_mulai')->nullable()->after('status');
            $table->date('jadwal_progres_selesai')->nullable()->after('jadwal_progres_mulai');
            $table->unsignedTinyInteger('target_progres_persentase')->nullable()->after('jadwal_progres_selesai');
            $table->string('target_progres_tahap', 100)->nullable()->after('target_progres_persentase');
        });

        Schema::table('progres_renovasi', function (Blueprint $table) {
            $table->boolean('is_di_luar_jadwal')->default(false)->after('catatan');
            $table->string('keterangan_anomali', 255)->nullable()->after('is_di_luar_jadwal');
        });

        Schema::table('audit_log', function (Blueprint $table) {
            $table->boolean('is_anomali')->default(false)->after('data_baru');
            $table->index('is_anomali', 'idx_audit_log_is_anomali');
        });
    }

    public function down(): void
    {
        Schema::table('audit_log', function (Blueprint $table) {
            $table->dropIndex('idx_audit_log_is_anomali');
            $table->dropColumn('is_anomali');
        });

        Schema::table('progres_renovasi', function (Blueprint $table) {
            $table->dropColumn(['is_di_luar_jadwal', 'keterangan_anomali']);
        });

        Schema::table('rumah_warga', function (Blueprint $table) {
            $table->dropColumn([
                'jadwal_progres_mulai',
                'jadwal_progres_selesai',
                'target_progres_persentase',
                'target_progres_tahap',
            ]);
        });
    }
};
