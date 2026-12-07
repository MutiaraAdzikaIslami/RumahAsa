@extends('layouts.app')

@section('title', 'Edit Data Rumah')

@section('content')
<div x-data="rumahForm()" class="space-y-4 max-w-3xl">
    <h1 class="text-2xl font-bold text-slate-900">Edit Data Rumah</h1>

    @if ($errors->any())
        <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-sm text-red-700">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <form method="POST" action="{{ route('rumah.update', $rumah) }}" class="bg-white rounded-lg shadow p-6 space-y-6">
        @csrf
        @method('PUT')

        <div>
            <h2 class="text-lg font-semibold text-slate-900 mb-3 pb-2 border-b">Data Warga</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kepala Keluarga</label>
                    <input type="text" name="nama_kepala_keluarga" value="{{ old('nama_kepala_keluarga', $rumah->nama_kepala_keluarga) }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">NIK</label>
                    <input type="text" name="nik" value="{{ old('nik', $nikPlain) }}" maxlength="16" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono" x-model="nik" @input="nik = nik.replace(/[^0-9]/g, '')">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">No. Kartu Keluarga</label>
                    <input type="text" name="no_kk" value="{{ old('no_kk', $noKkPlain) }}" maxlength="16" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono" x-model="noKk" @input="noKk = noKk.replace(/[^0-9]/g, '')">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Anggota</label>
                    <input type="number" name="jumlah_anggota" value="{{ old('jumlah_anggota', $rumah->jumlah_anggota) }}" min="1" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Pekerjaan</label>
                    <input type="text" name="pekerjaan" value="{{ old('pekerjaan', $rumah->pekerjaan) }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Penghasilan (Rp/bulan)</label>
                    <x-nominal-input
                        name="penghasilan"
                        :value="old('penghasilan', $rumah->penghasilan)"
                        placeholder="Mis. 1.500.000 atau 1.500.000,50"
                        variant="floating"
                        input-class="w-full pl-10 pr-3 py-2 border border-slate-300 rounded-lg text-sm font-mono"
                    />
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Status Kepemilikan</label>
                    <select name="status_kepemilikan" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                        <option value="">Pilih...</option>
                        <option value="milik_sendiri" {{ old('status_kepemilikan', $rumah->status_kepemilikan) == 'milik_sendiri' ? 'selected' : '' }}>Milik Sendiri</option>
                        <option value="sewa" {{ old('status_kepemilikan', $rumah->status_kepemilikan) == 'sewa' ? 'selected' : '' }}>Sewa</option>
                        <option value="menumpang" {{ old('status_kepemilikan', $rumah->status_kepemilikan) == 'menumpang' ? 'selected' : '' }}>Menumpang</option>
                        <option value="lainnya" {{ old('status_kepemilikan', $rumah->status_kepemilikan) == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Luas Rumah (m²)</label>
                    <input type="number" name="luas_rumah" value="{{ old('luas_rumah', $rumah->luas_rumah) }}" step="0.01" min="0" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
            </div>
        </div>

        @php
            $initRtText = '';
            $initRwText = '';
            $initKelId = null;
            $initKecId = null;
            $initKabId = null;

            if ($selectedWilayah) {
                $curr = $selectedWilayah;
                $chain = [];
                while ($curr) {
                    $chain[$curr->tingkat] = $curr;
                    $curr = $curr->parent;
                }
                $initRtText = isset($chain['rt']) ? preg_replace('/^RT\s*/i', '', $chain['rt']->nama) : '';
                $initRwText = isset($chain['rw']) ? preg_replace('/^RW\s*/i', '', $chain['rw']->nama) : '';
                $initKelId = $chain['kelurahan']->id ?? ($selectedWilayah->tingkat === 'kelurahan' ? $selectedWilayah->id : null);
                $initKecId = $chain['kecamatan']->id ?? ($selectedWilayah->tingkat === 'kecamatan' ? $selectedWilayah->id : null);
                $initKabId = $chain['kabupaten']->id ?? null;
            }
        @endphp

        <div>
            <h2 class="text-lg font-semibold text-slate-900 mb-3 pb-2 border-b">Data Rumah</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Cascading Wilayah: Kabupaten/Kota -> Kecamatan -> Kelurahan -> RW & RT --}}
                <div class="md:col-span-2 space-y-4 rounded-xl border border-slate-200 bg-slate-50/50 p-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Lokasi &amp; Wilayah Administratif <span class="text-red-500">*</span></p>
                        <p class="text-xs text-slate-500">Pilih wilayah berjenjang sesuai data Kemendagri (Kabupaten &rarr; Kecamatan &rarr; Kelurahan), lalu isi nomor RW dan RT.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        {{-- Kabupaten / Kota --}}
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kabupaten/Kota <span class="text-red-500">*</span></label>
                            <select id="kabupatenSelect" name="kabupaten_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-forest focus:outline-none">
                                <option value="">Pilih Kabupaten/Kota...</option>
                                @foreach ($kabupatenList as $kab)
                                    <option value="{{ $kab->id }}" {{ old('kabupaten_id', $initKabId) == $kab->id ? 'selected' : '' }}>{{ $kab->nama }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Kecamatan --}}
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kecamatan <span class="text-red-500">*</span></label>
                            <select id="kecamatanSelect" name="kecamatan_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-forest focus:outline-none disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">{{ $initKecId ? 'Pilih Kecamatan...' : 'Pilih kabupaten dulu' }}</option>
                                @if (!empty($kecamatanDirect))
                                    @foreach ($kecamatanDirect as $kec)
                                        <option value="{{ $kec->id }}" {{ old('kecamatan_id', $initKecId) == $kec->id ? 'selected' : '' }}>{{ $kec->nama }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>

                        {{-- Kelurahan / Desa --}}
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">Kelurahan/Desa <span class="text-red-500">*</span></label>
                            <select id="kelurahanSelect" name="kelurahan_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white focus:ring-2 focus:ring-forest focus:outline-none disabled:bg-slate-100 disabled:text-slate-400">
                                <option value="">{{ $initKelId ? 'Pilih Kelurahan...' : 'Pilih kecamatan dulu' }}</option>
                            </select>
                        </div>
                    </div>

                    {{-- RW & RT Manual Input --}}
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-2 border-t border-slate-200">
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">RW <span class="text-red-500">*</span></label>
                            <input type="text" name="rw_text" id="rwTextInput" value="{{ old('rw_text', $initRwText) }}" maxlength="10" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white placeholder-slate-400 focus:ring-2 focus:ring-forest focus:outline-none" placeholder="cth: 005 atau 05">
                            <p class="text-[11px] text-slate-400 mt-0.5">Nomor Rukun Warga</p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-700 mb-1">RT <span class="text-red-500">*</span></label>
                            <input type="text" name="rt_text" id="rtTextInput" value="{{ old('rt_text', $initRtText) }}" maxlength="10" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white placeholder-slate-400 focus:ring-2 focus:ring-forest focus:outline-none" placeholder="cth: 003 atau 01">
                            <p class="text-[11px] text-slate-400 mt-0.5">Nomor Rukun Tetangga</p>
                        </div>
                    </div>

                    {{-- Hidden input fallback jika wilayah_id diset langsung --}}
                    <input type="hidden" name="wilayah_id" id="wilayahIdFallback" value="{{ old('wilayah_id', $rumah->wilayah_id) }}">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                    <textarea name="alamat" rows="2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">{{ old('alamat', $rumah->alamat) }}</textarea>
                </div>
            </div>
        </div>

        {{-- Penugasan Surveyor --}}
        <div>
            <h2 class="text-lg font-semibold text-slate-900 mb-3 pb-2 border-b">Penugasan Surveyor</h2>
            <div class="grid grid-cols-1 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Surveyor yang Bertugas <span class="text-red-500">*</span></label>
                    <select id="surveyorSelect" name="surveyor_id" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white disabled:bg-slate-100 disabled:text-slate-400">
                        <option value="">Pilih Surveyor...</option>
                        @foreach ($surveyorList as $surveyor)
                            <option value="{{ $surveyor->id }}" {{ old('surveyor_id', $rumah->surveyor_id) == $surveyor->id ? 'selected' : '' }}>{{ $surveyor->nama }} ({{ $surveyor->wilayah?->resolveKabupaten()?->nama ?? $surveyor->wilayah?->nama ?? 'Tanpa Wilayah' }})</option>
                        @endforeach
                    </select>
                    <p id="surveyorHelperText" class="mt-1 text-xs text-slate-500">Daftar surveyor otomatis disesuaikan dengan Kabupaten/Kota lokasi rumah.</p>
                    <div id="surveyorEmptyAlert" class="hidden mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        Belum ada surveyor aktif yang ditugaskan di <span id="surveyorEmptyWilayah" class="font-semibold">wilayah ini</span>.
                        @if (auth()->user()?->isAdmin())
                            <a href="{{ route('users.create') }}" class="underline font-semibold text-amber-900 hover:text-amber-700 ml-1">Tambah Surveyor</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        {{-- Jadwal Estimasi Progres Renovasi (SCRUM-191) --}}
        <div>
            <h2 class="text-lg font-semibold text-slate-900 mb-1 pb-2 border-b">Jadwal Estimasi Progres Renovasi <span class="text-xs font-normal text-slate-400">(Opsional)</span></h2>
            <p class="text-xs text-slate-500 mb-3">Pengisian progres oleh surveyor di luar rentang tanggal ini akan memunculkan konfirmasi dan ditandai merah pada Audit Log Admin.</p>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Mulai Estimasi</label>
                    <input type="date" name="jadwal_progres_mulai" value="{{ old('jadwal_progres_mulai', $rumah->jadwal_progres_mulai?->format('Y-m-d')) }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Selesai Estimasi</label>
                    <input type="date" name="jadwal_progres_selesai" value="{{ old('jadwal_progres_selesai', $rumah->jadwal_progres_selesai?->format('Y-m-d')) }}" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Target Progres (%) <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                    <input type="number" name="target_progres_persentase" value="{{ old('target_progres_persentase', $rumah->target_progres_persentase) }}" min="0" max="100" placeholder="Mis. 100" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Target Tahap <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                    <input type="text" name="target_progres_tahap" value="{{ old('target_progres_tahap', $rumah->target_progres_tahap) }}" maxlength="100" placeholder="Mis. Finishing" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm">
                </div>
            </div>
        </div>

        {{-- Koordinat GPS: Hanya-Lihat (diisi oleh Surveyor saat survei lapangan) --}}
        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
            <div class="flex items-center justify-between gap-2 mb-2">
                <h2 class="text-sm font-semibold text-slate-900">Koordinat GPS (Hanya-Lihat)</h2>
                <span class="px-2 py-0.5 text-[11px] font-medium rounded-full bg-slate-200/80 text-slate-700">Diisi oleh Surveyor</span>
            </div>
            @if ($rumah->latitude && $rumah->longitude)
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
                    <div class="bg-white rounded-lg border border-slate-200 px-3 py-2">
                        <p class="text-[11px] text-slate-500">Latitude</p>
                        <p class="font-mono font-semibold text-slate-800">{{ $rumah->latitude }}</p>
                    </div>
                    <div class="bg-white rounded-lg border border-slate-200 px-3 py-2">
                        <p class="text-[11px] text-slate-500">Longitude</p>
                        <p class="font-mono font-semibold text-slate-800">{{ $rumah->longitude }}</p>
                    </div>
                </div>
            @else
                <p class="text-xs text-slate-500">Belum dilengkapi. Koordinat Latitude &amp; Longitude akan terisi setelah Surveyor memperbarui data pada halaman survei lapangan.</p>
            @endif
        </div>

        <div class="flex justify-between pt-4 border-t">
            <a href="{{ route('rumah.show', $rumah) }}" class="px-4 py-2 text-sm text-slate-600 hover:text-slate-800">Batal</a>
            <button type="submit" name="action" value="draft" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-lg">Simpan Perubahan</button>
        </div>
    </form>
</div>

<script>
function rumahForm() {
    return {
        nik: '{{ old('nik', $nikPlain) }}',
        noKk: '{{ old('no_kk', $noKkPlain) }}',
    };
}

document.addEventListener('DOMContentLoaded', async function () {
    const kabSelect = document.getElementById('kabupatenSelect');
    const kecSelect = document.getElementById('kecamatanSelect');
    const kelSelect = document.getElementById('kelurahanSelect');
    const surveyorSelect = document.getElementById('surveyorSelect');
    const surveyorEmptyAlert = document.getElementById('surveyorEmptyAlert');
    const surveyorEmptyWilayah = document.getElementById('surveyorEmptyWilayah');
    const surveyorHelperText = document.getElementById('surveyorHelperText');

    const initKabId = '{{ old('kabupaten_id', $initKabId) }}';
    const initKecId = '{{ old('kecamatan_id', $initKecId) }}';
    const initKelId = '{{ old('kelurahan_id', $initKelId) }}';
    const initSurveyorId = '{{ old('surveyor_id', $rumah->surveyor_id) }}';

    async function loadSurveyorByWilayah(wilayahId, preferredId = '') {
        if (!surveyorSelect) return;

        if (!wilayahId) {
            surveyorSelect.innerHTML = '<option value="">Pilih Kabupaten/Kota terlebih dahulu...</option>';
            surveyorSelect.disabled = true;
            surveyorEmptyAlert?.classList.add('hidden');
            return;
        }

        surveyorSelect.innerHTML = '<option value="">Memuat surveyor sesuai lokasi...</option>';
        surveyorSelect.disabled = true;
        surveyorEmptyAlert?.classList.add('hidden');

        try {
            const res = await fetch(`/rumah/surveyor-by-wilayah?wilayah_id=${encodeURIComponent(wilayahId)}`);
            if (!res.ok) throw new Error('HTTP ' + res.status);
            const json = await res.json();
            const items = Array.isArray(json.data) ? json.data : [];

            const seen = new Set();
            const uniqueItems = items.filter(item => {
                if (seen.has(item.id)) return false;
                seen.add(item.id);
                return true;
            });

            if (uniqueItems.length === 0) {
                surveyorSelect.innerHTML = '<option value="">Tidak ada surveyor aktif di lokasi ini</option>';
                surveyorSelect.disabled = true;
                if (surveyorEmptyWilayah) {
                    surveyorEmptyWilayah.textContent = json.wilayah_nama || 'Kabupaten/Kota terpilih';
                }
                surveyorEmptyAlert?.classList.remove('hidden');
                return;
            }

            surveyorSelect.innerHTML = '<option value="">Pilih Surveyor...</option>';
            uniqueItems.forEach(item => {
                const opt = document.createElement('option');
                opt.value = item.id;
                opt.textContent = `${item.nama} (${item.wilayah_nama})`;
                if (preferredId && String(item.id) === String(preferredId)) {
                    opt.selected = true;
                }
                surveyorSelect.appendChild(opt);
            });

            if (uniqueItems.length === 1 && !preferredId) {
                surveyorSelect.value = String(uniqueItems[0].id);
            }

            surveyorSelect.disabled = false;
            if (surveyorHelperText && json.wilayah_nama) {
                surveyorHelperText.textContent = `Menampilkan ${uniqueItems.length} surveyor aktif yang bertugas di ${json.wilayah_nama}.`;
            }
        } catch (err) {
            console.error('Gagal memuat surveyor:', err);
            surveyorSelect.innerHTML = '<option value="">Gagal memuat daftar surveyor</option>';
            surveyorSelect.disabled = true;
        }
    }

    async function loadKecamatan(kabId, selectedKecId = '') {
        if (!kabId) {
            kecSelect.innerHTML = '<option value="">Pilih kabupaten dulu</option>';
            kecSelect.disabled = true;
            return;
        }
        try {
            const res = await fetch(`/wilayah/${kabId}/children`);
            if (res.ok) {
                const data = await res.json();
                kecSelect.innerHTML = '<option value="">Pilih Kecamatan...</option>';
                data.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.nama;
                    if (selectedKecId && String(item.id) === String(selectedKecId)) {
                        opt.selected = true;
                    }
                    kecSelect.appendChild(opt);
                });
                kecSelect.disabled = false;
            }
        } catch (err) {
            console.error(err);
        }
    }

    async function loadKelurahan(kecId, selectedKelId = '') {
        if (!kecId) {
            kelSelect.innerHTML = '<option value="">Pilih kecamatan dulu</option>';
            kelSelect.disabled = true;
            return;
        }
        try {
            const res = await fetch(`/wilayah/${kecId}/children`);
            if (res.ok) {
                const data = await res.json();
                kelSelect.innerHTML = '<option value="">Pilih Kelurahan/Desa...</option>';
                data.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.id;
                    opt.textContent = item.nama;
                    if (selectedKelId && String(item.id) === String(selectedKelId)) {
                        opt.selected = true;
                    }
                    kelSelect.appendChild(opt);
                });
                kelSelect.disabled = false;
            }
        } catch (err) {
            console.error(err);
        }
    }

    if (initKabId) {
        await loadKecamatan(initKabId, initKecId);
        await loadSurveyorByWilayah(initKabId, initSurveyorId);
    }
    if (initKecId) {
        await loadKelurahan(initKecId, initKelId);
    }

    if (kabSelect) {
        kabSelect.addEventListener('change', async function () {
            kelSelect.innerHTML = '<option value="">Pilih kecamatan dulu</option>';
            kelSelect.disabled = true;
            await loadKecamatan(this.value);
            await loadSurveyorByWilayah(this.value);
        });
    }

    if (kecSelect) {
        kecSelect.addEventListener('change', async function () {
            await loadKelurahan(this.value);
            if (!kabSelect.value && this.value) {
                await loadSurveyorByWilayah(this.value);
            }
        });
    }
});
</script>
@endsection