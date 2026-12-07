@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
<div x-data="auditLogManager()" x-init="init()" class="space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-gold-600">Keamanan &amp; Kepatuhan</p>
            <h1 class="mt-1 text-3xl font-bold text-slate-900">Audit Log</h1>
            <p class="mt-1 text-sm text-slate-500">Rekam jejak seluruh aktivitas pengguna termasuk deteksi anomali pengisian progres di luar jadwal.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-semibold text-slate-600 bg-slate-100 border border-slate-200 px-3 py-1.5 rounded-full">
            <i data-lucide="lock" class="w-3.5 h-3.5"></i>
            Read-only · Append-only
        </span>
    </div>

    {{-- Banner Peringatan Anomali (SCRUM-193) --}}
    <div x-show="anomaliTotal > 0" x-cloak
         class="rounded-2xl border border-red-200 bg-red-50/90 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-start gap-3">
            <div class="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="alert-triangle" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="text-sm font-bold text-red-900">
                    Terdeteksi <span x-text="anomaliTotal"></span> Aktivitas Anomali (Di Luar Jadwal Estimasi)
                </p>
                <p class="text-xs text-red-700 mt-0.5">
                    Surveyor mengisi progres renovasi di luar rentang jadwal yang ditetapkan. Baris anomali ditandai warna merah di tabel bawah.
                </p>
            </div>
        </div>
        <button type="button"
                @click="filter.anomali = (filter.anomali === '1' ? '' : '1'); loadLogs(1)"
                :class="filter.anomali === '1' ? 'bg-red-700 text-white' : 'bg-white text-red-700 border border-red-300 hover:bg-red-100'"
                class="px-4 py-2 rounded-xl text-xs font-bold transition shadow-xs whitespace-nowrap">
            <span x-text="filter.anomali === '1' ? 'Tampilkan Semua Log' : 'Filter Hanya Anomali'"></span>
        </button>
    </div>

    {{-- Filter Bar --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs p-5">
        <div class="grid grid-cols-1 md:grid-cols-5 gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Aksi</label>
                <select x-model="filter.aksi" @change="loadLogs(1)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2.5 bg-white">
                    <option value="">Semua Aksi</option>
                    <template x-for="a in aksiList" :key="a">
                        <option :value="a" x-text="a"></option>
                    </template>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Status Aktivitas</label>
                <select x-model="filter.anomali" @change="loadLogs(1)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2.5 bg-white">
                    <option value="">Semua Status</option>
                    <option value="1">Anomali · Di luar jadwal</option>
                    <option value="0">Normal</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Dari Tanggal</label>
                <input type="date" x-model="filter.date_from" @change="loadLogs(1)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Sampai Tanggal</label>
                <input type="date" x-model="filter.date_to" @change="loadLogs(1)" class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2.5">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Cari</label>
                <input type="text" x-model="filter.search" @input.debounce.300ms="loadLogs(1)" placeholder="User / IP / keterangan..." class="w-full text-xs border border-slate-200 rounded-xl px-3 py-2.5">
            </div>
        </div>
    </div>

    {{-- Tabel Audit Log --}}
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Riwayat Aktivitas Sistem</h2>
                <p class="text-xs text-slate-500">Total <span x-text="logs.total"></span> catatan terekam</p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <template x-if="loading">
                <p class="p-6 text-slate-500 text-sm text-center">Memuat riwayat audit log...</p>
            </template>

            <table class="w-full text-xs" x-show="!loading">
                <thead class="bg-slate-50 text-slate-500 uppercase tracking-wider text-[10px]">
                    <tr class="text-left border-b border-slate-200">
                        <th class="py-3 px-4">Waktu</th>
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Role</th>
                        <th class="py-3 px-4">Aksi</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4">Keterangan / Entitas</th>
                        <th class="py-3 px-4 text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-if="logs.data.length === 0">
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-400">Tidak ada catatan log yang sesuai filter.</td>
                        </tr>
                    </template>
                    <template x-for="log in logs.data" :key="log.id">
                        <tr :class="log.is_anomali ? 'bg-red-50/80 hover:bg-red-100/70 border-l-4 border-l-red-500' : 'hover:bg-slate-50'">
                            <td class="py-3.5 px-4 font-mono text-[11px] whitespace-nowrap"
                                :class="log.is_anomali ? 'text-red-800 font-semibold' : 'text-slate-500'"
                                x-text="new Date(log.created_at).toLocaleString('id-ID')"></td>
                            <td class="py-3.5 px-4 font-semibold"
                                :class="log.is_anomali ? 'text-red-950' : 'text-slate-800'"
                                x-text="log.user?.nama ?? 'Guest / Sistem'"></td>
                            <td class="py-3.5 px-4 text-slate-500" x-text="log.user?.role?.nama ?? '-'"></td>
                            <td class="py-3.5 px-4">
                                <span :class="log.is_anomali ? 'bg-red-100 text-red-800 border border-red-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200/70'"
                                      class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold"
                                      x-text="log.aksi"></span>
                            </td>
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <template x-if="log.is_anomali">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-extrabold bg-red-600 text-white shadow-2xs">
                                        Anomali · Di luar jadwal
                                    </span>
                                </template>
                                <template x-if="!log.is_anomali">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">
                                        Normal
                                    </span>
                                </template>
                            </td>
                            <td class="py-3.5 px-4 max-w-xs">
                                <template x-if="log.is_anomali && log.data_baru?.keterangan_anomali">
                                    <div class="text-red-800 font-medium leading-snug">
                                        <span x-text="log.data_baru?.kode_registrasi ? (log.data_baru.kode_registrasi + ' — ') : ''"></span>
                                        <span x-text="log.data_baru.keterangan_anomali"></span>
                                    </div>
                                </template>
                                <template x-if="!log.is_anomali || !log.data_baru?.keterangan_anomali">
                                    <span class="text-slate-500" x-text="(log.entitas ?? '-') + (log.entitas_id ? ' #' + log.entitas_id : '')"></span>
                                </template>
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <button @click="showDetail(log)"
                                        :class="log.is_anomali ? 'text-red-700 font-bold hover:underline' : 'text-forest font-semibold hover:underline'"
                                        class="text-xs">
                                    Lihat
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <div class="px-6 py-4 border-t border-slate-100 flex justify-between items-center text-xs" x-show="!loading">
            <span class="text-slate-500">Halaman <span x-text="logs.current_page"></span> dari <span x-text="logs.last_page"></span> (<span x-text="logs.total"></span> total)</span>
            <div class="space-x-2">
                <button @click="prevPage()" :disabled="!logs.prev_page_url" class="px-3.5 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 disabled:opacity-50 rounded-lg font-semibold">Prev</button>
                <button @click="nextPage()" :disabled="!logs.next_page_url" class="px-3.5 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 disabled:opacity-50 rounded-lg font-semibold">Next</button>
            </div>
        </div>
    </div>

    {{-- Modal Detail Audit Log --}}
    <div x-show="showDetailModal" x-cloak class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center z-50 p-4">
        <div @click.away="showDetailModal = false" class="bg-white rounded-2xl shadow-2xl p-6 max-w-2xl w-full max-h-[85vh] overflow-y-auto space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2">
                    <h3 class="text-lg font-bold text-slate-900">Detail Audit Log</h3>
                    <span x-show="selectedLog?.is_anomali" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-600 text-white">
                        Anomali · Di luar jadwal
                    </span>
                </div>
                <button @click="showDetailModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div x-show="selectedLog?.is_anomali" class="rounded-xl bg-red-50 border border-red-200 p-4 text-xs text-red-900 space-y-1">
                <p class="font-bold">Indikasi Aktivitas Tidak Wajar (Pengisian Di Luar Jadwal)</p>
                <p x-text="selectedLog?.data_baru?.keterangan_anomali || 'Aktivitas ini ditandai sebagai anomali.'"></p>
            </div>

            <pre class="bg-slate-50 border border-slate-200 p-4 rounded-xl text-xs overflow-x-auto font-mono text-slate-700" x-text="JSON.stringify(selectedLog, null, 2)"></pre>

            <div class="flex justify-end">
                <button @click="showDetailModal = false" class="px-4 py-2 text-xs font-bold bg-slate-200 hover:bg-slate-300 text-slate-800 rounded-xl">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
function auditLogManager() {
    return {
        logs: { data: [], current_page: 1, last_page: 1, total: 0, prev_page_url: null, next_page_url: null },
        anomaliTotal: 0,
        aksiList: [],
        loading: true,
        showDetailModal: false,
        selectedLog: null,
        filter: {
            aksi: '',
            anomali: new URLSearchParams(window.location.search).get('anomali') || '',
            date_from: '',
            date_to: '',
            search: '',
        },

        async init() {
            await this.loadAksiList();
            await this.loadLogs();
        },

        async loadAksiList() {
            const res = await fetch('/audit/aksi-list', { headers: { 'Accept': 'application/json' }});
            this.aksiList = (await res.json()).data;
        },

        async loadLogs(page = 1) {
            this.loading = true;
            const params = new URLSearchParams({ page, per_page: 15 });
            Object.entries(this.filter).forEach(([k, v]) => {
                if (v !== '' && v !== null && v !== undefined) {
                    params.set(k, v);
                }
            });
            const res = await fetch('/audit?' + params, { headers: { 'Accept': 'application/json' }});
            const data = await res.json();
            this.logs = data;
            this.anomaliTotal = data.anomali_total ?? 0;
            this.loading = false;
        },

        prevPage() { if (this.logs.prev_page_url) this.loadLogs(this.logs.current_page - 1); },
        nextPage() { if (this.logs.next_page_url) this.loadLogs(this.logs.current_page + 1); },

        showDetail(log) {
            this.selectedLog = log;
            this.showDetailModal = true;
        },
    };
}
</script>
@endsection
