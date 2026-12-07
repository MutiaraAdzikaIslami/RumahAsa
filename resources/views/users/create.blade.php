@extends('layouts.app')

@php
    $user   = $user ?? null;
    $isEdit = (bool) ($user?->id);
@endphp

@section('title', $isEdit ? 'RumahAsa - Edit User' : 'RumahAsa - Tambah User')
@section('header', $isEdit ? 'Edit User' : 'Tambah User')

@section('content')
<div class="mx-auto max-w-3xl">
    <div class="overflow-hidden rounded-2xl border border-forest-100 bg-white shadow-lg">
        {{-- Header --}}
        <div class="border-b border-forest-100 px-6 py-5">
            <div class="flex items-start justify-between">
                <div>
                    <h2 class="text-xl font-bold text-forest-900">{{ $isEdit ? 'Edit User' : 'Tambah User' }}</h2>
                    <p class="mt-0.5 text-sm text-forest-600">
                        {{ $isEdit ? 'Perbarui data akun, role, dan wilayah tugas pengguna.' : 'Lengkapi data untuk menambahkan user baru ke sistem.' }}
                    </p>
                </div>
                <a href="{{ route('users.index') }}" class="grid h-9 w-9 place-items-center rounded-lg bg-forest-50 text-forest-700 hover:bg-forest-100" title="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </a>
            </div>
        </div>

        {{-- Form --}}
        <form method="POST" action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}" class="px-6 py-5 space-y-6" id="form-user">
            @csrf
            @if ($isEdit) @method('PUT') @endif

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <div class="flex items-center gap-2">
                        <i data-lucide="alert-circle" class="h-4 w-4"></i>
                        <span class="font-semibold">Ada kesalahan input:</span>
                    </div>
                    <ul class="mt-2 list-disc pl-8 text-xs">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- ===== Section: Data Akun ===== --}}
            <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-gold-600">Data Akun</h3>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="nama" class="block text-sm font-semibold text-forest-900">Nama lengkap <span class="text-red-500">*</span></label>
                        <input id="nama" name="nama" type="text" required value="{{ old('nama', $user?->nama ?? '') }}"
                               placeholder="Masukkan nama lengkap"
                               class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 placeholder-forest-400 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                    </div>

                    <div>
                        <label for="username" class="block text-sm font-semibold text-forest-900">Username <span class="text-red-500">*</span></label>
                        <input id="username" name="username" type="text" required
                               value="{{ old('username', $user?->username ?? '') }}"
                               pattern="[A-Za-z0-9._-]+"
                               placeholder="contoh: surveyor01"
                               class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 placeholder-forest-400 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                        <p class="mt-1 text-xs text-forest-500">Hanya huruf, angka, titik, dash, underscore.</p>
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-semibold text-forest-900">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user?->email ?? '') }}"
                               placeholder="nama@rumahasa.id"
                               class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 placeholder-forest-400 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                    </div>

                    <div>
                        <label for="role_id" class="block text-sm font-semibold text-forest-900">Role <span class="text-red-500">*</span></label>
                        <select id="role_id" name="role_id" required
                                class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                            <option value="" data-kode="">Pilih role</option>
                            @foreach ($roles as $r)
                                <option value="{{ $r['id'] }}" data-kode="{{ $r['kode'] }}" @selected(old('role_id', $user?->role_id) == $r['id'])>{{ $r['nama'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="is_aktif" class="block text-sm font-semibold text-forest-900">Status akun</label>
                        <select id="is_aktif" name="is_aktif"
                                class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                            <option value="1" @selected(old('is_aktif', $user?->is_aktif ?? true))>Aktif</option>
                            <option value="0" @selected(old('is_aktif') === '0' || ($user && !$user->is_aktif))>Nonaktif</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- ===== Section: Wilayah Tugas (Level Kabupaten/Kota — SCRUM-178) ===== --}}
            <div class="border-t border-forest-100 pt-5" id="section-wilayah">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gold-600">Wilayah Tugas (Kabupaten/Kota)</h3>
                    <span id="wilayah-badge" class="rounded-full bg-forest-50 px-2.5 py-0.5 text-[11px] font-medium text-forest-700">Pilih role Surveyor untuk mengaktifkan</span>
                </div>
                <p class="mt-1 text-xs text-forest-500">
                    Wajib diisi khusus untuk role <strong>Surveyor</strong> pada cakupan <strong>Kabupaten/Kota</strong> (mencakup seluruh Kecamatan, Kelurahan/Desa, RW, dan RT di dalamnya). Role Admin, Verifikator, dan Pimpinan memiliki akses semua wilayah.
                </p>

                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label for="kabupaten_search" class="block text-sm font-semibold text-forest-900">Cari Kabupaten/Kota</label>
                        <input id="kabupaten_search" type="text" placeholder="Ketik nama kabupaten/kota (mis. Surabaya, Sumenep)..."
                               class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 placeholder-forest-400 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                    </div>

                    <div>
                        <label for="wilayah_id" class="block text-sm font-semibold text-forest-900">Kabupaten/Kota Penugasan <span class="text-red-500">*</span></label>
                        <select id="wilayah_id" name="wilayah_id"
                                class="mt-1.5 block w-full rounded-xl border border-forest-100 bg-white px-3.5 py-2.5 text-sm text-forest-900 focus:border-forest-500 focus:outline-none focus:ring-2 focus:ring-forest-500/20">
                            <option value="">Pilih kabupaten/kota</option>
                            @foreach ($kabupatenList as $kab)
                                <option value="{{ $kab->id }}" @selected(($selectedKabupatenId ?? old('wilayah_id')) == $kab->id)>{{ $kab->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            {{-- Info box --}}
            <div class="flex items-start gap-3 rounded-xl bg-cream-50 p-4 border border-forest-100/60">
                <div class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-forest-50">
                    <i data-lucide="info" class="h-4 w-4 text-forest-700"></i>
                </div>
                <div class="text-xs text-forest-700">
                    @if ($isEdit)
                        <p class="font-semibold">Password tidak diubah pada form ini.</p>
                        <p class="mt-0.5 text-forest-500">Untuk reset password, gunakan tombol "Reset Password" di daftar user.</p>
                    @else
                        <p class="font-semibold">Password sementara akan digenerate otomatis.</p>
                        <p class="mt-0.5 text-forest-500">Password akan ditampilkan sekali setelah user dibuat. Sampaikan ke user segera.</p>
                    @endif
                </div>
            </div>

            {{-- Footer tombol --}}
            <div class="flex items-center justify-end gap-3 border-t border-forest-100 pt-5">
                <a href="{{ route('users.index') }}" class="rounded-xl border border-forest-200 bg-white px-5 py-2.5 text-sm font-semibold text-forest-700 hover:bg-cream-50 transition">Batal</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-xl bg-forest-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-forest-800 transition">
                    <i data-lucide="check" class="h-4 w-4"></i>
                    {{ $isEdit ? 'Simpan' : 'Tambah User' }}
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const roleSelect = document.getElementById('role_id');
    const wilayahSelect = document.getElementById('wilayah_id');
    const kabSearch = document.getElementById('kabupaten_search');
    const wilayahBadge = document.getElementById('wilayah-badge');

    if (!wilayahSelect) return;

    const allKabOptions = Array.from(wilayahSelect.options)
        .filter(opt => opt.value !== '')
        .map(opt => ({ value: opt.value, text: opt.textContent.trim() }));

    function syncWilayahByRole() {
        if (!roleSelect) return;
        const selectedOpt = roleSelect.options[roleSelect.selectedIndex];
        const kode = selectedOpt ? (selectedOpt.dataset.kode || '') : '';
        const isSurveyor = kode === 'surveyor';

        wilayahSelect.disabled = !isSurveyor;
        wilayahSelect.required = isSurveyor;
        if (kabSearch) kabSearch.disabled = !isSurveyor;

        if (!isSurveyor) {
            wilayahSelect.value = '';
            wilayahSelect.classList.add('bg-forest-50', 'text-forest-400', 'cursor-not-allowed');
            wilayahSelect.classList.remove('bg-white', 'text-forest-900');
            if (kabSearch) {
                kabSearch.value = '';
                kabSearch.classList.add('bg-forest-50', 'cursor-not-allowed');
            }
            if (wilayahBadge) {
                wilayahBadge.textContent = kode ? 'Semua wilayah (Non-Surveyor)' : 'Pilih role Surveyor untuk mengaktifkan';
                wilayahBadge.className = 'rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-medium text-slate-600';
            }
        } else {
            wilayahSelect.classList.remove('bg-forest-50', 'text-forest-400', 'cursor-not-allowed');
            wilayahSelect.classList.add('bg-white', 'text-forest-900');
            if (kabSearch) kabSearch.classList.remove('bg-forest-50', 'cursor-not-allowed');
            if (wilayahBadge) {
                wilayahBadge.textContent = 'Wajib: Kabupaten/Kota';
                wilayahBadge.className = 'rounded-full bg-forest-50 px-2.5 py-0.5 text-[11px] font-semibold text-forest-700';
            }
        }
    }

    if (kabSearch) {
        kabSearch.addEventListener('input', function() {
            const q = this.value.trim().toLowerCase();
            const currentVal = wilayahSelect.value;
            wilayahSelect.innerHTML = '<option value="">Pilih kabupaten/kota</option>';

            allKabOptions
                .filter(item => !q || item.text.toLowerCase().includes(q) || String(item.value) === String(currentVal))
                .forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    if (String(item.value) === String(currentVal)) opt.selected = true;
                    wilayahSelect.appendChild(opt);
                });
        });
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', syncWilayahByRole);
        syncWilayahByRole();
    }
})();
</script>
@endpush
@endsection