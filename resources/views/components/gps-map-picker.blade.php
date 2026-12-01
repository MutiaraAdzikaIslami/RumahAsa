@props([
    'latitude' => '',
    'longitude' => '',
    'defaultQuery' => '',
    'title' => 'Koordinat GPS Lokasi Rumah',
    'subtitle' => 'Klik Akses GPS untuk mengambil lokasi perangkat, atau klik langsung pada peta satelit untuk menandai atap rumah warga.',
    'badge' => 'Presisi < 10m',
    'dynamicSelectors' => false,
])

@once
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
@endonce

<div
    class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs"
    data-lat="{{ $latitude }}"
    data-lng="{{ $longitude }}"
    data-query="{{ $defaultQuery }}"
    data-dynamic="{{ $dynamicSelectors ? '1' : '0' }}"
    x-data="raGpsMapPicker($el.dataset.lat, $el.dataset.lng, $el.dataset.query, $el.dataset.dynamic === '1')"
    x-init="initMap()"
>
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
        class="mb-3 px-3.5 py-2.5 rounded-lg text-xs font-medium flex items-center justify-between gap-2"
        :class="gpsError ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'"
    >
        <span x-text="gpsMessage"></span>
        <span x-show="precisionBadge" class="font-mono font-bold shrink-0" x-text="precisionBadge"></span>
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
        <div x-ref="miniMap" class="w-full h-64 rounded-xl border border-slate-300 z-0 overflow-hidden bg-slate-100"></div>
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
window.raGpsMapPicker = function(initialLat, initialLng, defaultQuery, dynamicSelectors) {
    return {
        latitude: initialLat ? String(initialLat).trim() : '',
        longitude: initialLng ? String(initialLng).trim() : '',
        defaultQuery: defaultQuery || '',
        dynamicSelectors: !!dynamicSelectors,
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
                } else if (this.defaultQuery) {
                    this.geocodeAndCenter(this.defaultQuery, false);
                }

                // Pastikan ukuran peta akurat setelah transisi layout selesai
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

        async cariWilayahDiPeta() {
            const q = (this.dynamicSelectors ? this.buildDynamicQuery() : '') || this.defaultQuery;
            if (!q) {
                this.gpsError = true;
                this.gpsMessage = 'Pilih wilayah (Kabupaten/Kecamatan/Kelurahan) terlebih dahulu atau klik langsung pada peta.';
                return;
            }
            await this.geocodeAndCenter(q, true);
        },

        async geocodeAndCenter(query, showMessage = true) {
            if (!query || !this.map) return;
            this.searchLoading = true;
            try {
                const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`;
                const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    const results = await res.json();
                    if (results && results.length > 0) {
                        const lat = parseFloat(results[0].lat);
                        const lng = parseFloat(results[0].lon);
                        this.map.setView([lat, lng], 15);
                        if (showMessage) {
                            this.gpsError = false;
                            this.precisionBadge = '';
                            this.gpsMessage = `Peta dipusatkan ke area "${query}". Klik tepat pada lokasi rumah untuk meletakkan pin.`;
                        }
                    } else if (showMessage) {
                        this.gpsError = true;
                        this.gpsMessage = `Area "${query}" tidak ditemukan otomatis. Silakan geser peta dan klik lokasi rumah secara manual.`;
                    }
                }
            } catch (e) {
                if (showMessage) {
                    this.gpsError = true;
                    this.gpsMessage = 'Pencarian peta sedang tidak dapat dijangkau. Silakan klik langsung pada peta untuk menandai titik rumah.';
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
                this.gpsMessage = 'Browser tidak mendukung GPS otomatis. Silakan klik langsung pada peta di bawah untuk menandai lokasi rumah.';
                return;
            }

            if (window.isSecureContext === false) {
                this.gpsError = true;
                this.precisionBadge = 'Mode Peta';
                this.gpsMessage = 'Browser membatasi GPS otomatis pada koneksi HTTP non-HTTPS. Klik "Cari di Peta" lalu klik tepat di lokasi rumah pada peta di bawah.';
                return;
            }

            this.stopWatch();
            this.pinPinnedManually = false;
            this.gpsLoading = true;
            this.gpsError = false;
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
                    this.precisionBadge = 'Mode Peta';
                    this.gpsMessage = err.code === 1
                        ? 'Izin GPS ditolak browser (atau koneksi belum HTTPS). Silakan klik "Cari di Peta" lalu klik titik rumah langsung pada peta di bawah.'
                        : 'GPS perangkat tidak tersedia (' + err.message + '). Silakan klik titik rumah langsung pada peta di bawah.';
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }
    };
};
</script>
@endonce
