<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RumahTahapRenovasi extends Model
{
    protected $table = 'rumah_tahap_renovasi';

    public const SUMBER_SURVEI = 'survei';
    public const SUMBER_DEFAULT = 'default';
    public const SUMBER_CUSTOM_SURVEYOR = 'custom_surveyor';
    public const SUMBER_CUSTOM_ADMIN = 'custom_admin';

    protected $fillable = [
        'rumah_id',
        'template_id',
        'komponen_kode',
        'nama_tahap',
        'estimasi_hari',
        'urutan',
        'sumber',
        'catatan_penyesuaian',
    ];

    protected $casts = [
        'estimasi_hari' => 'integer',
        'urutan'        => 'integer',
    ];

    public function rumah(): BelongsTo
    {
        return $this->belongsTo(RumahWarga::class, 'rumah_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(TemplateTahapRenovasi::class, 'template_id');
    }
}
