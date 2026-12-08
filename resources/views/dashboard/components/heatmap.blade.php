{{-- FR-31 / SCRUM-159: Heatmap Status Rumah Component --}}
@props([
    'role' => 'verifikator',
    'subtitle' => 'Sebaran rumah menurut status: sedang disurvei, sedang renovasi, dan selesai.',
    'wilayahList' => [],
    'wilayahHierarchy' => null,
    'sumberProgramList' => ['APBN', 'APBD'],
    'surveyorWilayah' => null,
])

@php
    $hierarchy = $wilayahHierarchy ?? [
        'provinsi' => [],
        'kabupaten' => [],
        'kecamatan' => [],
        'kelurahan' => [],
        'locked_provinsi_id' => null,
        'locked_kabupaten_id' => null,
        'locked_kecamatan_id' => null,
        'locked_kelurahan_id' => null,
    ];
    $isSurveyorHeatmap = $role === 'surveyor';
@endphp

<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 sm:p-6 mb-8" id="heatmap-component">
    {{-- Header & Filter Periode/Program --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">Heatmap Status Rumah</h2>
            <p class="text-sm text-slate-500 mt-0.5">{{ $subtitle }}</p>
        </div>

        {{-- Filter Triwulan & Sumber Program --}}
        <div class="flex flex-wrap items-center gap-2.5">
            {{-- Filter Triwulan --}}
            <div class="relative">
                <select id="heatmap-filter-triwulan" class="appearance-none bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-lg pl-3 pr-8 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none cursor-pointer">
                    <option value="">Semua Triwulan</option>
                    <option value="1">Triwulan 1</option>
                    <option value="2">Triwulan 2</option>
                    <option value="3">Triwulan 3</option>
                    <option value="4">Triwulan 4</option>
                </select>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            </div>

            {{-- Filter Sumber Program --}}
            <div class="relative">
                <select id="heatmap-filter-sumber-program" class="appearance-none bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium rounded-lg pl-3 pr-8 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none cursor-pointer">
                    <option value="">Semua Sumber Program</option>
                    @foreach ($sumberProgramList as $sp)
                        <option value="{{ $sp }}">{{ $sp }}</option>
                    @endforeach
                </select>
                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
            </div>

            {{-- Reset Filter --}}
            <button type="button" id="heatmap-reset-filter-btn"
                class="hidden items-center gap-1.5 px-3 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-semibold transition cursor-pointer">
                <i data-lucide="rotate-ccw" class="w-3.5 h-3.5"></i>
                <span>Reset Filter</span>
            </button>
        </div>
    </div>

    {{-- SCRUM-198: Filter Wilayah Berjenjang (Provinsi -> Kabupaten/Kota -> Kecamatan -> Kelurahan) --}}
    <div class="bg-slate-50/80 border border-slate-200/80 rounded-xl p-3.5 mb-5">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
            <div class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                <i data-lucide="map" class="w-3.5 h-3.5 text-emerald-700"></i>
                <span>Filter Wilayah Berjenjang</span>
            </div>
            @if ($isSurveyorHeatmap && $surveyorWilayah)
                <span class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 rounded-full">
                    <i data-lucide="lock" class="w-3 h-3"></i>
                    Wilayah Tugas: {{ $surveyorWilayah->nama }}
                </span>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5">
            {{-- 1. Provinsi --}}
            <div>
                <label for="heatmap-filter-provinsi" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Provinsi
                </label>
                <div class="relative">
                    <select id="heatmap-filter-provinsi"
                        @if ($hierarchy['locked_provinsi_id']) disabled @endif
                        class="w-full appearance-none {{ $hierarchy['locked_provinsi_id'] ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-700 cursor-pointer' }} border border-slate-200 text-xs font-medium rounded-lg pl-3 pr-8 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none truncate">
                        <option value="">Semua Provinsi</option>
                    </select>
                    <i data-lucide="{{ $hierarchy['locked_provinsi_id'] ? 'lock' : 'chevron-down' }}" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>
            </div>

            {{-- 2. Kabupaten/Kota --}}
            <div>
                <label for="heatmap-filter-kabupaten" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Kabupaten / Kota
                </label>
                <div class="relative">
                    <select id="heatmap-filter-kabupaten"
                        @if ($hierarchy['locked_kabupaten_id']) disabled @endif
                        class="w-full appearance-none {{ $hierarchy['locked_kabupaten_id'] ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-700 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed' }} border border-slate-200 text-xs font-medium rounded-lg pl-3 pr-8 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none truncate">
                        <option value="">Semua Kabupaten/Kota</option>
                    </select>
                    <i data-lucide="{{ $hierarchy['locked_kabupaten_id'] ? 'lock' : 'chevron-down' }}" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>
            </div>

            {{-- 3. Kecamatan --}}
            <div>
                <label for="heatmap-filter-kecamatan" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Kecamatan
                </label>
                <div class="relative">
                    <select id="heatmap-filter-kecamatan"
                        @if ($hierarchy['locked_kecamatan_id']) disabled @endif
                        class="w-full appearance-none {{ $hierarchy['locked_kecamatan_id'] ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-700 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed' }} border border-slate-200 text-xs font-medium rounded-lg pl-3 pr-8 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none truncate">
                        <option value="">Semua Kecamatan</option>
                    </select>
                    <i data-lucide="{{ $hierarchy['locked_kecamatan_id'] ? 'lock' : 'chevron-down' }}" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>
            </div>

            {{-- 4. Kelurahan/Desa --}}
            <div>
                <label for="heatmap-filter-kelurahan" class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">
                    Kelurahan / Desa
                </label>
                <div class="relative">
                    <select id="heatmap-filter-kelurahan"
                        @if ($hierarchy['locked_kelurahan_id']) disabled @endif
                        class="w-full appearance-none {{ $hierarchy['locked_kelurahan_id'] ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-700 cursor-pointer disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed' }} border border-slate-200 text-xs font-medium rounded-lg pl-3 pr-8 py-2 focus:ring-2 focus:ring-emerald-500 focus:outline-none truncate">
                        <option value="">Semua Kelurahan/Desa</option>
                    </select>
                    <i data-lucide="{{ $hierarchy['locked_kelurahan_id'] ? 'lock' : 'chevron-down' }}" class="w-3.5 h-3.5 text-slate-400 absolute right-2.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                </div>
            </div>
        </div>
    </div>

    {{-- Layer Toggle Pills --}}
    <div class="flex flex-wrap items-center gap-2 mb-4">
        {{-- Layer: Sedang Disurvei --}}
        <button type="button" id="toggle-layer-sedang-disurvei" data-layer="sedang_disurvei" class="heatmap-layer-toggle active flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition duration-150 bg-[#FFF7ED] border-[#FDBA74] text-[#9A3412]">
            <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
            <span>Sedang Disurvei</span>
        </button>

        {{-- Layer: Sedang Renovasi --}}
        <button type="button" id="toggle-layer-sedang-renovasi" data-layer="sedang_renovasi" class="heatmap-layer-toggle active flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition duration-150 bg-[#EFF6FF] border-[#BFDBFE] text-[#1E40AF]">
            <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
            <span>Sedang Renovasi</span>
        </button>

        {{-- Layer: Selesai --}}
        <button type="button" id="toggle-layer-selesai" data-layer="selesai" class="heatmap-layer-toggle active flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition duration-150 bg-[#ECFDF5] border-[#A7F3D0] text-[#065F46]">
            <span class="w-2 h-2 rounded-full bg-[#059669]"></span>
            <span>Selesai</span>
        </button>

        {{-- Layer: Menunggu Disurvei (Lapisan ke-4 sesuai SCRUM-159) --}}
        <button type="button" id="toggle-layer-menunggu" data-layer="menunggu_disurvei" class="heatmap-layer-toggle active flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-semibold border transition duration-150 bg-[#F8FAFC] border-[#CBD5E1] text-[#334155]">
            <span class="w-2 h-2 rounded-full bg-[#64748B]"></span>
            <span>Menunggu Disurvei</span>
        </button>
    </div>

    {{-- Map & Stats Side Panel --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 mb-5">
        {{-- Map Container (8 / 12 cols on desktop) --}}
        <div class="lg:col-span-8 xl:col-span-9 relative">
            <div id="heatmap-map" class="w-full h-[430px] rounded-xl border border-slate-200 z-0 overflow-hidden bg-slate-50"></div>

            {{-- Badge cakupan wilayah aktif & tombol Fokus ke Heatmap --}}
            <div class="absolute top-3 left-14 right-3 z-[400] flex items-center justify-between gap-2 pointer-events-none">
                <div id="heatmap-scope-badge" class="pointer-events-auto bg-white/95 backdrop-blur-sm border border-slate-200 shadow-sm rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-800 flex items-center gap-1.5 max-w-[70%] truncate">
                    <i data-lucide="map-pin" class="w-3.5 h-3.5 text-emerald-600 shrink-0"></i>
                    <span id="heatmap-scope-text" class="truncate">{{ $role === 'surveyor' && $surveyorWilayah ? $surveyorWilayah->nama : 'Semua Wilayah' }}</span>
                </div>

                <button type="button" id="heatmap-refocus-btn" class="pointer-events-auto bg-white/95 hover:bg-emerald-50 backdrop-blur-sm border border-slate-200 hover:border-emerald-300 shadow-sm rounded-lg px-3 py-1.5 text-xs font-semibold text-slate-700 hover:text-emerald-800 flex items-center gap-1.5 transition cursor-pointer shrink-0">
                    <i data-lucide="crosshair" class="w-3.5 h-3.5 text-emerald-600"></i>
                    <span>Fokus Heatmap</span>
                </button>
            </div>

            {{-- Empty State Overlay --}}
            <div id="heatmap-empty-state" class="hidden absolute inset-0 z-[400] bg-white/60 backdrop-blur-[1.5px] flex items-center justify-center pointer-events-none rounded-xl">
                <div class="bg-white px-5 py-3 rounded-xl shadow-md border border-slate-200 text-sm font-semibold text-slate-600 flex items-center gap-2 max-w-md text-center">
                    <i data-lucide="info" class="w-4 h-4 text-slate-400 shrink-0"></i>
                    <span id="heatmap-empty-text">Belum ada rumah berkoordinat pada filter ini.</span>
                </div>
            </div>
        </div>

        {{-- Stats & Area breakdown (4 / 12 cols on desktop) --}}
        <div class="lg:col-span-4 xl:col-span-3 space-y-3 flex flex-col justify-between">
            <div class="space-y-3">
                {{-- Sedang Disurvei Count Card --}}
                <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex items-center justify-between shadow-xs">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#EA580C]"></span>
                            <span class="text-xs font-medium text-slate-500">Sedang Disurvei</span>
                        </div>
                        <div class="text-2xl font-bold text-slate-900 mt-1" id="stat-sedang-disurvei">0</div>
                    </div>
                </div>

                {{-- Sedang Renovasi Count Card --}}
                <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex items-center justify-between shadow-xs">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#2563EB]"></span>
                            <span class="text-xs font-medium text-slate-500">Sedang Renovasi</span>
                        </div>
                        <div class="text-2xl font-bold text-slate-900 mt-1" id="stat-sedang-renovasi">0</div>
                    </div>
                </div>

                {{-- Selesai Count Card --}}
                <div class="bg-white border border-slate-200 rounded-xl p-3.5 flex items-center justify-between shadow-xs">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#059669]"></span>
                            <span class="text-xs font-medium text-slate-500">Selesai</span>
                        </div>
                        <div class="text-2xl font-bold text-slate-900 mt-1" id="stat-selesai">0</div>
                    </div>
                </div>

                {{-- Menunggu Disurvei Count Card (hidden if 0) --}}
                <div id="stat-card-menunggu" class="bg-white border border-slate-200 rounded-xl p-3.5 flex items-center justify-between shadow-xs hidden">
                    <div>
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-[#64748B]"></span>
                            <span class="text-xs font-medium text-slate-500">Menunggu Disurvei</span>
                        </div>
                        <div class="text-2xl font-bold text-slate-900 mt-1" id="stat-menunggu">0</div>
                    </div>
                </div>
            </div>

            {{-- Area Terbanyak Container --}}
            <div class="bg-white border border-slate-200 rounded-xl p-4 shadow-xs">
                <div class="text-xs font-bold text-slate-800 uppercase tracking-wider mb-3">Area terbanyak</div>
                <div id="heatmap-area-list" class="space-y-2.5 text-xs">
                    {{-- Diisi secara dinamis oleh JavaScript --}}
                    <div class="text-slate-400 italic">Memuat data area...</div>
                </div>
                <div class="border-t border-slate-100 mt-3 pt-2.5 flex items-center justify-between text-xs font-semibold text-slate-700">
                    <span>Total</span>
                    <span id="heatmap-total-rumah">0 rumah</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom Section: Legends & Guidance Banner --}}
    <div class="space-y-4">
        {{-- Gradient Legends --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-1 pb-1">
            {{-- Legend Sedang Disurvei --}}
            <div>
                <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Sedang Disurvei</div>
                <div class="h-2 rounded-full bg-gradient-to-r from-[#FDE047] via-[#F97316] to-[#7C2D12]"></div>
                <div class="flex justify-between text-[10px] text-slate-400 mt-1 font-medium">
                    <span>Sedikit</span>
                    <span>Banyak</span>
                </div>
            </div>

            {{-- Legend Sedang Renovasi --}}
            <div>
                <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Sedang Renovasi</div>
                <div class="h-2 rounded-full bg-gradient-to-r from-[#BFDBFE] via-[#3B82F6] to-[#172554]"></div>
                <div class="flex justify-between text-[10px] text-slate-400 mt-1 font-medium">
                    <span>Sedikit</span>
                    <span>Banyak</span>
                </div>
            </div>

            {{-- Legend Selesai --}}
            <div>
                <div class="text-[11px] font-semibold text-slate-600 mb-1.5">Selesai</div>
                <div class="h-2 rounded-full bg-gradient-to-r from-[#A7F3D0] via-[#10B981] to-[#064E3B]"></div>
                <div class="flex justify-between text-[10px] text-slate-400 mt-1 font-medium">
                    <span>Sedikit</span>
                    <span>Banyak</span>
                </div>
            </div>
        </div>

        <div class="text-center text-[11px] text-slate-400 italic">
            Makin pekat = makin banyak rumah pada status tersebut.
        </div>

        {{-- Notice Banner --}}
        <div class="bg-emerald-50/70 border border-emerald-200/80 rounded-xl p-3.5 flex items-start gap-3 text-emerald-800 text-xs">
            <i data-lucide="shield-check" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5"></i>
            <div>
                @if ($role === 'surveyor')
                    <div class="font-semibold text-emerald-900">Heatmap hanya menampilkan rumah di wilayah tugas Anda. Data pribadi warga tidak ditampilkan.</div>
                    <div class="text-emerald-700 text-[11px] mt-0.5">Rumah yang belum memiliki koordinat tidak muncul di peta.</div>
                @else
                    <div class="font-semibold text-emerald-900">Heatmap hanya menampilkan sebaran area. Data pribadi warga tidak ditampilkan.</div>
                    <div class="text-emerald-700 text-[11px] mt-0.5">Rumah yang belum memiliki koordinat lokasi tidak muncul di peta.</div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Leaflet Assets & Heatmap Logic --}}
@once
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
@endonce

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mapElement = document.getElementById('heatmap-map');
    if (!mapElement || typeof L === 'undefined') return;

    // Default center fallback (Jawa Timur / Indonesia) sebelum data API datang
    const defaultCenter = [-7.2575, 112.7521];
    const defaultZoom = 11;

    // Inisialisasi Peta Leaflet dengan OpenStreetMap
    const map = L.map('heatmap-map', {
        center: defaultCenter,
        zoom: defaultZoom,
        attributionControl: true,
        zoomControl: true,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank">OpenStreetMap</a>'
    }).addTo(map);

    // Konfigurasi Gradien Warna & Warna Titik per Lapisan
    const layerConfig = {
        sedang_disurvei: {
            label: 'Sedang Disurvei',
            color: '#EA580C',
            fill: '#FB923C',
            gradient: { 0.2: '#FED7AA', 0.5: '#F97316', 0.8: '#C2410C', 1.0: '#7C2D12' }
        },
        sedang_renovasi: {
            label: 'Sedang Renovasi',
            color: '#2563EB',
            fill: '#60A5FA',
            gradient: { 0.2: '#BFDBFE', 0.5: '#3B82F6', 0.8: '#1D4ED8', 1.0: '#172554' }
        },
        selesai: {
            label: 'Selesai',
            color: '#059669',
            fill: '#34D399',
            gradient: { 0.2: '#A7F3D0', 0.5: '#10B981', 0.8: '#047857', 1.0: '#064E3B' }
        },
        menunggu_disurvei: {
            label: 'Menunggu Disurvei',
            color: '#475569',
            fill: '#94A3B8',
            gradient: { 0.2: '#E2E8F0', 0.5: '#94A3B8', 0.8: '#64748B', 1.0: '#334155' }
        }
    };

    const layerKeys = ['menunggu_disurvei', 'sedang_disurvei', 'sedang_renovasi', 'selesai'];

    // State Lapisan
    const activeLayers = {
        sedang_disurvei: true,
        sedang_renovasi: true,
        selesai: true,
        menunggu_disurvei: true
    };

    const heatLayerInstances = {};
    const dotLayerInstances = {};
    const geocodeCache = {};

    let latestHeatmapData = null;

    // Ambil Elemen Filter & UI
    const filterTriwulan = document.getElementById('heatmap-filter-triwulan');
    const filterProvinsi = document.getElementById('heatmap-filter-provinsi');
    const filterKabupaten = document.getElementById('heatmap-filter-kabupaten');
    const filterKecamatan = document.getElementById('heatmap-filter-kecamatan');
    const filterKelurahan = document.getElementById('heatmap-filter-kelurahan');
    const filterSumberProgram = document.getElementById('heatmap-filter-sumber-program');
    const resetFilterBtn = document.getElementById('heatmap-reset-filter-btn');
    const emptyStateEl = document.getElementById('heatmap-empty-state');
    const emptyTextEl = document.getElementById('heatmap-empty-text');
    const scopeTextEl = document.getElementById('heatmap-scope-text');
    const refocusBtn = document.getElementById('heatmap-refocus-btn');

    // Hierarki Wilayah Berjenjang (hanya wilayah yang memiliki data rumah / wilayah tugas)
    const wilayahHierarchy = @json($hierarchy);
    const lockedProvinsiId = wilayahHierarchy.locked_provinsi_id ? String(wilayahHierarchy.locked_provinsi_id) : '';
    const lockedKabupatenId = wilayahHierarchy.locked_kabupaten_id ? String(wilayahHierarchy.locked_kabupaten_id) : '';
    const lockedKecamatanId = wilayahHierarchy.locked_kecamatan_id ? String(wilayahHierarchy.locked_kecamatan_id) : '';
    const lockedKelurahanId = wilayahHierarchy.locked_kelurahan_id ? String(wilayahHierarchy.locked_kelurahan_id) : '';

    function populateSelect(selectEl, items, placeholder, selectedValue, isLocked) {
        if (!selectEl) return;
        selectEl.innerHTML = '';
        const defaultOpt = document.createElement('option');
        defaultOpt.value = '';
        defaultOpt.textContent = placeholder;
        selectEl.appendChild(defaultOpt);

        items.forEach(item => {
            const opt = document.createElement('option');
            opt.value = String(item.id);
            opt.textContent = item.nama;
            if (selectedValue && String(item.id) === String(selectedValue)) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });

        if (isLocked) {
            selectEl.disabled = true;
        } else {
            selectEl.disabled = items.length === 0;
        }
    }

    function syncCascadingDropdowns(preserveChildSelection = false) {
        const provItems = wilayahHierarchy.provinsi || [];
        const currentProv = lockedProvinsiId || (filterProvinsi ? filterProvinsi.value : '');
        populateSelect(filterProvinsi, provItems, 'Semua Provinsi', currentProv, Boolean(lockedProvinsiId));

        // Kabupaten/Kota mengikuti Provinsi terpilih (atau semua jika tidak ada data provinsi pada kasus uji)
        let kabItems = wilayahHierarchy.kabupaten || [];
        const effectiveProv = filterProvinsi ? filterProvinsi.value : '';
        if (effectiveProv) {
            kabItems = kabItems.filter(k => String(k.parent_id) === String(effectiveProv));
        } else if (provItems.length > 0 && !lockedKabupatenId) {
            kabItems = [];
        }
        const currentKab = lockedKabupatenId || (preserveChildSelection && filterKabupaten ? filterKabupaten.value : '');
        const validKab = kabItems.some(k => String(k.id) === String(currentKab)) ? currentKab : '';
        populateSelect(
            filterKabupaten,
            kabItems,
            effectiveProv || provItems.length === 0 ? 'Semua Kabupaten/Kota' : 'Pilih Provinsi dahulu',
            validKab,
            Boolean(lockedKabupatenId)
        );

        // Kecamatan mengikuti Kabupaten/Kota terpilih
        let kecItems = wilayahHierarchy.kecamatan || [];
        const effectiveKab = filterKabupaten ? filterKabupaten.value : '';
        if (effectiveKab) {
            kecItems = kecItems.filter(k => String(k.parent_id) === String(effectiveKab));
        } else if ((wilayahHierarchy.kabupaten || []).length > 0 && !lockedKecamatanId) {
            kecItems = [];
        }
        const currentKec = lockedKecamatanId || (preserveChildSelection && filterKecamatan ? filterKecamatan.value : '');
        const validKec = kecItems.some(k => String(k.id) === String(currentKec)) ? currentKec : '';
        populateSelect(
            filterKecamatan,
            kecItems,
            effectiveKab || (wilayahHierarchy.kabupaten || []).length === 0 ? 'Semua Kecamatan' : 'Pilih Kab/Kota dahulu',
            validKec,
            Boolean(lockedKecamatanId)
        );

        // Kelurahan mengikuti Kecamatan terpilih
        let kelItems = wilayahHierarchy.kelurahan || [];
        const effectiveKec = filterKecamatan ? filterKecamatan.value : '';
        if (effectiveKec) {
            kelItems = kelItems.filter(k => String(k.parent_id) === String(effectiveKec));
        } else if ((wilayahHierarchy.kecamatan || []).length > 0 && !lockedKelurahanId) {
            kelItems = [];
        }
        const currentKel = lockedKelurahanId || (preserveChildSelection && filterKelurahan ? filterKelurahan.value : '');
        const validKel = kelItems.some(k => String(k.id) === String(currentKel)) ? currentKel : '';
        populateSelect(
            filterKelurahan,
            kelItems,
            effectiveKec || (wilayahHierarchy.kecamatan || []).length === 0 ? 'Semua Kelurahan/Desa' : 'Pilih Kecamatan dahulu',
            validKel,
            Boolean(lockedKelurahanId)
        );

        updateResetButtonVisibility();
    }

    function updateResetButtonVisibility() {
        if (!resetFilterBtn) return;
        const hasTriwulan = filterTriwulan && filterTriwulan.value !== '';
        const hasProgram = filterSumberProgram && filterSumberProgram.value !== '';
        const hasProv = !lockedProvinsiId && filterProvinsi && filterProvinsi.value !== '';
        const hasKab = !lockedKabupatenId && filterKabupaten && filterKabupaten.value !== '';
        const hasKec = !lockedKecamatanId && filterKecamatan && filterKecamatan.value !== '';
        const hasKel = !lockedKelurahanId && filterKelurahan && filterKelurahan.value !== '';

        if (hasTriwulan || hasProgram || hasProv || hasKab || hasKec || hasKel) {
            resetFilterBtn.classList.remove('hidden');
            resetFilterBtn.classList.add('inline-flex');
        } else {
            resetFilterBtn.classList.add('hidden');
            resetFilterBtn.classList.remove('inline-flex');
        }
    }

    // Inisialisasi awal dropdown berjenjang
    syncCascadingDropdowns(false);

    // Stat Counter Elements
    const statSedangDisurvei = document.getElementById('stat-sedang-disurvei');
    const statSedangRenovasi = document.getElementById('stat-sedang-renovasi');
    const statSelesai = document.getElementById('stat-selesai');
    const statMenunggu = document.getElementById('stat-menunggu');
    const statCardMenunggu = document.getElementById('stat-card-menunggu');
    const areaListContainer = document.getElementById('heatmap-area-list');
    const totalRumahLabel = document.getElementById('heatmap-total-rumah');

    // Kumpulkan semua titik aktif saat ini
    function getActivePoints() {
        let pts = [];
        if (!latestHeatmapData || !latestHeatmapData.layers) return pts;
        layerKeys.forEach(k => {
            if (activeLayers[k] && Array.isArray(latestHeatmapData.layers[k])) {
                latestHeatmapData.layers[k].forEach(p => {
                    if (typeof p.lat === 'number' && typeof p.lng === 'number') {
                        pts.push([p.lat, p.lng]);
                    }
                });
            }
        });
        return pts;
    }

    // Fokuskan peta ke titik heatmap yang tersedia, atau ke nama wilayah jika belum ada koordinat
    function focusMap(points, focusLabel) {
        map.invalidateSize();

        if (points && points.length > 0) {
            if (emptyStateEl) emptyStateEl.classList.add('hidden');

            if (points.length === 1) {
                map.setView(points[0], 15, { animate: true });
                return;
            }

            const bounds = L.latLngBounds(points);
            if (bounds.getNorthEast().equals(bounds.getSouthWest())) {
                map.setView(points[0], 15, { animate: true });
            } else {
                map.fitBounds(bounds, { padding: [50, 50], maxZoom: 15, animate: true });
            }
            return;
        }

        // Tidak ada titik berkoordinat pada filter aktif
        if (emptyTextEl) {
            emptyTextEl.textContent = focusLabel
                ? `Belum ada rumah berkoordinat di ${focusLabel} pada filter ini.`
                : 'Belum ada rumah berkoordinat pada filter ini.';
        }
        if (emptyStateEl) emptyStateEl.classList.remove('hidden');

        // Jika ada target wilayah (misal Surveyor Kedung Baruk atau filter wilayah tertentu), geser peta ke wilayah tersebut
        if (focusLabel) {
            geocodeRegionAndFocus(focusLabel);
        }
    }

    function geocodeRegionAndFocus(regionLabel) {
        const cleanQuery = `${regionLabel}, Indonesia`;
        if (geocodeCache[cleanQuery]) {
            const cached = geocodeCache[cleanQuery];
            map.setView([cached.lat, cached.lng], 14, { animate: true });
            return;
        }

        fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(cleanQuery)}`, {
            headers: { 'Accept': 'application/json' }
        })
        .then(r => r.ok ? r.json() : [])
        .then(results => {
            if (results && results.length > 0) {
                const lat = parseFloat(results[0].lat);
                const lng = parseFloat(results[0].lon);
                geocodeCache[cleanQuery] = { lat, lng };
                map.setView([lat, lng], 14, { animate: true });
            }
        })
        .catch(() => {});
    }

    // Fetch Heatmap Data dari API
    function fetchHeatmapData() {
        const params = new URLSearchParams();
        if (filterTriwulan && filterTriwulan.value) {
            params.append('triwulan', filterTriwulan.value);
        }

        const provVal = filterProvinsi ? filterProvinsi.value : '';
        const kabVal = filterKabupaten ? filterKabupaten.value : '';
        const kecVal = filterKecamatan ? filterKecamatan.value : '';
        const kelVal = filterKelurahan ? filterKelurahan.value : '';
        const deepestWilayahId = kelVal || kecVal || kabVal || provVal;

        if (provVal) params.append('provinsi_id', provVal);
        if (kabVal) params.append('kabupaten_id', kabVal);
        if (kecVal) params.append('kecamatan_id', kecVal);
        if (kelVal) params.append('kelurahan_id', kelVal);
        if (deepestWilayahId) params.append('wilayah_id', deepestWilayahId);

        if (filterSumberProgram && filterSumberProgram.value) {
            params.append('sumber_program', filterSumberProgram.value);
        }

        updateResetButtonVisibility();

        fetch(`{{ route('heatmap.data') }}?${params.toString()}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(res => {
            if (!res.ok) throw new Error('Gagal memuat data heatmap');
            return res.json();
        })
        .then(data => {
            latestHeatmapData = data;
            if (scopeTextEl && data.wilayah_scope) {
                scopeTextEl.textContent = data.wilayah_scope;
            }
            renderHeatmapLayers(data);
            updateStatsAndBreakdown(data);
        })
        .catch(err => {
            console.error('Heatmap load error:', err);
        });
    }

    // Render Lapisan Heatmap & Titik Halo (tanpa data pribadi warga) ke Peta
    function renderHeatmapLayers(data) {
        if (!data || !data.layers) return;

        map.invalidateSize();

        layerKeys.forEach(layerKey => {
            if (heatLayerInstances[layerKey]) {
                map.removeLayer(heatLayerInstances[layerKey]);
                heatLayerInstances[layerKey] = null;
            }
            if (dotLayerInstances[layerKey]) {
                map.removeLayer(dotLayerInstances[layerKey]);
                dotLayerInstances[layerKey] = null;
            }

            const rawPoints = data.layers[layerKey] || [];
            const cfg = layerConfig[layerKey];

            if (rawPoints.length > 0) {
                const heatPoints = rawPoints.map(p => [p.lat, p.lng, p.weight || 1.0]);

                if (typeof L.heatLayer === 'function') {
                    const heatLayer = L.heatLayer(heatPoints, {
                        radius: 34,
                        blur: 22,
                        minOpacity: 0.45,
                        maxZoom: 16,
                        max: 1.0,
                        gradient: cfg.gradient
                    });
                    heatLayerInstances[layerKey] = heatLayer;
                    if (activeLayers[layerKey]) {
                        heatLayer.addTo(map);
                    }
                }

                // Titik lokasi agregat halus (hanya menampilkan status lapisan, tanpa data pribadi warga)
                const dotGroup = L.layerGroup(
                    rawPoints.map(p => L.circleMarker([p.lat, p.lng], {
                        radius: 6,
                        color: cfg.color,
                        fillColor: cfg.fill,
                        fillOpacity: 0.75,
                        weight: 1.5,
                    }).bindTooltip(cfg.label, { direction: 'top', offset: [0, -6] }))
                );
                dotLayerInstances[layerKey] = dotGroup;
                if (activeLayers[layerKey]) {
                    dotGroup.addTo(map);
                }
            }
        });

        focusMap(getActivePoints(), data.focus_label);
    }

    // Update Counter dan Area Terbanyak (klik area langsung fokus ke peta)
    function updateStatsAndBreakdown(data) {
        if (!data) return;

        const counts = data.counts || {};
        if (statSedangDisurvei) statSedangDisurvei.textContent = counts.sedang_disurvei || 0;
        if (statSedangRenovasi) statSedangRenovasi.textContent = counts.sedang_renovasi || 0;
        if (statSelesai) statSelesai.textContent = counts.selesai || 0;

        if (statMenunggu) {
            statMenunggu.textContent = counts.menunggu_disurvei || 0;
            if (statCardMenunggu) {
                if (counts.menunggu_disurvei > 0) {
                    statCardMenunggu.classList.remove('hidden');
                } else {
                    statCardMenunggu.classList.add('hidden');
                }
            }
        }

        const total = counts.total || 0;
        if (totalRumahLabel) totalRumahLabel.textContent = `${total} rumah`;

        if (areaListContainer) {
            const distribution = data.area_distribution?.items || [];
            if (distribution.length === 0) {
                areaListContainer.innerHTML = `
                    <div class="text-slate-400 italic py-2">Tidak ada data untuk filter ini.</div>
                `;
            } else {
                let html = '';
                distribution.forEach((item, idx) => {
                    const hasCenter = Array.isArray(item.center) && item.center.length === 2;
                    html += `
                        <button type="button"
                            data-area-idx="${idx}"
                            class="heatmap-area-item w-full text-left group rounded-lg p-1.5 -mx-1.5 ${hasCenter ? 'hover:bg-emerald-50/70 cursor-pointer' : 'cursor-default'} transition">
                            <div class="flex justify-between items-center mb-1">
                                <span class="font-medium text-slate-700 ${hasCenter ? 'group-hover:text-emerald-800' : ''}">${item.nama}</span>
                                <span class="font-bold text-slate-900">${item.count}</span>
                            </div>
                            <div class="w-full bg-slate-100 rounded-full h-1.5 overflow-hidden">
                                <div class="bg-[#1D4034] h-1.5 rounded-full transition-all duration-300" style="width: ${item.percentage}%"></div>
                            </div>
                        </button>
                    `;
                });
                areaListContainer.innerHTML = html;

                areaListContainer.querySelectorAll('.heatmap-area-item').forEach(btn => {
                    btn.addEventListener('click', function() {
                        const idx = parseInt(this.getAttribute('data-area-idx'), 10);
                        const item = distribution[idx];
                        if (item && Array.isArray(item.center) && item.center.length === 2) {
                            map.setView(item.center, 15, { animate: true });
                        }
                    });
                });
            }
        }
    }

    // Event Listener untuk Toggle Lapisan (langsung re-focus peta ke titik lapisan aktif)
    document.querySelectorAll('.heatmap-layer-toggle').forEach(btn => {
        btn.addEventListener('click', function() {
            const layerKey = this.getAttribute('data-layer');
            activeLayers[layerKey] = !activeLayers[layerKey];

            if (activeLayers[layerKey]) {
                this.classList.remove('opacity-40', 'bg-slate-100', 'border-slate-300', 'text-slate-400');
                if (heatLayerInstances[layerKey]) heatLayerInstances[layerKey].addTo(map);
                if (dotLayerInstances[layerKey]) dotLayerInstances[layerKey].addTo(map);
            } else {
                this.classList.add('opacity-40', 'bg-slate-100', 'border-slate-300', 'text-slate-400');
                if (heatLayerInstances[layerKey]) map.removeLayer(heatLayerInstances[layerKey]);
                if (dotLayerInstances[layerKey]) map.removeLayer(dotLayerInstances[layerKey]);
            }

            focusMap(getActivePoints(), latestHeatmapData?.focus_label);
        });
    });

    // Tombol Fokus Heatmap
    if (refocusBtn) {
        refocusBtn.addEventListener('click', function() {
            focusMap(getActivePoints(), latestHeatmapData?.focus_label);
        });
    }

    // Event Listener Filter Changes (Berjenjang: Provinsi -> Kabupaten -> Kecamatan -> Kelurahan)
    if (filterTriwulan) filterTriwulan.addEventListener('change', fetchHeatmapData);
    if (filterSumberProgram) filterSumberProgram.addEventListener('change', fetchHeatmapData);

    if (filterProvinsi) {
        filterProvinsi.addEventListener('change', function() {
            if (filterKabupaten && !lockedKabupatenId) filterKabupaten.value = '';
            if (filterKecamatan && !lockedKecamatanId) filterKecamatan.value = '';
            if (filterKelurahan && !lockedKelurahanId) filterKelurahan.value = '';
            syncCascadingDropdowns(false);
            fetchHeatmapData();
        });
    }

    if (filterKabupaten) {
        filterKabupaten.addEventListener('change', function() {
            if (filterKecamatan && !lockedKecamatanId) filterKecamatan.value = '';
            if (filterKelurahan && !lockedKelurahanId) filterKelurahan.value = '';
            syncCascadingDropdowns(true);
            fetchHeatmapData();
        });
    }

    if (filterKecamatan) {
        filterKecamatan.addEventListener('change', function() {
            if (filterKelurahan && !lockedKelurahanId) filterKelurahan.value = '';
            syncCascadingDropdowns(true);
            fetchHeatmapData();
        });
    }

    if (filterKelurahan) {
        filterKelurahan.addEventListener('change', fetchHeatmapData);
    }

    if (resetFilterBtn) {
        resetFilterBtn.addEventListener('click', function() {
            if (filterTriwulan) filterTriwulan.value = '';
            if (filterSumberProgram) filterSumberProgram.value = '';
            if (filterProvinsi && !lockedProvinsiId) filterProvinsi.value = '';
            if (filterKabupaten && !lockedKabupatenId) filterKabupaten.value = '';
            if (filterKecamatan && !lockedKecamatanId) filterKecamatan.value = '';
            if (filterKelurahan && !lockedKelurahanId) filterKelurahan.value = '';
            syncCascadingDropdowns(false);
            fetchHeatmapData();
        });
    }

    // Pastikan ukuran Leaflet valid setelah animasi halaman selesai
    setTimeout(() => {
        map.invalidateSize();
        if (latestHeatmapData) {
            focusMap(getActivePoints(), latestHeatmapData.focus_label);
        }
    }, 400);

    // Initial load
    fetchHeatmapData();

    // Re-render icons if lucide available
    if (window.lucide) {
        lucide.createIcons();
    }
});
</script>
