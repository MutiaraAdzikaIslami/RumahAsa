@extends('layouts.app')

@section('title', 'Kelola Data Bantuan')

@section('content')
@php
    $kodeBawaan = ['persiapan', 'struktur', 'atap', 'dinding', 'lantai', 'luas_ruang', 'pencahayaan', 'sanitasi', 'finishing'];
@endphp

<div x-data="{ openTambahModal: {{ $errors->any() ? 'true' : 'false' }} }"
     @keydown.escape.window="openTambahModal = false"
     class="space-y-6 ra-page-enter">

    {{-- Header Halaman --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-[11px] font-bold text-amber-600 uppercase tracking-wider mb-1">PENGATURAN ADMINISTRATOR</p>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">Kelola Data Bantuan</h1>
            <p class="text-sm text-slate-500 mt-0.5">
                Atur master template tahapan renovasi dan estimasi durasi hari tiap komponen survei sebagai acuan jadwal otomatis Surveyor.
            </p>
        </div>

        <button type="button"
                @click="openTambahModal = true"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-forest hover:bg-forest-light text-white text-xs font-bold shadow-sm transition cursor-pointer shrink-0">
            <i data-lucide="plus" class="w-4 h-4"></i>
            <span>Tambah Tahap Template</span>
        </button>
    </div>

    {{-- Kartu Ringkasan --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Tahap Template Aktif</span>
                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-forest flex items-center justify-center">
                    <i data-lucide="layers" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 mt-2">{{ $totalTahapAktif }} tahap</p>
            <p class="text-[11px] text-slate-400 mt-1">Persiapan + 7 Komponen RTLH + Finishing</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 p-5 shadow-xs">
            <div class="flex items-center justify-between">
                <span class="text-xs font-semibold text-slate-500">Akumulasi Total Standar</span>
                <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                    <i data-lucide="calendar-clock" class="w-4 h-4"></i>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 mt-2">{{ $totalHariAktif }} hari</p>
            <p class="text-[11px] text-slate-400 mt-1">Batas minimal jika seluruh komponen rusak</p>
        </div>

        <div class="bg-emerald-50/70 rounded-2xl border border-emerald-200/80 p-5 shadow-xs">
            <div class="flex items-start gap-2.5">
                <i data-lucide="info" class="w-4 h-4 text-emerald-700 mt-0.5 shrink-0"></i>
                <div class="text-xs text-emerald-900 leading-relaxed">
                    <p class="font-bold">Penyesuaian Otomatis Hasil Survei</p>
                    <p class="text-emerald-800/90 mt-1">
                        Tahap komponen yang dinilai <strong>Baik / Memadai / Layak</strong> saat survei otomatis tidak ditampilkan di progres Surveyor. Tanggal tiap tahap dihitung otomatis dari <strong>Tanggal Mulai Estimasi</strong>.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Master Template Estimasi Hari --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Master Template Tahapan &amp; Estimasi Hari Renovasi</h2>
                <p class="text-xs text-slate-500 mt-0.5">Ubah langsung jumlah hari estimasi pada tiap tahap lalu klik <strong>Simpan</strong>.</p>
            </div>
            <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-3 py-1 rounded-full self-start sm:self-auto">
                {{ $templates->count() }} template
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3 px-4 w-16">Urutan</th>
                        <th class="py-3 px-4">Nama Tahap &amp; Deskripsi</th>
                        <th class="py-3 px-4">Sumber / Komponen Survei</th>
                        <th class="py-3 px-4 w-36">Estimasi (Hari)</th>
                        <th class="py-3 px-4 w-32">Aturan Muncul</th>
                        <th class="py-3 px-4 w-28">Status</th>
                        <th class="py-3 px-4 text-right w-36">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($templates as $tpl)
                        @php
                            $isCore = in_array($tpl->kode, $kodeBawaan, true);
                            $formId = 'tpl-form-' . $tpl->id;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition {{ !$tpl->is_aktif ? 'opacity-60 bg-slate-50/40' : '' }}">
                            <td class="py-3.5 px-4 align-top">
                                <input form="{{ $formId }}"
                                       type="number"
                                       name="urutan"
                                       min="1"
                                       max="99"
                                       value="{{ $tpl->urutan }}"
                                       class="w-14 px-2 py-1.5 border border-slate-200 rounded-lg text-xs font-semibold text-center bg-white focus:ring-2 focus:ring-forest/20 focus:border-forest">
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <input form="{{ $formId }}"
                                       type="text"
                                       name="nama_tahap"
                                       value="{{ $tpl->nama_tahap }}"
                                       required
                                       maxlength="120"
                                       class="w-full min-w-[200px] px-2.5 py-1.5 border border-slate-200 rounded-lg text-xs font-bold text-slate-900 bg-white focus:ring-2 focus:ring-forest/20 focus:border-forest">
                                <input form="{{ $formId }}"
                                       type="text"
                                       name="deskripsi"
                                       value="{{ $tpl->deskripsi }}"
                                       maxlength="500"
                                       placeholder="Deskripsi singkat pekerjaan..."
                                       class="w-full mt-1.5 px-2.5 py-1 border border-slate-100 rounded-lg text-[11px] text-slate-500 bg-slate-50/70 focus:bg-white focus:border-slate-300 focus:outline-none">
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                @if ($tpl->komponen_kode)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-800 border border-blue-200/70 font-semibold text-[11px]">
                                        <i data-lucide="clipboard-check" class="w-3 h-3"></i>
                                        {{ $komponenMap[$tpl->komponen_kode] ?? $tpl->komponen_kode }}
                                    </span>
                                    <p class="text-[10px] text-slate-400 mt-1">Muncul jika kondisi survei &ne; Baik</p>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200/70 font-semibold text-[11px]">
                                        <i data-lucide="sparkles" class="w-3 h-3"></i>
                                        Tahap Umum
                                    </span>
                                    <p class="text-[10px] text-slate-400 mt-1">Berlaku untuk seluruh renovasi</p>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <div class="flex items-center gap-1.5">
                                    <input form="{{ $formId }}"
                                           type="number"
                                           name="estimasi_hari"
                                           min="1"
                                           max="365"
                                           required
                                           value="{{ $tpl->estimasi_hari }}"
                                           class="w-20 px-2.5 py-1.5 border border-slate-300 rounded-lg text-xs font-extrabold text-slate-900 bg-white focus:ring-2 focus:ring-forest/30 focus:border-forest">
                                    <span class="text-slate-500 font-semibold">hari</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <select form="{{ $formId }}"
                                        name="is_wajib"
                                        class="px-2 py-1.5 border border-slate-200 rounded-lg text-[11px] font-medium bg-white text-slate-700 focus:outline-none focus:border-forest">
                                    <option value="1" {{ $tpl->is_wajib ? 'selected' : '' }}>Selalu Muncul</option>
                                    <option value="0" {{ !$tpl->is_wajib ? 'selected' : '' }}>Sesuai Survei</option>
                                </select>
                            </td>
                            <td class="py-3.5 px-4 align-top">
                                <select form="{{ $formId }}"
                                        name="is_aktif"
                                        class="px-2 py-1.5 border border-slate-200 rounded-lg text-[11px] font-semibold {{ $tpl->is_aktif ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-slate-100 text-slate-500' }}">
                                    <option value="1" {{ $tpl->is_aktif ? 'selected' : '' }}>Aktif</option>
                                    <option value="0" {{ !$tpl->is_aktif ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                            </td>
                            <td class="py-3.5 px-4 align-top text-right whitespace-nowrap">
                                <form id="{{ $formId }}" method="POST" action="{{ route('kelola-bantuan.template.update', $tpl) }}" class="inline">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-forest hover:bg-forest-light text-white text-[11px] font-bold shadow-xs transition cursor-pointer">
                                        <i data-lucide="save" class="w-3 h-3"></i>
                                        <span>Simpan</span>
                                    </button>
                                </form>

                                @if (!$isCore)
                                    <form method="POST" action="{{ route('kelola-bantuan.template.destroy', $tpl) }}" class="inline ml-1"
                                          onsubmit="return confirm('Hapus template tahap ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="inline-flex items-center justify-center p-1.5 rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus template kustom">
                                            <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Ringkasan Kesesuaian Jadwal Rumah Bantuan --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Monitoring Kecukupan Jadwal Estimasi Rumah Bantuan</h2>
                <p class="text-xs text-slate-500 mt-0.5">Membandingkan rentang Jadwal Estimasi Progres Renovasi terhadap akumulasi hari tahapan per rumah.</p>
            </div>
        </div>

        @if ($daftarRumah->isEmpty())
            <div class="p-8 text-center text-xs text-slate-400">
                Belum ada rumah berstatus Penerima Bantuan / Dalam Renovasi / Selesai.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="bg-slate-50/80 border-b border-slate-100 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">Rumah &amp; Surveyor</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Kebutuhan Template</th>
                            <th class="py-3 px-4">Jadwal Estimasi</th>
                            <th class="py-3 px-4">Kesesuaian</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($daftarRumah as $rm)
                            @php
                                $ringkas = $rm->ringkasan_template;
                            @endphp
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3 px-4">
                                    <p class="font-bold text-slate-900">{{ $rm->nama_kepala_keluarga }}</p>
                                    <p class="text-[11px] text-slate-500 font-mono">{{ $rm->kode_registrasi }} &middot; {{ $rm->surveyor?->nama ?? 'Belum ada surveyor' }}</p>
                                </td>
                                <td class="py-3 px-4">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $rm->badgeStatusClass($rm->status) }}">
                                        {{ $rm->status }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-semibold text-slate-700">
                                    {{ $ringkas['jumlah_tahap'] }} tahap &middot; <span class="text-forest font-bold">{{ $ringkas['total_hari'] }} hari</span>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    {{ $rm->jadwalProgresLabel() ?? 'Belum diatur' }}
                                    @if ($ringkas['rentang_hari'] !== null)
                                        <span class="text-[10px] text-slate-400 block">({{ $ringkas['rentang_hari'] }} hari)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4">
                                    @if ($ringkas['rentang_hari'] === null)
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                            Perlu Diatur
                                        </span>
                                    @elseif ($ringkas['cukup'])
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                            Memenuhi
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200">
                                            Kurang {{ $ringkas['total_hari'] - $ringkas['rentang_hari'] }} hari
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <a href="{{ route('rumah.edit', $rm) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg border border-slate-200 hover:bg-slate-100 text-slate-700 font-semibold text-[11px] transition">
                                        <i data-lucide="calendar" class="w-3 h-3"></i>
                                        Atur Jadwal
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Modal Tambah Tahap Template Baru --}}
    <div x-show="openTambahModal"
         x-cloak
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-[1px]">
        <div @click.away="openTambahModal = false"
             class="bg-white rounded-2xl border border-slate-200 shadow-xl w-full max-w-lg overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Tambah Tahap Template Renovasi</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Tambahkan tahapan baru beserta estimasi durasi harinya.</p>
                </div>
                <button type="button" @click="openTambahModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('kelola-bantuan.template.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Tahap <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_tahap" value="{{ old('nama_tahap') }}" required maxlength="120"
                           placeholder="Mis. Pemasangan Instalasi Listrik"
                           class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-forest/30 focus:border-forest">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Durasi (Hari) <span class="text-red-500">*</span></label>
                        <input type="number" name="estimasi_hari" value="{{ old('estimasi_hari', 3) }}" min="1" max="365" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-forest/30 focus:border-forest">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Urutan Tampil <span class="text-red-500">*</span></label>
                        <input type="number" name="urutan" value="{{ old('urutan', $templates->count() + 1) }}" min="1" max="99" required
                               class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-forest/30 focus:border-forest">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Tautkan ke Komponen Survei (Opsional)</label>
                    <select name="komponen_kode" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-forest/30 focus:border-forest">
                        <option value="">Tahap Umum (tidak terikat 1 komponen)</option>
                        @foreach ($komponenList as $komp)
                            <option value="{{ $komp->kode }}" {{ old('komponen_kode') === $komp->kode ? 'selected' : '' }}>
                                {{ $komp->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-6">
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_wajib" value="1" checked class="rounded border-slate-300 text-forest focus:ring-forest">
                        <span>Selalu muncul pada setiap renovasi</span>
                    </label>
                    <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_aktif" value="1" checked class="rounded border-slate-300 text-forest focus:ring-forest">
                        <span>Aktif</span>
                    </label>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi (Opsional)</label>
                    <textarea name="deskripsi" rows="2" maxlength="500"
                              placeholder="Keterangan singkat ruang lingkup pekerjaan tahap ini..."
                              class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-forest/30 focus:border-forest">{{ old('deskripsi') }}</textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="openTambahModal = false"
                            class="px-4 py-2 rounded-lg border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50 cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg bg-forest hover:bg-forest-light text-white text-xs font-bold shadow-xs cursor-pointer">
                        Simpan Template
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
