<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RumahWarga extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'rumah_warga';

    protected $fillable = [
        'kode_registrasi',
        'nama_kepala_keluarga',
        'nik_enc', 'nik_hash',
        'no_kk_enc', 'no_kk_hash',
        'jumlah_anggota',
        'luas_rumah',
        'luas_tanah', 'tahun_dibangun', 'jumlah_ruang', 'jumlah_lantai',
        'pekerjaan', 'penghasilan', 'status_kepemilikan',
        'alamat',
        'latitude', 'longitude',
        'wilayah_id', 'surveyor_id',
        'status',
        'jadwal_progres_mulai', 'jadwal_progres_selesai',
        'target_progres_persentase', 'target_progres_tahap',
    ];

    protected $casts = [
        'luas_rumah'                => 'decimal:2',
        'luas_tanah'                => 'decimal:2',
        'tahun_dibangun'            => 'integer',
        'jumlah_ruang'              => 'integer',
        'jumlah_lantai'             => 'integer',
        'latitude'                  => 'decimal:7',
        'longitude'                 => 'decimal:7',
        'penghasilan'               => 'decimal:2',
        'jumlah_anggota'            => 'integer',
        'jadwal_progres_mulai'      => 'date',
        'jadwal_progres_selesai'    => 'date',
        'target_progres_persentase' => 'integer',
    ];

    public const STATUS_MENUNGGU_SURVEI   = 'Menunggu Disurvei';
    public const STATUS_DRAF              = 'Draf';
    public const STATUS_DIAJUKAN          = 'Diajukan';
    public const STATUS_PERLU_PERBAIKAN   = 'Perlu Perbaikan';
    public const STATUS_LAYAK_HUNI        = 'Layak Huni';
    public const STATUS_PENERIMA_BANTUAN  = 'Penerima Bantuan';
    public const STATUS_DALAM_RENOVASI    = 'Dalam Renovasi';
    public const STATUS_SELESAI           = 'Selesai';

    public const STATUS_LIST = [
        self::STATUS_DRAF,
        self::STATUS_DIAJUKAN,
        self::STATUS_PERLU_PERBAIKAN,
        self::STATUS_LAYAK_HUNI,
        self::STATUS_PENERIMA_BANTUAN,
        self::STATUS_DALAM_RENOVASI,
        self::STATUS_SELESAI,
    ];

    /**
     * 8 Status Alur Lengkap untuk kartu statistik dan filter tampilan semua role.
     */
    public const STATUS_ALUR_LIST = [
        self::STATUS_MENUNGGU_SURVEI,
        self::STATUS_DRAF,
        self::STATUS_DIAJUKAN,
        self::STATUS_PERLU_PERBAIKAN,
        self::STATUS_LAYAK_HUNI,
        self::STATUS_PENERIMA_BANTUAN,
        self::STATUS_DALAM_RENOVASI,
        self::STATUS_SELESAI,
    ];

    /**
     * Legenda warna status kategorik yang konsisten di seluruh role.
     */
    public const STATUS_BADGE_CLASSES = [
        self::STATUS_MENUNGGU_SURVEI  => 'bg-slate-100 text-slate-700 border border-slate-300',
        self::STATUS_DRAF             => 'bg-sky-100 text-sky-800 border border-sky-300',
        self::STATUS_DIAJUKAN         => 'bg-blue-100 text-blue-700 border border-blue-300',
        self::STATUS_PERLU_PERBAIKAN  => 'bg-amber-100 text-amber-800 border border-amber-300',
        self::STATUS_LAYAK_HUNI       => 'bg-emerald-100 text-emerald-800 border border-emerald-300',
        self::STATUS_PENERIMA_BANTUAN => 'bg-rose-100 text-rose-700 border border-rose-300',
        self::STATUS_DALAM_RENOVASI   => 'bg-purple-100 text-purple-700 border border-purple-300',
        self::STATUS_SELESAI          => 'bg-teal-100 text-teal-800 border border-teal-300',
    ];

    public const STATUS_DOT_COLORS = [
        self::STATUS_MENUNGGU_SURVEI  => '#64748B',
        self::STATUS_DRAF             => '#0284C7',
        self::STATUS_DIAJUKAN         => '#2563EB',
        self::STATUS_PERLU_PERBAIKAN  => '#D97706',
        self::STATUS_LAYAK_HUNI       => '#059669',
        self::STATUS_PENERIMA_BANTUAN => '#E11D48',
        self::STATUS_DALAM_RENOVASI   => '#7C3AED',
        self::STATUS_SELESAI          => '#0D9488',
    ];

    public function wilayah(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class);
    }

    public function surveyor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'surveyor_id');
    }

    public function survei(): HasMany
    {
        return $this->hasMany(SurveiKelayakan::class, 'rumah_id');
    }

    public function tahapRenovasi(): HasMany
    {
        return $this->hasMany(RumahTahapRenovasi::class, 'rumah_id')
            ->orderBy('urutan')
            ->orderBy('id');
    }

    public function surveiAktif()
    {
        return $this->survei()->first();
    }

    public function riwayatStatus(): HasMany
    {
        return $this->hasMany(RiwayatStatus::class, 'rumah_id');
    }

    public function bisaDiedit(): bool
    {
        return in_array($this->status, [self::STATUS_DRAF, self::STATUS_PERLU_PERBAIKAN]);
    }

    public function nikPenuh(): string
    {
        if (!$this->nik_enc) {
            return '-';
        }

        return app(\App\Modules\Core\Services\NikEncryptor::class)->decryptNik($this->nik_enc);
    }

    public function nikTersamar(): string
    {
        $nik = app(\App\Modules\Core\Services\NikEncryptor::class)->decryptNik($this->nik_enc);
        if (strlen($nik) < 16) return $nik;
        return substr($nik, 0, 6) . str_repeat('*', 6) . substr($nik, -4);
    }

    /**
     * Tampilkan NIK sesuai RBAC:
     * - Admin, Verifikator, dan Pimpinan melihat NIK penuh.
     * - Hanya Surveyor yang melihat NIK tersamar.
     */
    public function nikUntuk(?User $user = null): string
    {
        if (!$this->nik_enc) {
            return '-';
        }

        if ($user && ($user->isAdmin() || $user->isVerifikator() || $user->isPimpinan())) {
            return $this->nikPenuh();
        }

        return $this->nikTersamar();
    }

    public function nikUntukTampilanLaporan(?User $user = null): string
    {
        return $this->nikUntuk($user);
    }

    public function noKkTersamar(): string
    {
        $noKk = app(\App\Modules\Core\Services\NikEncryptor::class)->decryptNoKk($this->no_kk_enc);
        if (strlen($noKk) < 16) return $noKk;
        return substr($noKk, 0, 4) . str_repeat('*', 8) . substr($noKk, -4);
    }

    public function penerimaBantuan(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(PenerimaBantuan::class, 'rumah_id');
    }

    public function scopeStatus(Builder $q, string $status): Builder
    {
        return $q->where('status', $status);
    }

    /**
     * Mengembalikan salah satu dari 8 status alur:
     * Bila status di DB adalah 'Draf' dan belum ada survei yang diisi, maka 'Menunggu Disurvei'.
     */
    public function statusAlur(): string
    {
        if ($this->status === self::STATUS_DRAF) {
            $survei = $this->relationLoaded('survei') ? $this->survei->first() : $this->survei()->first();
            if (!$survei) {
                return self::STATUS_MENUNGGU_SURVEI;
            }
            $hasFilledKomponen = $survei->komponenSurvei()
                ->where(function ($q) {
                    $q->whereNotNull('opsi_kondisi_id')->orWhereNotNull('catatan');
                })->exists();
            return $hasFilledKomponen ? self::STATUS_DRAF : self::STATUS_MENUNGGU_SURVEI;
        }
        return $this->status;
    }

    public function badgeStatusClass(?string $statusOverride = null): string
    {
        $st = $statusOverride ?? $this->statusAlur();
        return self::STATUS_BADGE_CLASSES[$st] ?? 'bg-slate-100 text-slate-700 border border-slate-300';
    }

    /**
     * Format alamat lengkap beserta RT/RW, contoh: "Jl. Griya Nyamplong Asri No. 76, RT 007/RW 007".
     */
    public function alamatLengkap(): string
    {
        $alamat = trim((string) ($this->alamat ?? ''));
        $rtRw = $this->wilayah?->rtRwLabel();
        if ($rtRw && $alamat !== '' && !str_contains(strtoupper($alamat), 'RT ')) {
            return rtrim($alamat, '., ') . ', ' . $rtRw;
        }
        if ($alamat !== '') {
            return $alamat;
        }
        return $rtRw ?: '-';
    }

    /**
     * Format nama wilayah singkat (Kelurahan & Kecamatan), contoh: "Kel. Nyamplong, Kec. Gayam".
     */
    public function wilayahSingkat(): string
    {
        return $this->wilayah?->namaKelurahanAtauWilayah() ?? '-';
    }

    /**
     * Format waktu terakhir diperbarui sesuai mockup: "Hari ini, 08.15", "Kemarin, 16.20", atau "18 Nov 2026".
     */
    public function terakhirDiperbaruiLabel(): string
    {
        $dt = $this->updated_at ?? $this->created_at;
        if (!$dt) {
            return '-';
        }
        $dt = $dt->timezone('Asia/Jakarta');
        if ($dt->isToday()) {
            return 'Hari ini, ' . $dt->format('H.i');
        }
        if ($dt->isYesterday()) {
            return 'Kemarin, ' . $dt->format('H.i');
        }
        $bulanSingkat = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return $dt->day . ' ' . ($bulanSingkat[$dt->month] ?? $dt->format('M')) . ' ' . $dt->year;
    }

    /**
     * SCRUM-191: Evaluasi apakah pengisian progres memiliki anomali waktu/jadwal:
     * - Tanggal progres melampaui waktu saat ini (future date / post-dated)
     * - Tanggal progres berada di luar jadwal estimasi yang ditentukan Admin
     * - Jika tidak ada jadwal estimasi: tanggal mendahului registrasi rumah atau backdate ekstrem (> 30 hari)
     *
     * Mengembalikan teks keterangan anomali jika terdeteksi anomali, atau null jika normal.
     */
    public function evaluasiAnomaliProgres(string $tanggalProgres, int $persentase): ?string
    {
        $tgl     = \Carbon\Carbon::parse($tanggalProgres)->startOfDay();
        $hariIni = now()->startOfDay();

        // 1. Future date (post-dated) selalu anomali
        if ($tgl->gt($hariIni)) {
            return sprintf(
                'Anomali: Tanggal progres (%s) melampaui tanggal hari ini (%s).',
                $tgl->format('d/m/Y'),
                $hariIni->format('d/m/Y')
            );
        }

        // 2. Jika jadwal estimasi ditetapkan, evaluasi terhadap jadwal estimasi
        if ($this->jadwal_progres_mulai || $this->jadwal_progres_selesai) {
            if ($this->jadwal_progres_mulai && $tgl->lt($this->jadwal_progres_mulai->copy()->startOfDay())) {
                return sprintf(
                    'Tanggal progres (%s) lebih awal dari jadwal mulai estimasi (%s).',
                    $tgl->format('d/m/Y'),
                    $this->jadwal_progres_mulai->format('d/m/Y')
                );
            }

            if ($this->jadwal_progres_selesai && $tgl->gt($this->jadwal_progres_selesai->copy()->startOfDay())) {
                return sprintf(
                    'Tanggal progres (%s) melewati batas jadwal selesai estimasi (%s).',
                    $tgl->format('d/m/Y'),
                    $this->jadwal_progres_selesai->format('d/m/Y')
                );
            }

            if (
                $this->jadwal_progres_selesai
                && $this->target_progres_persentase !== null
                && $tgl->equalTo($this->jadwal_progres_selesai->copy()->startOfDay())
                && $persentase < (int) $this->target_progres_persentase
            ) {
                return sprintf(
                    'Progres (%d%%) belum mencapai target estimasi (%d%%) pada batas jadwal (%s).',
                    $persentase,
                    (int) $this->target_progres_persentase,
                    $this->jadwal_progres_selesai->format('d/m/Y')
                );
            }

            return null;
        }

        // 3. Tanpa jadwal estimasi: cek mendahului tanggal registrasi rumah & backdate ekstrem (> 30 hari)
        if ($this->created_at && $tgl->lt($this->created_at->copy()->startOfDay())) {
            return sprintf(
                'Anomali: Tanggal progres (%s) mendahului tanggal registrasi rumah (%s).',
                $tgl->format('d/m/Y'),
                $this->created_at->format('d/m/Y')
            );
        }

        $selisihMundur = $tgl->diffInDays($hariIni, false);
        if ($selisihMundur > 30) {
            return sprintf(
                'Anomali: Tanggal progres (%s) memiliki selisih mundur (backdate) %d hari dari waktu server (%s).',
                $tgl->format('d/m/Y'),
                $selisihMundur,
                $hariIni->format('d/m/Y')
            );
        }

        return null;
    }

    /**
     * Evaluasi anomali tanggal pengisian survei terhadap tanggal registrasi rumah & waktu server:
     * - Tanggal survei mendahului tanggal registrasi rumah (created_at)
     * - Tanggal survei melampaui tanggal hari ini (future date)
     * - Backdate ekstrem (> 14 hari ke belakang dari waktu pencatatan server)
     */
    public function evaluasiAnomaliSurvei(string|\Carbon\CarbonInterface $tanggalSurvei): ?string
    {
        $tgl = $tanggalSurvei instanceof \Carbon\CarbonInterface
            ? $tanggalSurvei->copy()->startOfDay()
            : \Carbon\Carbon::parse($tanggalSurvei)->startOfDay();
        $hariIni = now()->startOfDay();

        if ($this->created_at && $tgl->lt($this->created_at->copy()->startOfDay())) {
            return sprintf(
                'Anomali: Tanggal survei (%s) mendahului tanggal registrasi rumah (%s).',
                $tgl->format('d/m/Y'),
                $this->created_at->format('d/m/Y')
            );
        }

        if ($tgl->gt($hariIni)) {
            return sprintf(
                'Anomali: Tanggal survei (%s) melampaui tanggal hari ini (%s).',
                $tgl->format('d/m/Y'),
                $hariIni->format('d/m/Y')
            );
        }

        $selisihMundur = $tgl->diffInDays($hariIni, false);
        if ($selisihMundur > 14) {
            return sprintf(
                'Anomali: Tanggal survei (%s) memiliki selisih mundur (backdate) %d hari dari waktu server (%s).',
                $tgl->format('d/m/Y'),
                $selisihMundur,
                $hariIni->format('d/m/Y')
            );
        }

        return null;
    }

    public function jadwalProgresLabel(): ?string
    {
        if (!$this->jadwal_progres_mulai && !$this->jadwal_progres_selesai) {
            return null;
        }
        $mulai = $this->jadwal_progres_mulai ? $this->jadwal_progres_mulai->format('d M Y') : '—';
        $selesai = $this->jadwal_progres_selesai ? $this->jadwal_progres_selesai->format('d M Y') : '—';
        return "{$mulai} s.d. {$selesai}";
    }
}