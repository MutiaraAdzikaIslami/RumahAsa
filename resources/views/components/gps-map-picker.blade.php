@props([
    'latitude' => '',
    'longitude' => '',
    'defaultQuery' => '',
    'wilayahId' => null,
    'title' => 'Koordinat GPS Lokasi Rumah',
    'subtitle' => 'Klik Akses GPS untuk mengambil lokasi perangkat, cari wilayah/alamat lewat Combobox, atau klik langsung pada peta untuk menandai atap rumah warga.',
    'badge' => 'Presisi < 10m',
    'dynamicSelectors' => false,
])

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endonce

<div
    id="gps-map-picker-root"
    class="bg-white rounded-xl border border-slate-200/90 p-4 sm:p-5 shadow-xs"
    data-lat="{{ $latitude }}"
    data-lng="{{ $longitude }}"
    data-query="{{ $defaultQuery }}"
    data-wilayah-id="{{ $wilayahId ?? '' }}"
    data-search-url="{{ route('api.wilayah.search-map') }}"
    data-dynamic="{{ $dynamicSelectors ? '1' : '0' }}"
    x-data="raGpsMapPicker($el.dataset.lat, $el.dataset.lng, $el.dataset.query, $el.dataset.dynamic === '1', $el.dataset.wilayahId, $el.dataset.searchUrl)"
    x-init="initMap()"
