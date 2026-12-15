<?php

namespace App\Models;

use Database\Seeders\TemplateTahapRenovasiSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateTahapRenovasi extends Model
{
    protected $table = 'template_tahap_renovasi';

    protected $fillable = [
        'kode',
        'nama_tahap',
        'komponen_kode',
        'estimasi_hari',
        'urutan',
        'is_wajib',
        'is_aktif',
        'deskripsi',
    ];

    protected $casts = [
        'estimasi_hari' => 'integer',
        'urutan'        => 'integer',
        'is_wajib'      => 'boolean',
        'is_aktif'      => 'boolean',
    ];

    public function rumahTahap(): HasMany
    {
        return $this->hasMany(RumahTahapRenovasi::class, 'template_id');
    }

    /**
     * Pastikan 9 template standar tersedia jika tabel masih kosong (termasuk pada environment test).
     */
    public static function ensureSeeded(): void
    {
        if (static::query()->count() === 0) {
            (new TemplateTahapRenovasiSeeder())->run();
        }
    }
}
