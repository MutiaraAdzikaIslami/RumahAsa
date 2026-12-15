@extends('layouts.app')

@section('title', 'Detail Rumah')

@section('content')
<div class="space-y-4 max-w-4xl">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold text-slate-900">Detail Rumah</h1>
        <div class="flex items-center gap-2">
            @can('input-rumah')
                @if ($rumah->bisaDiedit())
                    <a href="{{ route('rumah.edit', $rumah) }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg">Edit Rumah</a>
                @endif
            @endcan
            @can('access-verifikator')
                @if ($rumah->status === \App\Models\RumahWarga::STATUS_DIAJUKAN)
                    <a href="{{ route('verifikator.survei.show', $rumah) }}" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-slate-900 text-sm font-bold rounded-lg">Review Survei</a>
                @endif
            @endcan
            @if (in_array($rumah->status, [\App\Models\RumahWarga::STATUS_DALAM_RENOVASI, \App\Models\RumahWarga::STATUS_SELESAI], true))
                <a href="{{ route('bantuan.progres.index', $rumah) }}" class="px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white text-sm font-medium rounded-lg">Progres Renovasi</a>
            @endif
            <a href="{{ route('rumah.index') }}" class="px-4 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 text-sm font-medium rounded-lg">Kembali</a>
        </div>
    </div>

    @if (session('success'))
        <div class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-sm text-emerald-700">{{ session('success') }}</div>
    @endif

    <div class="bg-white rounded-lg shadow p-4">
        @php
            $stAlur = $rumah->statusAlur();
            $color = $rumah->badgeStatusClass($stAlur);
        @endphp
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="font-mono text-sm text-slate-500">{{ $rumah->kode_registrasi }}</span>
                <span class="px-3 py-1 rounded-full text-xs font-semibold {{ $color }}">{{ $stAlur }}</span>
            </div>
            <span class="text-xs text-slate-400">Terakhir diperbarui: {{ $rumah->terakhirDiperbaruiLabel() }}</span>
        </div>
    </div>

    {{-- Data Warga --}}
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">Data Warga</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-slate-500 text-xs">Nama Kepala Keluarga</p>
                <p class="font-medium">{{ $rumah->nama_kepala_keluarga ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">NIK</p>
                <p class="font-mono">
                    @if ($rumah->nik_enc)
                        {{ $rumah->nikUntuk(auth()->user()) }}
                    @else
                        -
                    @endif
                </p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">No. Kartu Keluarga</p>
                <p class="font-mono">
                    @if ($rumah->no_kk_enc)
                        @can('view-audit-log')
                            {{ app(\App\Modules\Core\Services\NikEncryptor::class)->decryptNoKk($rumah->no_kk_enc) }}
                        @else
                            {{ substr(app(\App\Modules\Core\Services\NikEncryptor::class)->decryptNoKk($rumah->no_kk_enc), 0, 4) . '********' . substr(app(\App\Modules\Core\Services\NikEncryptor::class)->decryptNoKk($rumah->no_kk_enc), -4) }}
                        @endcan
                    @else
                        -
                    @endif
                </p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Jumlah Anggota</p>
                <p>{{ $rumah->jumlah_anggota ?? '-' }} orang</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Pekerjaan</p>
                <p>{{ $rumah->pekerjaan ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Penghasilan</p>
                <p>{{ $rumah->penghasilan !== null ? \App\Support\NominalFormatter::format($rumah->penghasilan, true) : '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Status Kepemilikan</p>
                <p>{{ str_replace('_', ' ', ucfirst($rumah->status_kepemilikan)) }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Luas Bangunan</p>
                <p>{{ $rumah->luas_rumah ? $rumah->luas_rumah . ' m²' : '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Luas Tanah</p>
                <p>{{ $rumah->luas_tanah ? $rumah->luas_tanah . ' m²' : '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Tahun Dibangun</p>
                <p>{{ $rumah->tahun_dibangun ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Jumlah Ruang</p>
                <p>{{ $rumah->jumlah_ruang !== null ? $rumah->jumlah_ruang . ' ruang' : '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Jumlah Lantai</p>
                <p>{{ $rumah->jumlah_lantai !== null ? $rumah->jumlah_lantai . ' lantai' : '-' }}</p>
            </div>
        </div>
    </div>

    {{-- Data Lokasi --}}
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">Lokasi</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <p class="text-slate-500 text-xs">Wilayah</p>
                <p class="font-medium">{{ $rumah->wilayah?->namaLengkap() ?? '-' }}</p>
            </div>
            <div>
                <p class="text-slate-500 text-xs">Alamat</p>
                <p>{{ $rumah->alamatLengkap() }}</p>
            </div>
            @if ($rumah->latitude && $rumah->longitude)
                <div>
                    <p class="text-slate-500 text-xs">Latitude <span class="text-[10px] text-emerald-700 font-semibold">(Hanya-Lihat · Surveyor)</span></p>
                    <p class="font-mono font-medium text-slate-900">{{ $rumah->latitude }}</p>
                </div>
                <div>
                    <p class="text-slate-500 text-xs">Longitude <span class="text-[10px] text-emerald-700 font-semibold">(Hanya-Lihat · Surveyor)</span></p>
                    <div class="flex flex-wrap items-center gap-3">
                        <p class="font-mono font-medium text-slate-900">{{ $rumah->longitude }}</p>
                        <a href="https://www.google.com/maps?q={{ $rumah->latitude }},{{ $rumah->longitude }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 hover:underline">
                            Buka di Peta &rarr;
                        </a>
                    </div>
                </div>
            @else
                <div class="md:col-span-2">
                    <p class="text-slate-500 text-xs">Koordinat GPS (Latitude &amp; Longitude)</p>
                    <p class="text-xs text-slate-400 italic mt-0.5">Belum diisi oleh Surveyor. Koordinat akan tampil otomatis (hanya-lihat) setelah Surveyor melengkapinya pada form survei.</p>
                </div>
            @endif
        </div>
    </div>

    {{-- Jadwal Estimasi Progres (SCRUM-191) --}}
    @if ($rumah->jadwalProgresLabel())
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-lg font-semibold text-slate-900 mb-3">Jadwal Estimasi Progres Renovasi</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-slate-500 text-xs">Rentang Waktu Estimasi</p>
                    <p class="font-semibold text-slate-900">{{ $rumah->jadwalProgresLabel() }}</p>
                </div>
                <div>
                    <p class="text-slate-500 text-xs">Target Progres</p>
                    <p class="font-medium">{{ $rumah->target_progres_persentase !== null ? $rumah->target_progres_persentase . '%' : '-' }}</p>
                </div>
                <div>
                    <p class="text-slate-500 text-xs">Target Tahap</p>
                    <p class="font-medium">{{ $rumah->target_progres_tahap ?: '-' }}</p>
                </div>
            </div>
        </div>
    @endif

    {{-- Info Survei --}}
    <div class="bg-white rounded-lg shadow p-6">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-lg font-semibold text-slate-900">Survei Kelayakan</h2>
            {{-- RBAC: Hanya Surveyor yang boleh mengisi survei (bukan Admin!) --}}
            @can('surveyor')
                @if ($rumah->bisaDiedit())
                    <a href="{{ route('survei.create', $rumah) }}" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg">Isi Survei</a>
                @endif
            @endcan
        </div>
        @if ($rumah->survei->isEmpty())
            <p class="text-slate-500 text-sm">Belum ada survei.</p>
        @else
            <p class="text-sm text-slate-600">Survei sudah dibuat. Klik "Isi Survei" untuk melanjutkan pengisian.</p>
        @endif
    </div>

    {{-- Riwayat Status --}}
    <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold text-slate-900 mb-4">Riwayat Status</h2>
        @if ($rumah->riwayatStatus->isEmpty())
            <p class="text-slate-500 text-sm">Belum ada riwayat perubahan status.</p>
        @else
            <ul class="space-y-2">
                @foreach ($rumah->riwayatStatus as $riwayat)
                    <li class="flex items-start gap-3 text-sm">
                        <span class="text-slate-400 text-xs font-mono whitespace-nowrap">{{ $riwayat->created_at->format('d/m/Y H:i') }}</span>
                        <span class="text-slate-600">{{ $riwayat->status_dari }} → <strong>{{ $riwayat->status_ke }}</strong></span>
                        @if ($riwayat->catatan)
                            <span class="text-slate-400 text-xs">({{ $riwayat->catatan }})</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>
@endsection