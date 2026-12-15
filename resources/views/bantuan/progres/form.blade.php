@extends('layouts.app')

@section('title', $progres ? 'Ubah Progres Renovasi' : 'Tambah Progres Renovasi')

@section('content')
@php
    $jadwalMulai = $rumah->jadwal_progres_mulai?->format('Y-m-d');
    $jadwalSelesai = $rumah->jadwal_progres_selesai?->format('Y-m-d');
    $persenTerakhir = $bantuan->progresTerakhir();
    $tahapanDinamis = $jadwalTahapan['items'] ?? [];
    $opsiTahapList = $opsiTahapCombobox ?? collect($tahapanDinamis)->pluck('nama_tahap')->all();
    $currentTahapRaw = old('tahap_pekerjaan', $progres?->tahap_pekerjaan ?? ($opsiTahapList[0] ?? ''));
    $isCustomTahapInit = $currentTahapRaw === '__lainnya__'
        || ($currentTahapRaw !== '' && !in_array($currentTahapRaw, $opsiTahapList, true));
    $selectedTahapDropdown = $isCustomTahapInit ? '__lainnya__' : $currentTahapRaw;
    $customTahapValue = $currentTahapRaw === '__lainnya__'
        ? old('tahap_pekerjaan_custom', '')
        : ($isCustomTahapInit ? $currentTahapRaw : '');
    $tanggalBantuanStr = $bantuan->tanggal_bantuan instanceof \Carbon\CarbonInterface
        ? $bantuan->tanggal_bantuan->format('Y-m-d')
        : ($bantuan->tanggal_bantuan ? substr((string) $bantuan->tanggal_bantuan, 0, 10) : null);
    $riwayatProgresJs = $bantuan->progres->map(fn ($item) => [
        'id'              => (int) $item->id,
        'persentase'      => (int) $item->persentase,
        'tanggal_progres' => substr((string) $item->tanggal_progres, 0, 10),
    ])->values()->all();
    $editProgresId = $progres?->id;
    $serverErrorMessage = $errors->first();
