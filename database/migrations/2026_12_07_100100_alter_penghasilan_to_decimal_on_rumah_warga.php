<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rumah_warga', function (Blueprint $table) {
            $table->decimal('penghasilan', 15, 2)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('rumah_warga', function (Blueprint $table) {
            $table->bigInteger('penghasilan')->nullable()->change();
        });
    }
};
