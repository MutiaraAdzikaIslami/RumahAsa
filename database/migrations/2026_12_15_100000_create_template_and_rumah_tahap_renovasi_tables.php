<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('template_tahap_renovasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 60)->unique();
            $table->string('nama_tahap', 120);
            $table->string('komponen_kode', 50)->nullable()->index();
            $table->unsignedSmallInteger('estimasi_hari')->default(3);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->boolean('is_wajib')->default(false);
            $table->boolean('is_aktif')->default(true);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('rumah_tahap_renovasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rumah_id')->constrained('rumah_warga')->cascadeOnDelete();
            $table->foreignId('template_id')->nullable()->constrained('template_tahap_renovasi')->nullOnDelete();
            $table->string('komponen_kode', 50)->nullable();
            $table->string('nama_tahap', 120);
            $table->unsignedSmallInteger('estimasi_hari')->default(3);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('sumber', 30)->default('survei');
            $table->text('catatan_penyesuaian')->nullable();
            $table->timestamps();

            $table->index(['rumah_id', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rumah_tahap_renovasi');
        Schema::dropIfExists('template_tahap_renovasi');
    }
};