@endphp
<div x-data="{
        jadwalMulai: @js($jadwalMulai),
        jadwalSelesai: @js($jadwalSelesai),
        tanggalBantuan: @js($tanggalBantuanStr),
        riwayatProgres: @js($riwayatProgresJs),
        editProgresId: @js($editProgresId),
        tahapSelect: @js($selectedTahapDropdown),
        tahapCustom: @js($customTahapValue),
        modalGagalOpen: {{ $errors->any() ? 'true' : 'false' }},
        modalGagalJudul: 'Gagal Menyimpan Progres',
        modalGagalPesan: @js($serverErrorMessage ?: ''),
        confirmOutOfSchedule: false,
        alasanLuarJadwal: '',
        pendingForm: null,
        tampilkanGagal(judul, pesan) {
            this.modalGagalJudul = judul;
            this.modalGagalPesan = pesan;
            this.modalGagalOpen = true;
        },
        cekJadwalDanSubmit(event) {
            const form = event.target;
            if (form.dataset.confirmedOutOfSchedule === '1') {
                return true;
            }
            const tgl = form.querySelector('[name=tanggal_progres]')?.value || '';
            const persen = parseInt(form.querySelector('[name=persentase]')?.value ?? '', 10);

            if (isNaN(persen) || persen < 0 || persen > 100) {
                event.preventDefault();
                this.tampilkanGagal('Persentase Progres Tidak Valid', 'Masukkan nilai persentase progres antara 0% sampai 100%.');
                return;
            }

            if (this.tanggalBantuan && tgl && tgl < this.tanggalBantuan) {
                event.preventDefault();
                this.tampilkanGagal(
                    'Tanggal Progres Tidak Valid',
                    `Tanggal progres (${tgl}) tidak boleh lebih awal dari tanggal penyaluran bantuan (${this.tanggalBantuan}).`
                );
                return;
            }

            const lain = (this.riwayatProgres || []).filter(item => this.editProgresId === null || Number(item.id) !== Number(this.editProgresId));
            let batasBawah = null;
            let batasAtas = null;

            lain.forEach(item => {
                if (item.tanggal_progres <= tgl) {
                    if (batasBawah === null || item.persentase > batasBawah) batasBawah = item.persentase;
                } else {
                    if (batasAtas === null || item.persentase < batasAtas) batasAtas = item.persentase;
                }
            });

            if (batasBawah !== null && persen < batasBawah) {
                event.preventDefault();
                this.tampilkanGagal(
                    'Progres Tidak Boleh Mundur',
                    `Persentase progres yang Anda masukkan (${persen}%) lebih rendah dari progres sebelumnya (${batasBawah}%). Sesuai aturan bisnis RumahAsa, progres renovasi tidak boleh menurun dan minimal harus ${batasBawah}%.`
                );
                return;
            }

            if (batasAtas !== null && persen > batasAtas) {
                event.preventDefault();
                this.tampilkanGagal(
                    'Persentase Melebihi Progres Berikutnya',
                    `Persentase progres (${persen}%) pada tanggal ${tgl} tidak boleh melebihi progres yang sudah tercatat pada tanggal sesudahnya (${batasAtas}%).`
                );
                return;
            }

            let alasan = '';

            if (tgl && this.jadwalMulai && tgl < this.jadwalMulai) {
                alasan = `Tanggal progres (${tgl}) lebih awal dari jadwal mulai estimasi (${this.jadwalMulai}).`;
            } else if (tgl && this.jadwalSelesai && tgl > this.jadwalSelesai) {
                alasan = `Tanggal progres (${tgl}) melewati batas jadwal selesai estimasi (${this.jadwalSelesai}).`;
            }

            if (alasan) {
                event.preventDefault();
                this.alasanLuarJadwal = alasan;
                this.pendingForm = form;
                this.confirmOutOfSchedule = true;
            }
        },
        lanjutkanSubmit() {
            if (this.pendingForm) {
                this.pendingForm.dataset.confirmedOutOfSchedule = '1';
                this.confirmOutOfSchedule = false;
                this.pendingForm.submit();
            }
        }
     }"
     @keydown.escape.window="confirmOutOfSchedule = false; modalGagalOpen = false"
     class="max-w-3xl mx-auto space-y-6">
    {{-- Navigasi Kembali --}}
    <div class="flex items-center justify-between">
        <a href="{{ route('bantuan.progres.index', $rumah) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-forest hover:text-forest-dark transition">
            <i data-lucide="arrow-left" class="w-4 h-4"></i>
            Kembali ke Progres Renovasi
        </a>
    </div>

    {{-- Form Tambah / Ubah Progres (Mockup Page 11) --}}
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm overflow-hidden">
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/40">
            <div>
                <span class="text-[11px] font-bold text-forest uppercase tracking-wider block">PEMBARUAN LAPANGAN</span>
                <h2 class="text-xl font-bold text-slate-900 mt-0.5">
                    {{ $progres ? 'Ubah Progres Renovasi' : 'Tambah Progres Renovasi' }}
                </h2>
                <p class="text-xs text-slate-500 mt-0.5 font-mono">
                    {{ $rumah->nama_kepala_keluarga }} &middot; {{ $rumah->kode_registrasi }}
                </p>
            </div>
            <a href="{{ route('bantuan.progres.index', $rumah) }}" class="text-slate-400 hover:text-slate-600 transition p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </a>
        </div>

        @if ($errors->any())
            <div class="m-6 p-4 rounded-xl bg-red-50 border border-red-200 text-xs text-red-700 space-y-1">
                <p class="font-bold flex items-center gap-1.5"><i data-lucide="alert-circle" class="w-4 h-4"></i> Mohon periksa kembali input Anda:</p>
                <ul class="list-disc list-inside space-y-0.5 pl-2">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($rumah->jadwalProgresLabel())
            <div class="mx-6 mt-5 p-3.5 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
                <i data-lucide="calendar-clock" class="w-4 h-4 text-amber-700 flex-shrink-0 mt-0.5"></i>
                <div>
                    <p class="font-bold">Jadwal Estimasi Progres: {{ $rumah->jadwalProgresLabel() }}</p>
                    @if ($rumah->target_progres_tahap)
                        <p class="text-amber-800 mt-0.5">
                            Target Tahap: <strong>{{ $rumah->target_progres_tahap }}</strong>
                        </p>
                    @endif
                </div>
            </div>
        @endif

        <form method="POST"
              action="{{ $progres ? route('bantuan.progres.update', [$rumah, $progres]) : route('bantuan.progres.store', $rumah) }}"
              enctype="multipart/form-data"
              @submit="cekJadwalDanSubmit($event)"
              class="p-6 space-y-5">
            @csrf
            @if ($progres)
                @method('PUT')
            @endif

            {{-- Tahap Pekerjaan (Combobox Template Dinamis + Opsi Lainnya) --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Tahap pekerjaan <span class="text-red-500">*</span>
                </label>
                <div class="space-y-2">
                    <select name="tahap_pekerjaan"
                            x-model="tahapSelect"
                            required
                            class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest text-slate-700 shadow-sm cursor-pointer">
                        <option value="">Pilih tahap renovasi dari template</option>
                        @foreach ($tahapanDinamis as $t)
                            <option value="{{ $t['nama_tahap'] }}">
                                {{ $t['nama_tahap'] }} ({{ $t['estimasi_hari'] }} hari{{ !empty($t['tanggal_mulai_label']) ? ' · ' . $t['tanggal_mulai_label'] . '–' . $t['tanggal_selesai_label'] : '' }})
                            </option>
                        @endforeach
                        <option value="__lainnya__">Lainnya (Isi kustom...)</option>
                    </select>
                    <div x-show="tahapSelect === '__lainnya__'" x-cloak>
                        <input type="text"
                               name="tahap_pekerjaan_custom"
                               x-model="tahapCustom"
                               :required="tahapSelect === '__lainnya__'"
                               maxlength="150"
                               placeholder="Tuliskan nama tahap pekerjaan kustom di lapangan..."
                               class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest text-slate-700 shadow-sm">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                {{-- Persentase Progres --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Persentase progres <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="number" name="persentase" value="{{ old('persentase', $progres?->persentase) }}"
                               min="0" max="100" required placeholder="0"
                               class="w-full pl-3.5 pr-10 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest text-slate-700 shadow-sm">
                        <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">%</span>
                    </div>
                    <p class="text-[11px] text-slate-400 mt-1">Masukkan progres aktual antara 0-100% (tidak boleh lebih rendah dari riwayat sebelumnya).</p>
                </div>

                {{-- Tanggal Pembaruan --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Tanggal pembaruan <span class="text-red-500">*</span>
                    </label>
                    <input type="date" name="tanggal_progres"
                           value="{{ old('tanggal_progres', $progres?->tanggal_progres ?? now()->format('Y-m-d')) }}" required
                           class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest text-slate-700 shadow-sm">
                </div>
            </div>

            {{-- Catatan Perkembangan --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Catatan perkembangan
                </label>
                <textarea name="catatan" rows="3" maxlength="1000"
                          placeholder="Jelaskan pekerjaan yang telah dilakukan, kondisi material, dan rencana berikutnya..."
                          class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-xl focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest text-slate-700 shadow-sm">{{ old('catatan', $progres?->catatan) }}</textarea>
            </div>

            {{-- Upload Foto Dokumentasi (Mockup Page 11 & SCRUM-128) --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Foto dokumentasi
                </label>
                <div class="border-2 border-dashed border-slate-200 rounded-2xl p-6 text-center hover:border-forest/40 transition bg-slate-50/50">
                    <div class="w-10 h-10 rounded-full bg-forest/10 text-forest flex items-center justify-center mx-auto mb-2">
                        <i data-lucide="image-plus" class="w-5 h-5"></i>
                    </div>
                    <label for="foto-input" class="cursor-pointer text-xs font-semibold text-forest hover:underline">
                        Pilih atau ambil foto
                    </label>
                    <p class="text-[11px] text-slate-400 mt-1">JPG, PNG, atau WEBP &middot; Maksimal 5 MB per foto</p>
                    <input id="foto-input" type="file" name="foto[]" multiple accept="image/*" class="mt-3 block w-full text-xs text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-forest/10 file:text-forest hover:file:bg-forest/20">
                </div>

                {{-- Tampilkan foto yang sudah tersimpan jika sedang mode edit --}}
                @if ($progres && $progres->fotos->isNotEmpty())
                    <div class="mt-4">
                        <span class="text-xs font-medium text-slate-500 block mb-2">Foto Dokumentasi Tersimpan:</span>
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                            @foreach ($progres->fotos as $f)
                                <div class="relative rounded-xl overflow-hidden border border-slate-200 aspect-video bg-slate-100 shadow-sm group">
                                    <img src="{{ route('bantuan.progres.foto', $f) }}" alt="Foto progres" class="w-full h-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            {{-- Tombol Aksi --}}
            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('bantuan.progres.index', $rumah) }}" class="px-5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold rounded-xl shadow-sm transition">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2.5 bg-forest hover:bg-forest-light text-white text-xs font-semibold rounded-xl shadow-sm transition inline-flex items-center gap-2">
                    <i data-lucide="check" class="w-4 h-4"></i>
                    Simpan Progres
                </button>
            </div>
        </form>
    </div>

    {{-- Modal Konfirmasi Pengisian Progres Di Luar Jadwal (SCRUM-191) --}}
    <div x-show="confirmOutOfSchedule" x-cloak x-transition.opacity.duration.150ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div @click.away="confirmOutOfSchedule = false"
             class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-red-200 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="alert-triangle" class="w-5 h-5"></i>
                </div>
                <div>
                    <h3 class="text-base font-extrabold text-slate-900">Konfirmasi Pengisian Di Luar Jadwal</h3>
                    <p class="text-xs text-slate-700 mt-1 leading-relaxed font-medium">
                        Pengisian progres dilakukan di luar jadwal estimasi yang telah ditentukan, Anda yakin?
                    </p>
                </div>
            </div>
            <div class="rounded-xl bg-red-50 border border-red-200 px-3.5 py-2.5 text-xs text-red-800 space-y-1">
                <p x-text="alasanLuarJadwal"></p>
                <p class="text-[11px] text-red-700">Jika dilanjutkan, aktivitas ini akan tercatat dengan indikator anomali pada Audit Log Admin.</p>
            </div>
            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" @click="confirmOutOfSchedule = false"
                        class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                    Batal
                </button>
                <button type="button" @click="lanjutkanSubmit()"
                        class="px-5 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold shadow-sm transition">
                    Ya, Lanjutkan
                </button>
            </div>
        </div>
    </div>

    {{-- Modal Pop-Up Gagal Validasi Progres Mundur / Aturan Bisnis --}}
    <div x-show="modalGagalOpen" x-cloak x-transition.opacity.duration.150ms
         class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4">
        <div @click.away="modalGagalOpen = false"
             class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-rose-200 space-y-4">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                    <i data-lucide="x-circle" class="w-5 h-5"></i>
                </div>
                <div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $rumah->badgeStatusClass($rumah->status) }} mb-1">
                        {{ $rumah->status }} &middot; Progres Terakhir {{ $persenTerakhir }}%
                    </span>
                    <h3 class="text-base font-extrabold text-slate-900" x-text="modalGagalJudul"></h3>
                </div>
            </div>
            <div class="rounded-xl bg-rose-50 border border-rose-200 px-3.5 py-3 text-xs text-rose-800 leading-relaxed font-medium"
                 x-text="modalGagalPesan"></div>
            <div class="flex items-center justify-end pt-1">
                <button type="button" @click="modalGagalOpen = false"
                        class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-sm transition">
                    Mengerti &amp; Perbaiki
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