>
    {{-- Header & Tombol Aksi Utama --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 mb-4 border-b border-slate-100">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-base font-bold text-slate-900">{{ $title }}</h2>
                @if ($badge)
                    <span class="px-2.5 py-0.5 text-[11px] font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $badge }}</span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">{{ $subtitle }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                @click="showGpsGuide = !showGpsGuide"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold border border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 transition cursor-pointer"
                title="Lihat panduan mengaktifkan GPS & pencarian peta"
            >
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Panduan GPS</span>
            </button>

            <button
                type="button"
                @click="cariWilayahDiPeta()"
                :disabled="searchLoading"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-60 transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                </svg>
                <span x-text="searchLoading ? 'Mencari...' : 'Cari di Peta'"></span>
            </button>

            <button
                type="button"
                @click="ambilGPS()"
                :disabled="gpsLoading"
                style="background-color: #1D4034; color: #ffffff;"
                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-lg text-xs font-semibold shadow-xs hover:opacity-90 disabled:opacity-60 transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span x-text="gpsLoading ? 'Mengambil GPS...' : 'Akses GPS'"></span>
            </button>
        </div>
    </div>

    {{-- Pesan Status GPS / Peta --}}
    <div
        x-show="gpsMessage"
        x-cloak
        class="mb-3 px-3.5 py-2.5 rounded-lg text-xs font-medium flex flex-wrap items-center justify-between gap-2"
        :class="gpsError ? 'bg-amber-50 text-amber-900 border border-amber-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200'"
    >
        <span x-text="gpsMessage"></span>
        <span x-show="precisionBadge" class="font-mono font-bold shrink-0 px-2 py-0.5 rounded bg-white/70 border border-current/20" x-text="precisionBadge"></span>
    </div>

    {{-- SCRUM-202: Panduan Langkah-demi-Langkah Saat GPS Terkendala (Non-HTTPS / Izin Ditolak) --}}
    <div
        x-show="showGpsGuide"
        x-cloak
        id="gps-troubleshooting-guide"
        class="mb-4 rounded-xl border border-amber-200 bg-amber-50/70 p-4 text-xs text-slate-700 space-y-3"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-start gap-2.5">
                <div class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0 mt-0.5">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="font-bold text-slate-900 text-xs" x-text="isInsecureHttp ? 'Panduan Mengaktifkan GPS Otomatis pada Koneksi HTTPS' : 'Panduan Mengaktifkan Izin Lokasi GPS di Browser'"></h3>
                    <p class="text-[11px] text-slate-600 mt-0.5" x-show="isInsecureHttp">
                        Browser modern (Chrome, Safari, Edge) mewajibkan koneksi <strong>HTTPS</strong> agar fitur GPS otomatis perangkat dapat diakses.
                    </p>
                    <p class="text-[11px] text-slate-600 mt-0.5" x-show="!isInsecureHttp">
                        Pastikan browser dan perangkat Anda telah memberikan izin akses lokasi agar titik GPS dapat dikunci otomatis.
                    </p>
                </div>
            </div>
            <button type="button" @click="showGpsGuide = false" class="text-slate-400 hover:text-slate-700 text-sm font-bold px-1 cursor-pointer" title="Tutup panduan">&times;</button>
        </div>

        <ol class="list-decimal list-inside space-y-1.5 text-[11px] text-slate-700 leading-relaxed pl-1">
            <li x-show="isInsecureHttp">
                <strong>Buka alamat melalui HTTPS:</strong> Ganti <code class="px-1 py-0.5 rounded bg-white border border-amber-200 font-mono text-[10px]">http://</code> menjadi <code class="px-1 py-0.5 rounded bg-white border border-amber-200 font-mono text-[10px]">https://</code> (pada lingkungan lokal Laravel Herd, jalankan <code class="px-1 py-0.5 rounded bg-white border border-amber-200 font-mono text-[10px]">herd secure</code> lalu akses ulang halaman).
            </li>
            <li>
                <strong>Izinkan Akses Lokasi pada Browser:</strong> Klik ikon gembok / pengaturan situs di bilah alamat browser &rarr; pilih <strong>Lokasi (Location)</strong> &rarr; ubah ke <strong>Izinkan (Allow)</strong>, lalu muat ulang halaman.
            </li>
            <li>
                <strong>Aktifkan GPS Perangkat (HP/Laptop):</strong> Pastikan layanan lokasi (Location Services / GPS) pada sistem operasi sedang aktif dengan akurasi tinggi.
            </li>
            <li>
                <strong>Alternatif Langsung di Lapangan:</strong> Gunakan <strong>Combobox Pencarian Wilayah/Alamat</strong> di bawah (terintegrasi dengan master data wilayah) atau klik tombol <strong>Cari di Peta</strong>, lalu klik/geser pin tepat pada atap rumah warga.
            </li>
        </ol>

        <div class="flex flex-wrap items-center gap-2 pt-1">
            <button
                type="button"
                x-show="isInsecureHttp"
                @click="openHttpsVersion()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-800 hover:bg-emerald-900 text-white text-[11px] font-semibold transition cursor-pointer"
            >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" />
                </svg>
                <span>Buka Versi HTTPS</span>
            </button>
            <button
                type="button"
                @click="ambilGPS()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-amber-300 hover:bg-amber-100 text-amber-900 text-[11px] font-semibold transition cursor-pointer"
            >
                <span>Coba Ambil GPS Lagi</span>
            </button>
            <button
                type="button"
                @click="focusCombobox()"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-[11px] font-semibold transition cursor-pointer"
            >
                <span>Gunakan Pencarian Wilayah</span>
            </button>
        </div>
    </div>

    {{-- SCRUM-202: Combobox Pencarian Lokasi Terintegrasi (Seeder Master Wilayah + OpenStreetMap + Fallback DB) --}}
    <div class="mb-4 relative" @click.away="comboOpen = false">
        <label for="gps-location-combobox" class="block text-xs font-semibold text-slate-700 mb-1">
            Cari Lokasi pada Peta (Wilayah Master / Nama Jalan / Tempat)
        </label>
        <div class="flex flex-col sm:flex-row gap-2">
            <div class="relative flex-1">
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z" />
                </svg>
                <input
                    id="gps-location-combobox"
                    x-ref="comboInput"
                    type="text"
                    x-model="comboQuery"
                    @input.debounce.300ms="searchWilayahCombobox()"
                    @focus="if (comboQuery.trim().length >= 2) comboOpen = true"
                    @keydown.enter.prevent="submitComboboxSearch()"
                    @keydown.escape="comboOpen = false"
                    placeholder="Ketik kelurahan, kecamatan, kota (mis. Kedung Baruk, Rungkut) atau nama jalan..."
                    autocomplete="off"
                    class="w-full pl-9 pr-8 py-2 border border-slate-300 rounded-lg text-xs sm:text-sm bg-white focus:ring-2 focus:ring-emerald-600/30 focus:border-emerald-700 focus:outline-none"
                >
                <button
                    type="button"
                    x-show="comboQuery.length > 0"
                    @click="comboQuery = ''; comboResults = []; comboOpen = false;"
                    class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm font-bold cursor-pointer"
                    title="Bersihkan pencarian"
                >&times;</button>
            </div>
            <button
                type="button"
                @click="submitComboboxSearch()"
                :disabled="searchLoading || comboQuery.trim().length < 2"
                class="px-3.5 py-2 rounded-lg border border-emerald-700 bg-emerald-50 hover:bg-emerald-100 text-emerald-900 text-xs font-semibold disabled:opacity-50 transition cursor-pointer shrink-0"
            >
                <span x-text="searchLoading ? 'Mencari...' : 'Fokuskan Peta'"></span>
            </button>
        </div>

        {{-- Dropdown Hasil Combobox --}}
        <div
            x-show="comboOpen && (comboLoading || comboResults.length > 0 || comboQuery.trim().length >= 2)"
            x-cloak
            class="absolute left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg z-[500] max-h-64 overflow-y-auto divide-y divide-slate-100"
        >
            <div x-show="comboLoading" class="px-3.5 py-2.5 text-xs text-slate-500 flex items-center gap-2">
                <span class="inline-block w-3 h-3 border-2 border-emerald-600 border-t-transparent rounded-full animate-spin"></span>
                <span>Mencari di master wilayah RumahAsa...</span>
            </div>

            <template x-for="item in comboResults" :key="item.id">
                <button
                    type="button"
                    @click="selectWilayahResult(item)"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-emerald-50/70 transition flex items-start justify-between gap-2 cursor-pointer"
                >
                    <div class="min-w-0">
                        <div class="text-xs font-semibold text-slate-800 truncate" x-text="item.nama"></div>
                        <div class="text-[11px] text-slate-500 truncate" x-text="item.full_label"></div>
                    </div>
                    <div class="flex flex-col items-end gap-1 shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600" x-text="item.tingkat_label"></span>
                        <span x-show="item.fallback_coords" class="text-[10px] font-medium text-emerald-700">Titik referensi DB</span>
                    </div>
                </button>
            </template>

            <div x-show="!comboLoading && comboQuery.trim().length >= 2" class="bg-slate-50/80">
                <button
                    type="button"
                    @click="searchDirectOsm(comboQuery.trim())"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-slate-100 transition flex items-center gap-2 text-xs font-semibold text-emerald-800 cursor-pointer"
                >
                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    </svg>
                    <span>Cari alamat/tempat di OpenStreetMap: "<span x-text="comboQuery.trim()"></span>"</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Peta Interaktif Satelit / Jalan (selalu tampil agar bisa klik langsung kapan saja) --}}
    <div class="mb-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
            <span class="text-xs font-medium text-slate-600">
                Klik lokasi pada peta atau geser pin untuk menentukan titik rumah:
            </span>
            <div class="inline-flex rounded-lg border border-slate-200 overflow-hidden text-[11px] font-semibold">
                <button
                    type="button"
                    @click="switchMapLayer('satellite')"
                    :class="mapLayerMode === 'satellite' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'"
                    class="px-2.5 py-1 cursor-pointer transition"
                >Satelit</button>
                <button
                    type="button"
                    @click="switchMapLayer('street')"
                    :class="mapLayerMode === 'street' ? 'bg-slate-800 text-white' : 'bg-white text-slate-600 hover:bg-slate-50'"
                    class="px-2.5 py-1 cursor-pointer transition"
                >Peta Jalan</button>
            </div>
        </div>
        <div x-ref="miniMap" class="w-full h-64 sm:h-72 rounded-xl border border-slate-300 z-0 overflow-hidden bg-slate-100"></div>
    </div>

    {{-- Input Latitude & Longitude (sinkron dua arah dengan peta & dapat diisi manual) --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1">Latitude</label>
            <input
                type="text"
                name="latitude"
                x-model="latitude"
                @change="syncFromInputs()"
                placeholder="Contoh: -7.3168500"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono bg-white focus:ring-2 focus:ring-forest/30 focus:border-forest focus:outline-none"
            >
        </div>
        <div>
            <div class="flex items-center justify-between mb-1">
                <label class="block text-xs font-semibold text-slate-700">Longitude</label>
                <button
                    type="button"
                    x-show="latitude || longitude"
                    @click="clearCoordinates()"
                    class="text-[11px] font-medium text-slate-400 hover:text-rose-600 cursor-pointer"
                >Hapus titik</button>
            </div>
            <input
                type="text"
                name="longitude"
                x-model="longitude"
                @change="syncFromInputs()"
                placeholder="Contoh: 112.7852100"
                class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm font-mono bg-white focus:ring-2 focus:ring-forest/30 focus:border-forest focus:outline-none"
            >
        </div>
    </div>
</div>

@once
<script>
window.raGpsMapPicker = function(initialLat, initialLng, defaultQuery, dynamicSelectors, wilayahId, searchApiUrl) {
    return {
        latitude: initialLat ? String(initialLat).trim() : '',
        longitude: initialLng ? String(initialLng).trim() : '',
        defaultQuery: defaultQuery || '',
        wilayahId: wilayahId ? String(wilayahId).trim() : '',
        searchApiUrl: searchApiUrl || '/api/wilayah/search-map',
        dynamicSelectors: !!dynamicSelectors,
        isInsecureHttp: window.isSecureContext === false,
        showGpsGuide: false,
        gpsLoading: false,
        searchLoading: false,
        gpsError: false,
        gpsMessage: '',
        precisionBadge: '',
        mapLayerMode: 'street',
        map: null,
        marker: null,
        accuracyCircle: null,
        satelliteLayer: null,
        streetLayer: null,
        watchId: null,
        timeoutTimer: null,
        bestAccuracy: null,
        pinPinnedManually: false,

        // State Combobox Pencarian Lokasi Terintegrasi
        comboQuery: '',
        comboResults: [],
        comboOpen: false,
        comboLoading: false,

        initMap() {
            this.$nextTick(() => {
                if (!this.$refs.miniMap || typeof L === 'undefined') return;

                const hasInit = this.isValidCoord(this.latitude, this.longitude);
                const initCenter = hasInit
                    ? [parseFloat(this.latitude), parseFloat(this.longitude)]
                    : [-7.2575, 112.7521];
                const initZoom = hasInit ? 17 : 11;

                this.streetLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                });

                this.satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: '&copy; Esri World Imagery'
                });

                this.map = L.map(this.$refs.miniMap, {
                    center: initCenter,
                    zoom: initZoom,
                    layers: [this.streetLayer],
                });

                this.map.on('click', (e) => {
                    this.placeOrMovePin(e.latlng.lat, e.latlng.lng, true);
                });

                if (hasInit) {
                    this.placeOrMovePin(parseFloat(this.latitude), parseFloat(this.longitude), false);
                } else if (this.wilayahId || this.defaultQuery) {
                    this.cariWilayahDiPeta(false);
                }

                setTimeout(() => {
                    if (this.map) this.map.invalidateSize();
                }, 350);
            });
        },

        isValidCoord(lat, lng) {
            const la = parseFloat(lat);
            const lo = parseFloat(lng);
            return !isNaN(la) && !isNaN(lo) && la >= -90 && la <= 90 && lo >= -180 && lo <= 180;
        },

        openHttpsVersion() {
            const target = 'https://' + window.location.host + window.location.pathname + window.location.search + window.location.hash;
            window.location.href = target;
        },

        focusCombobox() {
            this.$nextTick(() => {
                if (this.$refs.comboInput) {
                    this.$refs.comboInput.focus();
                    this.$refs.comboInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
            });
        },

        placeOrMovePin(lat, lng, fromManualClick = true) {
            if (!this.map) return;

            if (!this.marker) {
                this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
                this.marker.on('dragend', (ev) => {
                    const pos = ev.target.getLatLng();
                    this.lockExactPin(pos.lat, pos.lng);
                });
            } else {
                this.marker.setLatLng([lat, lng]);
            }

            if (fromManualClick) {
                this.lockExactPin(lat, lng);
            }
        },

        lockExactPin(lat, lng) {
            this.stopWatch();
            this.pinPinnedManually = true;
            this.latitude = Number(lat).toFixed(7);
            this.longitude = Number(lng).toFixed(7);
            this.gpsError = false;
            this.precisionBadge = 'Pin Peta';
            this.gpsMessage = 'Titik lokasi rumah terkunci pada peta. Anda dapat menggeser pin untuk penyesuaian.';
            if (this.accuracyCircle && this.map) {
                this.map.removeLayer(this.accuracyCircle);
                this.accuracyCircle = null;
            }
        },

        syncFromInputs() {
            if (!this.isValidCoord(this.latitude, this.longitude) || !this.map) return;
            const lat = parseFloat(this.latitude);
            const lng = parseFloat(this.longitude);
            this.placeOrMovePin(lat, lng, false);
            this.map.setView([lat, lng], 17);
            this.gpsError = false;
            this.precisionBadge = 'Input Manual';
            this.gpsMessage = 'Peta telah dipusatkan ke koordinat yang dimasukkan.';
        },

        clearCoordinates() {
            this.stopWatch();
            this.latitude = '';
            this.longitude = '';
            this.gpsMessage = '';
            this.precisionBadge = '';
            if (this.marker && this.map) {
                this.map.removeLayer(this.marker);
                this.marker = null;
            }
            if (this.accuracyCircle && this.map) {
                this.map.removeLayer(this.accuracyCircle);
                this.accuracyCircle = null;
            }
        },

        switchMapLayer(mode) {
            if (!this.map) return;
            this.mapLayerMode = mode;
            if (mode === 'satellite') {
                this.map.removeLayer(this.streetLayer);
                this.satelliteLayer.addTo(this.map);
            } else {
                this.map.removeLayer(this.satelliteLayer);
                this.streetLayer.addTo(this.map);
            }
        },

        buildDynamicQuery() {
            const parts = [];
            const alamatEl = document.querySelector('textarea[name="alamat"]');
            const kelEl = document.getElementById('kelurahanSelect');
            const kecEl = document.getElementById('kecamatanSelect');
            const kabEl = document.getElementById('kabupatenSelect');

            const pickText = (el) => {
                if (!el || !el.value) return '';
                const opt = el.options[el.selectedIndex];
                return opt ? opt.text.trim() : '';
            };

            const kel = pickText(kelEl);
            const kec = pickText(kecEl);
            const kab = pickText(kabEl);
            if (kel) parts.push(kel);
            if (kec) parts.push(kec);
            if (kab) parts.push(kab);
            if (parts.length === 0 && alamatEl && alamatEl.value.trim()) {
                parts.push(alamatEl.value.trim());
            }
            if (parts.length > 0) parts.push('Indonesia');
            return parts.join(', ');
        },

        buildProgressiveQueries(rawQuery) {
            if (!rawQuery) return [];
            const cleaned = rawQuery.replace(/,\s*Indonesia$/i, '').trim();
            const parts = cleaned.split(',').map(s => s.trim()).filter(Boolean);
            const queries = [];
            for (let i = 0; i < parts.length; i++) {
                queries.push(parts.slice(i).join(', ') + ', Indonesia');
            }
            return queries;
        },

        async fetchSeededWilayahInfo(wilayahId) {
            if (!wilayahId) return null;
            try {
                const res = await fetch(`${this.searchApiUrl}?wilayah_id=${encodeURIComponent(wilayahId)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return null;
                const payload = await res.json();
                return (payload.data && payload.data.length > 0) ? payload.data[0] : null;
            } catch (e) {
                return null;
            }
        },

        async searchWilayahCombobox() {
            const q = this.comboQuery.trim();
            if (q.length < 2) {
                this.comboResults = [];
                this.comboOpen = false;
                return;
            }

            this.comboOpen = true;
            this.comboLoading = true;
            try {
                const res = await fetch(`${this.searchApiUrl}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (res.ok) {
                    const payload = await res.json();
                    this.comboResults = Array.isArray(payload.data) ? payload.data : [];
                } else {
                    this.comboResults = [];
                }
            } catch (e) {
                this.comboResults = [];
            } finally {
                this.comboLoading = false;
            }
        },

        async selectWilayahResult(item) {
            this.comboQuery = item.full_label || item.nama;
            this.comboOpen = false;
            await this.geocodeWithFallback(item.queries || [item.full_label + ', Indonesia'], item.fallback_coords || null, item.full_label || item.nama, true);
        },

        async submitComboboxSearch() {
            const q = this.comboQuery.trim();
            if (q.length < 2) return;

            if (this.comboResults.length > 0) {
                await this.selectWilayahResult(this.comboResults[0]);
                return;
            }

            await this.searchDirectOsm(q);
        },

        async searchDirectOsm(queryText) {
            this.comboOpen = false;
            const fullQ = /indonesia/i.test(queryText) ? queryText : `${queryText}, Indonesia`;
            await this.geocodeWithFallback([fullQ, queryText], null, queryText, true);
        },

        async cariWilayahDiPeta(showMessage = true) {
            if (!this.map) return;

            let queries = [];
            let fallbackCoords = null;
            let displayLabel = this.defaultQuery;

            // Integrasi data seeder master wilayah terlebih dahulu bila wilayah_id tersedia
            if (this.wilayahId) {
                const seeded = await this.fetchSeededWilayahInfo(this.wilayahId);
                if (seeded) {
                    queries = Array.isArray(seeded.queries) ? seeded.queries : [];
                    fallbackCoords = seeded.fallback_coords || null;
                    displayLabel = seeded.full_label || displayLabel;
                }
            }

            if (queries.length === 0) {
                const q = (this.dynamicSelectors ? this.buildDynamicQuery() : '') || this.defaultQuery;
                if (!q) {
                    if (showMessage) {
                        this.gpsError = true;
                        this.gpsMessage = 'Gunakan Combobox Pencarian Wilayah/Alamat di bawah atau klik langsung pada peta.';
                        this.focusCombobox();
                    }
                    return;
                }
                queries = this.buildProgressiveQueries(q);
                displayLabel = q;
            }

            await this.geocodeWithFallback(queries, fallbackCoords, displayLabel, showMessage);
        },

        async geocodeWithFallback(queries, fallbackCoords, displayLabel, showMessage = true) {
            if (!this.map) return;
            this.searchLoading = true;
            let found = false;

            try {
                for (let i = 0; i < queries.length; i++) {
                    const q = queries[i];
                    if (!q) continue;
                    try {
                        const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=id&q=${encodeURIComponent(q)}`;
                        const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                        if (res.ok) {
                            const results = await res.json();
                            if (results && results.length > 0) {
                                const lat = parseFloat(results[0].lat);
                                const lng = parseFloat(results[0].lon);
                                const zoomLevel = i === 0 ? 16 : (i === 1 ? 14 : 12);
                                this.map.setView([lat, lng], zoomLevel);
                                found = true;
                                if (showMessage) {
                                    this.gpsError = false;
                                    this.precisionBadge = i === 0 ? 'Peta OSM' : 'Area Sekitar';
                                    this.gpsMessage = `Peta dipusatkan ke "${q}". Klik tepat pada atap rumah warga untuk meletakkan pin.`;
                                }
                                break;
                            }
                        }
                    } catch (innerErr) {
                        // Lanjut ke fallback berikutnya bila request OSM gagal
                        break;
                    }
                }

                // Fallback terintegrasi: gunakan titik rata-rata rumah berkoordinat dari DB lokal di wilayah/induknya
                if (!found && fallbackCoords && this.isValidCoord(fallbackCoords.lat, fallbackCoords.lng)) {
                    this.map.setView([fallbackCoords.lat, fallbackCoords.lng], fallbackCoords.zoom || 15);
                    found = true;
                    if (showMessage) {
                        this.gpsError = false;
                        this.precisionBadge = 'Referensi DB';
                        this.gpsMessage = `Peta dipusatkan menggunakan referensi data wilayah "${fallbackCoords.source}". Silakan klik titik rumah pada peta.`;
                    }
                }

                if (!found && showMessage) {
                    this.gpsError = true;
                    this.precisionBadge = 'Cari Manual';
                    this.gpsMessage = `Area "${displayLabel}" tidak ditemukan otomatis. Silakan cari kelurahan/kecamatan/nama jalan pada Combobox di bawah atau klik peta secara manual.`;
                    this.focusCombobox();
                }
            } finally {
                this.searchLoading = false;
            }
        },

        stopWatch() {
            if (this.watchId !== null && navigator.geolocation) {
                navigator.geolocation.clearWatch(this.watchId);
                this.watchId = null;
            }
            if (this.timeoutTimer !== null) {
                clearTimeout(this.timeoutTimer);
                this.timeoutTimer = null;
            }
            this.gpsLoading = false;
        },

        ambilGPS() {
            if (!navigator.geolocation) {
                this.gpsError = true;
                this.showGpsGuide = true;
                this.gpsMessage = 'Browser tidak mendukung GPS otomatis. Gunakan Combobox pencarian atau klik langsung pada peta di bawah.';
                return;
            }

            if (window.isSecureContext === false) {
                this.isInsecureHttp = true;
                this.gpsError = true;
                this.showGpsGuide = true;
                this.precisionBadge = 'Butuh HTTPS';
                this.gpsMessage = 'Browser membatasi GPS otomatis pada koneksi HTTP non-HTTPS. Ikuti panduan langkah di bawah untuk mengaktifkan HTTPS, atau gunakan pencarian wilayah / klik peta.';
                return;
            }

            this.stopWatch();
            this.pinPinnedManually = false;
            this.gpsLoading = true;
            this.gpsError = false;
            this.showGpsGuide = false;
            this.bestAccuracy = null;
            this.precisionBadge = '';
            this.gpsMessage = 'Meminta izin lokasi & mengunci sinyal GPS...';

            this.timeoutTimer = setTimeout(() => {
                if (this.watchId !== null) {
                    const finalAcc = this.bestAccuracy;
                    this.stopWatch();
                    if (finalAcc !== null && !this.pinPinnedManually) {
                        this.gpsError = finalAcc >= 10;
                        this.precisionBadge = finalAcc < 10 ? `±${finalAcc.toFixed(1)}m` : `±${Math.round(finalAcc)}m`;
                        this.gpsMessage = finalAcc < 10
                            ? `Koordinat presisi tinggi terkunci (akurasi ±${finalAcc.toFixed(1)} meter).`
                            : `Lokasi terdeteksi (±${Math.round(finalAcc)}m). Geser pin pada peta di bawah tepat ke atap rumah untuk mengunci titik presisi.`;
                    } else if (finalAcc === null) {
                        this.gpsError = true;
                        this.showGpsGuide = true;
                        this.precisionBadge = 'Timeout GPS';
                        this.gpsMessage = 'Sinyal GPS perangkat belum merespons. Periksa panduan di bawah, atau cari lokasi melalui Combobox / klik langsung pada peta.';
                    }
                }
            }, 8000);

            this.watchId = navigator.geolocation.watchPosition(
                (pos) => {
                    if (this.pinPinnedManually) return;
                    const acc = pos.coords.accuracy;

                    if (this.bestAccuracy === null || acc < this.bestAccuracy) {
                        this.bestAccuracy = acc;
                        const lat = pos.coords.latitude;
                        const lng = pos.coords.longitude;
                        this.latitude = lat.toFixed(7);
                        this.longitude = lng.toFixed(7);

                        if (this.map) {
                            this.map.setView([lat, lng], 18);
                            this.placeOrMovePin(lat, lng, false);
                            if (this.accuracyCircle) {
                                this.map.removeLayer(this.accuracyCircle);
                            }
                            this.accuracyCircle = L.circle([lat, lng], {
                                radius: acc,
                                color: '#2563eb',
                                fillColor: '#3b82f6',
                                fillOpacity: 0.12,
                                weight: 1,
                            }).addTo(this.map);
                        }
                    }

                    if (acc < 10) {
                        this.stopWatch();
                        this.gpsError = false;
                        this.precisionBadge = `±${acc.toFixed(1)}m`;
                        this.gpsMessage = `Presisi tinggi tercapai (< 10m): koordinat terkunci dengan akurasi ±${acc.toFixed(1)} meter.`;
                    } else {
                        this.gpsError = true;
                        this.precisionBadge = `±${Math.round(this.bestAccuracy)}m`;
                        this.gpsMessage = `Lokasi terdeteksi (±${Math.round(this.bestAccuracy)}m). Geser pin pada peta tepat ke atap rumah jika perlu.`;
                    }
                },
                (err) => {
                    this.stopWatch();
                    this.gpsError = true;
                    this.showGpsGuide = true;
                    this.precisionBadge = err.code === 1 ? 'Izin Ditolak' : 'Mode Peta';
                    this.gpsMessage = err.code === 1
                        ? 'Izin GPS ditolak browser (atau koneksi belum HTTPS). Ikuti panduan langkah di bawah, atau gunakan Combobox pencarian / klik peta.'
                        : 'GPS perangkat tidak tersedia (' + err.message + '). Silakan gunakan Combobox pencarian wilayah atau klik titik rumah langsung pada peta.';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    };
};
</script>
@endonce
