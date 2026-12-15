@php
    $jadwalMulaiVal = old('jadwal_progres_mulai', isset($rumah) ? $rumah->jadwal_progres_mulai?->format('Y-m-d') : '');
    $jadwalSelesaiVal = old('jadwal_progres_selesai', isset($rumah) ? $rumah->jadwal_progres_selesai?->format('Y-m-d') : '');
    $savedTargetTahap = old('target_progres_tahap', isset($rumah) ? ($rumah->target_progres_tahap ?? '') : '');
    $savedTargetCustom = old('target_progres_tahap_custom', '');

    $opsiTahapList = $templateTahapOpsi ?? [];
    $isCustomInitial = $savedTargetTahap === '__lainnya__'
        || ($savedTargetTahap !== '' && !in_array($savedTargetTahap, $opsiTahapList, true));

    $selectedDropdownVal = $isCustomInitial ? '__lainnya__' : $savedTargetTahap;
    $customInputVal = $savedTargetTahap === '__lainnya__'
        ? $savedTargetCustom
        : ($isCustomInitial ? $savedTargetTahap : '');

    $totalHariMin = (int) ($jadwalRingkasan['total_hari'] ?? 0);
    $tahapItems = $jadwalRingkasan['items'] ?? [];
    $jumlahTahap = count($tahapItems);
    $sumberLabel = !empty($hasHasilSurvei)
        ? 'hasil survei rumah ini (hanya komponen selain Baik)'
        : 'akumulasi template standar aktif Admin';
    $serverJadwalError = $errors->first('jadwal_progres_selesai') ?: $errors->first('jadwal_progres_mulai');
@endphp

