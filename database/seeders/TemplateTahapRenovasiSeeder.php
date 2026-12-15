<?php

namespace Database\Seeders;

use App\Models\TemplateTahapRenovasi;
use Illuminate\Database\Seeder;

class TemplateTahapRenovasiSeeder extends Seeder
{
    public function run(): void
    {
        foreach (self::defaultTemplates() as $item) {
            TemplateTahapRenovasi::updateOrCreate(
                ['kode' => $item['kode']],
                $item
            );
        }
    }

    /**
     * 9 tahapan standar renovasi RTLH (Persiapan + 7 Komponen Survei RTLH + Finishing).
     * Estimasi hari dapat diubah langsung oleh Admin pada menu "Kelola Data Bantuan".
     */
    public static function defaultTemplates(): array
    {
        return [
            [
                'kode'          => 'persiapan',
                'nama_tahap'    => 'Persiapan',
                'komponen_kode' => null,
                'estimasi_hari' => 3,
                'urutan'        => 1,
                'is_wajib'      => true,
                'is_aktif'      => true,
                'deskripsi'     => 'Persiapan lokasi, pembersihan area kerja, dan pengadaan material awal renovasi.',
            ],
            [
                'kode'          => 'struktur',
                'nama_tahap'    => 'Perbaikan Struktur Bangunan',
                'komponen_kode' => 'struktur',
                'estimasi_hari' => 10,
                'urutan'        => 2,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Perbaikan fondasi, kolom, balok, dan penguatan keselamatan struktur bangunan.',
            ],
            [
                'kode'          => 'atap',
                'nama_tahap'    => 'Pekerjaan Atap',
                'komponen_kode' => 'atap',
                'estimasi_hari' => 7,
                'urutan'        => 3,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Penggantian rangka penyangga dan penutup atap agar layak serta tidak bocor.',
            ],
            [
                'kode'          => 'dinding',
                'nama_tahap'    => 'Pekerjaan Dinding',
                'komponen_kode' => 'dinding',
                'estimasi_hari' => 8,
                'urutan'        => 4,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Perbaikan, pemasangan, atau plester ulang dinding yang rusak/tidak layak.',
            ],
            [
                'kode'          => 'lantai',
                'nama_tahap'    => 'Pekerjaan Lantai',
                'komponen_kode' => 'lantai',
                'estimasi_hari' => 6,
                'urutan'        => 5,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Pengecoran, plesteran, atau pemasangan keramik/papan lantai yang kokoh.',
            ],
            [
                'kode'          => 'luas_ruang',
                'nama_tahap'    => 'Penyesuaian Luas Ruang & Plafon',
                'komponen_kode' => 'luas_ruang',
                'estimasi_hari' => 7,
                'urutan'        => 6,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Penataan ruang hunian dan ketinggian plafon sesuai standar kecukupan luas.',
            ],
            [
                'kode'          => 'pencahayaan',
                'nama_tahap'    => 'Perbaikan Pencahayaan & Ventilasi',
                'komponen_kode' => 'pencahayaan',
                'estimasi_hari' => 4,
                'urutan'        => 7,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Pemasangan jendela, bouvenlicht, atau genteng kaca untuk sirkulasi udara & cahaya alami.',
            ],
            [
                'kode'          => 'sanitasi',
                'nama_tahap'    => 'Perbaikan Fasilitas Sanitasi',
                'komponen_kode' => 'sanitasi',
                'estimasi_hari' => 6,
                'urutan'        => 8,
                'is_wajib'      => false,
                'is_aktif'      => true,
                'deskripsi'     => 'Pembangunan atau perbaikan kloset leher angsa, MCK, dan tangki septik aman.',
            ],
            [
                'kode'          => 'finishing',
                'nama_tahap'    => 'Finishing',
                'komponen_kode' => null,
                'estimasi_hari' => 4,
                'urutan'        => 9,
                'is_wajib'      => true,
                'is_aktif'      => true,
                'deskripsi'     => 'Pengecatan, perapian akhir, pembersihan lokasi, dan pemeriksaan akhir kelayakan.',
            ],
        ];
    }
}
