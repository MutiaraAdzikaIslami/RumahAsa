@extends('layouts.app')

@php
    $user   = $user ?? null;
    $isEdit = (bool) ($user?->id);
    $initialKabId = (string) ($selectedKabupatenId ?? old('wilayah_id') ?? '');
    $kabupatenOptionsJs = $kabupatenList->map(fn ($k) => [
        'id'   => (string) $k->id,
        'nama' => (string) $k->nama,
    ])->values()->all();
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
        <form method="POST"
              action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}"
              class="px-6 py-5 space-y-6"
              id="form-user"
              x-data="userFormWilayah({
                  options: @js($kabupatenOptionsJs),
                  initialId: @js($initialKabId),
                  initialRoleId: @js((string) old('role_id', $user?->role_id ?? '')),
              })"
              x-init="init()"
              @submit="handleSubmit($event)">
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
                                x-ref="roleSelect"
                                @change="syncRole()"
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

            {{-- ===== Section: Wilayah Tugas (1 Combobox Pencarian Terpadu — Master Kemendagri) ===== --}}
            <div class="border-t border-forest-100 pt-5" id="section-wilayah">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-gold-600">Wilayah Tugas (Kabupaten/Kota)</h3>
                    <span :class="isSurveyor ? 'bg-forest-50 text-forest-700 font-semibold' : 'bg-slate-100 text-slate-600 font-medium'"
                          class="rounded-full px-2.5 py-0.5 text-[11px]"
                          x-text="badgeText"></span>
                </div>
                <p class="mt-1 text-xs text-forest-500">
                    Wajib dipilih khusus untuk role <strong>Surveyor</strong> pada tingkat <strong>Kabupaten/Kota</strong> dari daftar master Kemendagri. Role Admin, Verifikator, dan Pimpinan memiliki akses semua wilayah.
                </p>

                <div class="mt-3 relative" @click.away="closeDropdown()">
                    <label for="wilayah_combobox" class="block text-sm font-semibold text-forest-900">
                        Kabupaten/Kota Penugasan <span x-show="isSurveyor" class="text-red-500">*</span>
                    </label>

                    {{-- Hidden input yang benar-benar dikirim ke server (hanya ID valid dari master) --}}
                    <input type="hidden" name="wilayah_id" :value="isSurveyor ? selectedId : ''" :disabled="!isSurveyor">

                    <div class="relative mt-1.5">
                        <input
                            id="wilayah_combobox"
                            type="text"
                            autocomplete="off"
                            :disabled="!isSurveyor"
                            x-model="query"
                            @focus="openDropdown()"
                            @input="onTyping()"
                            @keydown.escape.prevent="closeDropdown()"
                            @keydown.arrow-down.prevent="moveHighlight(1)"
                            @keydown.arrow-up.prevent="moveHighlight(-1)"
                            @keydown.enter.prevent="selectHighlighted()"
                            :placeholder="isSurveyor ? 'Cari dan pilih Kabupaten/Kota dari daftar...' : 'Tidak diperlukan untuk role ini'"
                            :class="!isSurveyor
                                ? 'bg-forest-50 text-forest-400 cursor-not-allowed border-forest-100'
                                : (validationError ? 'bg-white text-forest-900 border-red-400 focus:border-red-500 focus:ring-red-500/20' : 'bg-white text-forest-900 border-forest-100 focus:border-forest-500 focus:ring-forest-500/20')"
                            class="block w-full rounded-xl border py-2.5 pl-3.5 pr-16 text-sm placeholder-forest-400 focus:outline-none focus:ring-2 transition"
                        >
                        <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                            <button type="button"
                                    x-show="isSurveyor && (selectedId || query)"
                                    @click="clearSelection()"
                                    class="p-1 text-slate-400 hover:text-slate-600 rounded-lg"
                                    title="Hapus pilihan">
                                <i data-lucide="x" class="h-4 w-4"></i>
                            </button>
                            <button type="button"
                                    :disabled="!isSurveyor"
                                    @click="toggleDropdown()"
                                    class="p-1 text-slate-400 hover:text-slate-600 disabled:opacity-40 rounded-lg"
                                    title="Buka daftar">
                                <i data-lucide="chevron-down" class="h-4 w-4 transition-transform" :class="open ? 'rotate-180' : ''"></i>
                            </button>
                        </div>
                    </div>

                    {{-- Dropdown daftar master Kabupaten/Kota --}}
                    <div x-show="open && isSurveyor"
                         x-cloak
                         class="absolute z-30 mt-1.5 w-full max-h-60 overflow-y-auto rounded-xl border border-forest-100 bg-white shadow-xl py-1">
                        <template x-if="filteredOptions.length === 0">
                            <div class="px-4 py-3 text-xs text-slate-500">
                                Kabupaten/Kota "<span class="font-semibold text-slate-700" x-text="query"></span>" tidak ditemukan pada data master Kemendagri. Pilih dari daftar yang tersedia.
                            </div>
                        </template>
                        <template x-for="(opt, idx) in filteredOptions" :key="opt.id">
                            <button type="button"
                                    @click="selectOption(opt)"
                                    @mouseenter="highlightedIndex = idx"
                                    :class="[
                                        String(selectedId) === String(opt.id) ? 'bg-emerald-50 text-forest-900 font-semibold' : 'text-slate-700',
                                        highlightedIndex === idx ? 'bg-forest-50' : ''
                                    ]"
                                    class="w-full px-4 py-2.5 text-left text-sm flex items-center justify-between hover:bg-forest-50 transition">
                                <span x-text="opt.nama"></span>
                                <span x-show="String(selectedId) === String(opt.id)" class="text-xs font-bold text-forest-700">Terpilih</span>
                            </button>
                        </template>
                    </div>

                    <p x-show="validationError" x-cloak class="mt-1.5 text-xs font-medium text-red-600" x-text="validationError"></p>
                    <p x-show="isSurveyor && !validationError" class="mt-1 text-xs text-forest-500">
                        Ketik untuk menyaring lalu klik salah satu Kabupaten/Kota dari daftar (tidak dapat menambahkan kota baru di luar data master).
                    </p>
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
function userFormWilayah({ options, initialId }) {
    return {
        options: options || [],
        selectedId: initialId || '',
        selectedNama: '',
        query: '',
        open: false,
        highlightedIndex: 0,
        isSurveyor: false,
        badgeText: 'Pilih role Surveyor untuk mengaktifkan',
        validationError: '',

        init() {
            if (this.selectedId) {
                const found = this.options.find(o => String(o.id) === String(this.selectedId));
                if (found) {
                    this.selectedNama = found.nama;
                    this.query = found.nama;
                }
            }
            this.syncRole();
        },

        get filteredOptions() {
            const q = (this.query || '').trim().toLowerCase();
            // Jika teks persis sama dengan yang sedang terpilih, tampilkan semua opsi agar mudah ganti
            if (!q || (this.selectedNama && q === this.selectedNama.toLowerCase())) {
                return this.options.slice(0, 60);
            }
            return this.options
                .filter(o => o.nama.toLowerCase().includes(q))
                .slice(0, 60);
        },

        syncRole() {
            const select = this.$refs.roleSelect;
            const opt = select ? select.options[select.selectedIndex] : null;
            const kode = opt ? (opt.dataset.kode || '') : '';
            this.isSurveyor = kode === 'surveyor';

            if (!this.isSurveyor) {
                this.open = false;
                this.validationError = '';
                this.badgeText = kode ? 'Semua wilayah (Non-Surveyor)' : 'Pilih role Surveyor untuk mengaktifkan';
            } else {
                this.badgeText = 'Wajib: Kabupaten/Kota';
            }
        },

        openDropdown() {
            if (!this.isSurveyor) return;
            this.open = true;
            this.highlightedIndex = 0;
        },

        toggleDropdown() {
            if (!this.isSurveyor) return;
            this.open = !this.open;
            this.highlightedIndex = 0;
        },

        closeDropdown() {
            this.open = false;
            // Kembalikan teks ke pilihan valid terakhir agar tidak ada teks bebas di luar daftar master
            if (this.selectedId && this.selectedNama) {
                this.query = this.selectedNama;
            } else {
                this.query = '';
            }
        },

        onTyping() {
            if (!this.isSurveyor) return;
            this.open = true;
            this.highlightedIndex = 0;
            this.validationError = '';
            // Begitu mengetik teks berbeda dari pilihan sebelumnya, kosongkan selectedId sampai user memilih dari daftar
            if (this.selectedNama && this.query.trim().toLowerCase() !== this.selectedNama.toLowerCase()) {
                this.selectedId = '';
                this.selectedNama = '';
            }
        },

        selectOption(opt) {
            this.selectedId = String(opt.id);
            this.selectedNama = opt.nama;
            this.query = opt.nama;
            this.open = false;
            this.validationError = '';
        },

        clearSelection() {
            this.selectedId = '';
            this.selectedNama = '';
            this.query = '';
            this.validationError = '';
            this.open = true;
        },

        moveHighlight(delta) {
            if (!this.open) this.open = true;
            const max = this.filteredOptions.length - 1;
            if (max < 0) return;
            this.highlightedIndex = Math.max(0, Math.min(max, this.highlightedIndex + delta));
        },

        selectHighlighted() {
            if (!this.open || this.filteredOptions.length === 0) return;
            const item = this.filteredOptions[this.highlightedIndex];
            if (item) this.selectOption(item);
        },

        handleSubmit(event) {
            if (this.isSurveyor && !this.selectedId) {
                event.preventDefault();
                this.validationError = 'Pilih Kabupaten/Kota penugasan dari daftar master yang tersedia.';
                this.open = true;
            }
        },
    };
}
</script>
@endpush
@endsection