<div id="jadwal-estimasi-section"
     x-data="{
        mulai: @js($jadwalMulaiVal),
        selesai: @js($jadwalSelesaiVal),
        targetSelect: @js($selectedDropdownVal),
        targetCustom: @js($customInputVal),
        totalHariMin: {{ $totalHariMin }},
        jumlahTahap: {{ $jumlahTahap }},
        modalJadwalGagal: {{ $serverJadwalError ? 'true' : 'false' }},
        modalJadwalPesan: @js($serverJadwalError ?: ''),
        saranTanggalSelesai: '',
        hitungRentangHari() {
            if (!this.mulai || !this.selesai) return null;
            const d1 = new Date(this.mulai + 'T00:00:00');
            const d2 = new Date(this.selesai + 'T00:00:00');
            if (isNaN(d1.getTime()) || isNaN(d2.getTime())) return null;
            return Math.floor((d2 - d1) / 86400000) + 1;
        },
        tanggalSelesaiMinimalIso() {
            if (!this.mulai || this.totalHariMin <= 0) return '';
            const d = new Date(this.mulai + 'T00:00:00');
            if (isNaN(d.getTime())) return '';
            d.setDate(d.getDate() + (this.totalHariMin - 1));
            const yyyy = d.getFullYear();
            const mm = String(d.getMonth() + 1).padStart(2, '0');
            const dd = String(d.getDate()).padStart(2, '0');
            return `${yyyy}-${mm}-${dd}`;
        },
        formatTanggalIndo(iso) {
            if (!iso) return '-';
            const d = new Date(iso + 'T00:00:00');
            if (isNaN(d.getTime())) return iso;
            return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        },
        terapkanSaranMinimal() {
            const minIso = this.tanggalSelesaiMinimalIso();
            if (minIso) {
                this.selesai = minIso;
            }
            this.modalJadwalGagal = false;
        },
        init() {
            const form = this.$el.closest('form');
            if (!form) return;
            form.addEventListener('submit', (event) => {
                const submitter = event.submitter;
                const isDraftSubmit = submitter && submitter.name === 'action' && submitter.value === 'draft';
                if (isDraftSubmit && (!this.mulai || !this.selesai)) {
                    return;
                }
                if (!this.mulai || !this.selesai) {
                    event.preventDefault();
                    this.saranTanggalSelesai = '';
                    this.modalJadwalPesan = 'Tanggal Mulai Estimasi dan Tanggal Selesai Estimasi wajib diisi agar jadwal progres Surveyor transparan.';
                    this.modalJadwalGagal = true;
                    return;
                }
                const rentang = this.hitungRentangHari();
                if (rentang !== null && rentang <= 0) {
                    event.preventDefault();
                    this.saranTanggalSelesai = this.tanggalSelesaiMinimalIso();
                    this.modalJadwalPesan = 'Tanggal Selesai Estimasi tidak boleh lebih awal dari Tanggal Mulai Estimasi.';
                    this.modalJadwalGagal = true;
                    return;
                }
                if (rentang !== null && this.totalHariMin > 0 && rentang < this.totalHariMin) {
                    event.preventDefault();
                    const minIso = this.tanggalSelesaiMinimalIso();
                    this.saranTanggalSelesai = minIso;
                    this.modalJadwalPesan = `Rentang jadwal estimasi terlalu singkat (${rentang} hari). Akumulasi kebutuhan renovasi untuk ${this.jumlahTahap} tahap memerlukan minimal ${this.totalHariMin} hari (tanggal selesai paling cepat ${this.formatTanggalIndo(minIso)}).`;
                    this.modalJadwalGagal = true;
                }
            });
        }
     }"
     @keydown.escape.window="modalJadwalGagal = false">

    <h2 class="text-lg font-semibold text-slate-900 mb-1 pb-2 border-b">
        Jadwal Estimasi Progres Renovasi <span class="text-red-500">*</span>
    </h2>
    <p class="text-xs text-slate-500 mb-3">
        Tentukan rentang waktu estimasi pengisian progres renovasi (wajib). Jika surveyor mengisi di luar rentang ini, sistem akan meminta konfirmasi dan menandainya sebagai anomali di Audit Log.
    </p>

    {{-- Info Akumulasi Template Tahapan --}}
    @if ($totalHariMin > 0)
        <div class="mb-4 rounded-xl border border-emerald-200/80 bg-emerald-50/70 p-3.5 text-xs text-emerald-950 space-y-2">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <span class="font-bold flex items-center gap-1.5">
                    <i data-lucide="calendar-range" class="w-4 h-4 text-emerald-700"></i>
                    Kebutuhan Minimal Akumulasi Template: {{ $totalHariMin }} hari ({{ $jumlahTahap }} tahap)
                </span>
                <span class="text-[11px] text-emerald-800">Berdasarkan {{ $sumberLabel }}</span>
            </div>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($tahapItems as $ti)
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-white/90 border border-emerald-200/80 text-[11px] font-medium text-slate-700">
                        <span>{{ $ti['nama_tahap'] }}</span>
                        <span class="font-bold text-emerald-800">({{ $ti['estimasi_hari'] }}h)</span>
                    </span>
                @endforeach
            </div>
            <template x-if="mulai">
                <div class="pt-1 border-t border-emerald-200/70 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                    <span>
                        Tanggal selesai minimal dari <strong x-text="formatTanggalIndo(mulai)"></strong>:
                        <strong class="text-emerald-900" x-text="formatTanggalIndo(tanggalSelesaiMinimalIso())"></strong>
                    </span>
                    <template x-if="hitungRentangHari() !== null">
                        <span :class="hitungRentangHari() >= totalHariMin ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-700 border-rose-300'"
                              class="px-2 py-0.5 rounded-full border font-bold"
                              x-text="hitungRentangHari() >= totalHariMin ? `Rentang mencukupi (${hitungRentangHari()} hari)` : `Kurang ${totalHariMin - hitungRentangHari()} hari (baru ${hitungRentangHari()} hari)`">
                        </span>
                    </template>
                </div>
            </template>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">
                Tanggal Mulai Estimasi <span class="text-red-500">*</span>
            </label>
            <input type="date"
                   name="jadwal_progres_mulai"
                   x-model="mulai"
                   required
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-forest/20 focus:border-forest">
        </div>
        <div>
            <label class="block text-sm font-medium text-slate-700 mb-1">
                Tanggal Selesai Estimasi <span class="text-red-500">*</span>
            </label>
            <input type="date"
                   name="jadwal_progres_selesai"
                   x-model="selesai"
                   :min="mulai || null"
                   required
                   class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-2 focus:ring-forest/20 focus:border-forest">
        </div>

        {{-- Target Tahap (Opsional) — Combobox berbasis Template + Opsi Lainnya --}}
        <div class="md:col-span-2">
            <label class="block text-sm font-medium text-slate-700 mb-1">
                Target Tahap <span class="text-xs font-normal text-slate-400">(Opsional)</span>
            </label>
            <select name="target_progres_tahap"
                    x-model="targetSelect"
                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-forest/20 focus:border-forest">
                <option value="">-- Pilih Target Tahap dari Template (Opsional) --</option>
                @foreach ($opsiTahapList as $opsiNama)
                    <option value="{{ $opsiNama }}">{{ $opsiNama }}</option>
                @endforeach
                <option value="__lainnya__">Lainnya (Isi kustom...)</option>
            </select>

            <div x-show="targetSelect === '__lainnya__'" x-cloak class="mt-2">
                <input type="text"
                       name="target_progres_tahap_custom"
                       x-model="targetCustom"
                       maxlength="100"
                       placeholder="Tulis nama target tahap kustom..."
                       class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-forest/20 focus:border-forest">
            </div>
        </div>
    </div>

    {{-- Pop-Up Galat Rentang Jadwal Estimasi Kurang dari Akumulasi Hari Tahapan --}}
    <div x-show="modalJadwalGagal"
         x-cloak
         id="modal-jadwal-estimasi-galat"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-[1px]">
        <div @click.away="modalJadwalGagal = false"
             class="bg-white rounded-2xl border border-rose-200 shadow-2xl w-full max-w-md overflow-hidden">
            <div class="px-6 py-4 bg-rose-50 border-b border-rose-100 flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-extrabold text-rose-900">Jadwal Estimasi Tidak Mencukupi</h3>
                    <p class="text-[11px] text-rose-700">Rentang tanggal kurang dari akumulasi hari renovasi</p>
                </div>
            </div>
            <div class="p-6 space-y-4">
                <p class="text-xs text-slate-700 leading-relaxed" x-text="modalJadwalPesan"></p>
                <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button"
                            @click="modalJadwalGagal = false"
                            class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">
                        Tutup &amp; Perbaiki
                    </button>
                    <button type="button"
                            x-show="saranTanggalSelesai"
                            @click="terapkanSaranMinimal()"
                            class="px-4 py-2 rounded-xl bg-forest hover:bg-forest-light text-white text-xs font-bold shadow-xs cursor-pointer">
                        Sesuaikan ke Tanggal Minimal
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
