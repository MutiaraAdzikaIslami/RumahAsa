<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <link rel="icon" type="image/svg+xml" href="{{ asset('logo.svg') }}">
    <title>{{ config('app.name', 'RumahAsa') }} — @yield('title', 'Dashboard')</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        forest: {
                            DEFAULT: '#1D4034',
                            light: '#2A5244',
                            dark: '#152C23',
                            accent: '#3E6B5A',
                            50: '#EEF5F1',
                            100: '#D6E6DE',
                            200: '#B0CEBF',
                            300: '#84B19C',
                            400: '#589378',
                            500: '#3B785D',
                            600: '#2D604A',
                            700: '#244E3C',
                            800: '#1D4034',
                            900: '#152E25',
                            950: '#0C1C16',
                        },
                        cream: {
                            DEFAULT: '#F2EFE8',
                            light: '#FFFFFF',
                            dark: '#E8E4DC',
                            50: '#FAF9F6',
                            100: '#F2EFE8',
                            200: '#E6E2D8',
                        },
                        terracotta: { DEFAULT: '#E8B87D', light: '#F0C99A' },
                        gold: {
                            400: '#E8B87D',
                            500: '#D49A55',
                            600: '#B87A35',
                        },
                        clay: {
                            100: '#F7EFE5',
                            600: '#9A5B25',
                        },
                    },
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }

        /* ===================================================================== */
        /* STANDAR ANIMASI & TRANSISI RUMAHASA (KONSISTEN DI SELURUH ROLE)       */
        /* ===================================================================== */
        @keyframes raFadeSlideUp {
            0% {
                opacity: 0;
                transform: translateY(10px);
            }
            100% {
                opacity: 1;
                transform: none;
            }
        }

        @keyframes raCardPop {
            0% {
                opacity: 0;
                transform: translateY(8px) scale(0.99);
            }
            100% {
                opacity: 1;
                transform: none;
            }
        }

        @keyframes raPulseSubtle {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.18); opacity: 0.78; }
        }

        /* Halaman utama masuk secara halus */
        .ra-page-container > *,
        .ra-page-enter {
            animation: raFadeSlideUp 0.36s cubic-bezier(0.22, 1, 0.36, 1) both;
        }

        /* Staggered animation untuk grid kartu ringkasan di semua dashboard & halaman */
        .ra-page-container .grid > div,
        .ra-page-container .grid > a,
        .ra-stagger > * {
            animation: raCardPop 0.38s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .ra-page-container .grid > :nth-child(1) { animation-delay: 0.02s; }
        .ra-page-container .grid > :nth-child(2) { animation-delay: 0.05s; }
        .ra-page-container .grid > :nth-child(3) { animation-delay: 0.08s; }
        .ra-page-container .grid > :nth-child(4) { animation-delay: 0.11s; }
        .ra-page-container .grid > :nth-child(5) { animation-delay: 0.14s; }
        .ra-page-container .grid > :nth-child(6) { animation-delay: 0.17s; }
        .ra-page-container .grid > :nth-child(7) { animation-delay: 0.20s; }
        .ra-page-container .grid > :nth-child(8) { animation-delay: 0.23s; }

        /* Hover elevation pada kartu di seluruh halaman */
        .ra-card-hover,
        .ra-page-container .bg-white.rounded-2xl,
        .ra-page-container .bg-white.rounded-xl,
        .ra-page-container .bg-white.rounded-3xl {
            transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1),
                        box-shadow 0.22s cubic-bezier(0.22, 1, 0.36, 1),
                        border-color 0.22s ease;
        }
        .ra-card-hover:hover,
        .ra-page-container a.bg-white.rounded-2xl:hover,
        .ra-page-container .grid > div.bg-white.rounded-xl:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -6px rgba(29, 64, 52, 0.09), 0 4px 10px -4px rgba(29, 64, 52, 0.05);
        }

        /* Micro-interaction tombol */
        .ra-btn-press,
        .ra-page-container button,
        .ra-page-container a.rounded-xl {
            transition: transform 0.16s cubic-bezier(0.22, 1, 0.36, 1),
                        background-color 0.18s ease,
                        box-shadow 0.18s ease,
                        border-color 0.18s ease;
        }
        .ra-btn-press:active,
        .ra-page-container button:active,
        .ra-page-container a.rounded-xl:active {
            transform: scale(0.97);
        }

        /* Animasi baris tabel */
        .ra-page-container tbody tr {
            transition: background-color 0.16s ease, transform 0.16s ease;
        }

        /* Menu navigasi sidebar kiri */
        .ra-nav-link {
            transition: background-color 0.18s ease, transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), color 0.18s ease;
        }
        .ra-nav-link:hover {
            transform: translateX(3px);
        }

        /* Indikator lonceng notifikasi */
        .ra-bell-dot {
            animation: raPulseSubtle 2.4s infinite ease-in-out;
        }

        @media (prefers-reduced-motion: reduce) {
            *, ::before, ::after {
                animation-duration: 0.01ms !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body class="h-full bg-cream font-sans"
      x-data="{ openHelpModal: false, mobileNavOpen: false }"
      @keydown.escape.window="openHelpModal = false; mobileNavOpen = false"
      :class="{ 'overflow-hidden lg:overflow-auto': mobileNavOpen }">
    @php
        $currUser = auth()->user();
        $currRoleKode = $currUser?->role?->kode;
        $unitTitle = match ($currRoleKode) {
            'surveyor'    => 'Survei Lapangan',
            'verifikator' => 'Verifikator Wilayah',
            'admin'       => 'Administrasi Sistem',
            'pimpinan'    => 'Monitoring Eksekutif',
            default       => 'Petugas RumahAsa',
        };
        $unitBadge = match ($currRoleKode) {
            'surveyor'    => 'SA',
            'verifikator' => 'VF',
            'admin'       => 'AD',
            'pimpinan'    => 'PM',
            default       => 'RA',
        };
        $wilayahSidebarLabel = $currUser?->wilayah
            ? $currUser->wilayah->namaWilayahTugasSidebar()
            : ($currRoleKode === 'admin' ? 'Akses Penuh' : 'Seluruh Wilayah');
        $antreanDiajukanCount = \App\Models\RumahWarga::where('status', \App\Models\RumahWarga::STATUS_DIAJUKAN)->count();
    @endphp

    <div class="min-h-screen flex">
        {{-- Sidebar Desktop (>= 1024px) --}}
        <aside id="desktop-sidebar" class="w-64 bg-forest text-white flex-shrink-0 hidden lg:flex flex-col">
            @include('layouts.partials.sidebar-content', ['isDrawer' => false])
        </aside>

        {{-- SCRUM-206: Backdrop & Drawer Navigasi Responsif (< 1024px / Mobile & Browser Sempit) --}}
        <div x-show="mobileNavOpen"
             x-cloak
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @click="mobileNavOpen = false"
             class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-[1px] lg:hidden"
             aria-hidden="true"></div>

        <aside id="mobile-nav-drawer"
               x-show="mobileNavOpen"
               x-cloak
               x-transition:enter="transition ease-out duration-250 transform"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-200 transform"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] bg-forest text-white flex flex-col shadow-2xl lg:hidden"
               aria-label="Menu navigasi mobile">
            @include('layouts.partials.sidebar-content', ['isDrawer' => true])
        </aside>

        <main class="flex-1 min-w-0 overflow-x-auto">
            <div class="bg-cream/95 backdrop-blur-xs border-b border-cream-dark px-4 sm:px-6 lg:px-8 py-3.5 sm:py-4 flex items-center justify-between gap-3 sticky top-0 z-20">
                <div class="flex items-center gap-2.5 min-w-0">
                    {{-- Tombol Hamburger 3 Garis (< 1024px) --}}
                    <button type="button"
                            id="mobile-nav-toggle"
                            @click="mobileNavOpen = !mobileNavOpen"
                            :aria-expanded="mobileNavOpen ? 'true' : 'false'"
                            aria-controls="mobile-nav-drawer"
                            aria-label="Buka menu navigasi"
                            class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-forest text-white hover:bg-forest-light shadow-xs transition shrink-0 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>

                    <div class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 min-w-0">
                        <a href="{{ route('dashboard') }}" class="flex items-center gap-1.5 shrink-0 lg:hidden">
                            <img src="{{ asset('logo.svg') }}" alt="RumahAsa" class="w-6 h-6">
                            <span class="font-extrabold text-forest">Rumah<span class="text-terracotta">Asa</span></span>
                        </a>
                        <span class="hidden lg:inline shrink-0">RumahAsa</span>
                        <i data-lucide="chevron-right" class="w-3.5 h-3.5 shrink-0"></i>
                        <span class="font-bold text-slate-900 truncate">@yield('title', 'Dashboard')</span>
                    </div>
                </div>

                {{-- Kanan Header: Pencarian Data Rumah + Pop-up Lonceng Notifikasi + Pop-up Menu Profil --}}
                <div class="flex items-center gap-3">
                    <form method="GET" action="{{ $currRoleKode === 'pimpinan' ? route('bantuan.rekap') : route('rumah.index') }}" class="relative hidden sm:block w-64 lg:w-72">
                        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="{{ $currRoleKode === 'pimpinan' ? 'Cari penerima dana...' : 'Cari data rumah...' }}"
                            class="w-full pl-9 pr-4 py-2 rounded-xl bg-white border border-slate-200/90 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-forest/30 focus:border-forest transition"
                        >
                    </form>

                    {{-- Pop-up Lonceng Notifikasi --}}
                    <div x-data="{ openNotif: false }" class="relative">
                        <button type="button"
                                @click="openNotif = !openNotif"
                                class="relative w-10 h-10 rounded-xl bg-white border border-slate-200/90 flex items-center justify-center text-slate-700 hover:bg-slate-50 transition ra-btn-press">
                            <i data-lucide="bell" class="w-4 h-4"></i>
                            <span class="w-2 h-2 rounded-full bg-amber-500 absolute top-2 right-2.5 ra-bell-dot"></span>
                        </button>
                        <div x-show="openNotif"
                             @click.away="openNotif = false"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-xl border border-slate-200 p-4 z-50 text-xs space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                                <span class="font-extrabold text-slate-900">Notifikasi Sistem</span>
                                <span class="text-[10px] font-bold text-forest bg-emerald-50 border border-emerald-200/60 px-2 py-0.5 rounded-full">Aktif</span>
                            </div>

                            <div class="space-y-2.5">
                                @if ($currRoleKode === 'verifikator')
                                    <a href="{{ route('verifikator.survei.index') }}" class="flex items-start gap-2.5 p-2.5 rounded-xl bg-amber-50/70 hover:bg-amber-50 border border-amber-200/60 transition">
                                        <i data-lucide="clipboard-check" class="w-4 h-4 text-amber-700 flex-shrink-0 mt-0.5"></i>
                                        <div>
                                            <p class="font-bold text-slate-900">{{ $antreanDiajukanCount }} Pengajuan Menunggu Review</p>
                                            <p class="text-[11px] text-slate-600 mt-0.5">Klik untuk membuka antrean verifikasi kelayakan survei.</p>
                                        </div>
                                    </a>
                                    <a href="{{ route('bantuan.index', ['mode' => 'progres']) }}" class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50 hover:bg-slate-100/80 border border-slate-200/60 transition">
                                        <i data-lucide="building-2" class="w-4 h-4 text-forest flex-shrink-0 mt-0.5"></i>
                                        <div>
                                            <p class="font-bold text-slate-900">Monitoring Progres Renovasi</p>
                                            <p class="text-[11px] text-slate-600 mt-0.5">Pantau laporan progres 100% yang siap ditetapkan Selesai.</p>
                                        </div>
                                    </a>
                                @elseif ($currRoleKode === 'surveyor')
                                    <a href="{{ route('rumah.index') }}" class="flex items-start gap-2.5 p-2.5 rounded-xl bg-emerald-50/70 hover:bg-emerald-50 border border-emerald-200/60 transition">
                                        <i data-lucide="map-pin" class="w-4 h-4 text-forest flex-shrink-0 mt-0.5"></i>
                                        <div>
                                            <p class="font-bold text-slate-900">Wilayah Tugas: {{ $wilayahSidebarLabel }}</p>
                                            <p class="text-[11px] text-slate-600 mt-0.5">Pastikan 7 komponen survei dan foto dokumentasi lapangan terisi lengkap.</p>
                                        </div>
                                    </a>
                                @else
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/60">
                                        <p class="font-bold text-slate-900">Cakupan Akses: {{ $wilayahSidebarLabel }}</p>
                                        <p class="text-[11px] text-slate-600 mt-0.5">Seluruh aktivitas tercatat secara otomatis di Audit Log sistem.</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Pop-up Dropdown Menu Profil Petugas --}}
                    <div x-data="{ openProfileMenu: false }" class="relative">
                        <button type="button"
                                @click="openProfileMenu = !openProfileMenu"
                                class="flex items-center gap-2.5 pl-1 pr-2.5 py-1 rounded-xl hover:bg-white/80 transition ra-btn-press text-left">
                            <div class="w-10 h-10 rounded-xl bg-forest text-white flex items-center justify-center text-xs font-extrabold shadow-xs">
                                {{ strtoupper(substr($currUser?->nama, 0, 2)) }}
                            </div>
                            <div class="text-xs hidden sm:block">
                                <p class="font-bold text-slate-900 leading-tight">{{ $currUser?->nama }}</p>
                                <p class="text-[11px] text-slate-500 mt-0.5">{{ $currUser?->role?->nama }}</p>
                            </div>
                            <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-slate-400 hidden sm:block transition-transform duration-200" :class="openProfileMenu ? 'rotate-180' : ''"></i>
                        </button>

                        <div x-show="openProfileMenu"
                             @click.away="openProfileMenu = false"
                             x-cloak
                             x-transition:enter="transition ease-out duration-200"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-150"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute right-0 mt-2 w-64 bg-white rounded-2xl shadow-xl border border-slate-200 p-3 z-50 text-xs space-y-2">
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                                <p class="font-extrabold text-slate-900 truncate">{{ $currUser?->nama }}</p>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5">{{ $currUser?->email ?: ($currUser?->username . '@rumahasa.go.id') }}</p>
                                <span class="inline-flex items-center mt-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-forest border border-emerald-200/70">
                                    {{ $currUser?->role?->nama }} &middot; {{ $wilayahSidebarLabel }}
                                </span>
                            </div>

                            <div class="space-y-1">
                                <a href="{{ route('password.change') }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-semibold transition">
                                    <i data-lucide="user" class="w-4 h-4 text-forest"></i>
                                    <span>Profil Saya</span>
                                </a>
                                <a href="{{ route('password.change', ['ubah' => 1]) }}" class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-slate-700 hover:bg-slate-100 font-semibold transition">
                                    <i data-lucide="key-round" class="w-4 h-4 text-forest"></i>
                                    <span>Ubah Password</span>
                                </a>
                            </div>

                            <div class="pt-1 border-t border-slate-100">
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl text-rose-600 hover:bg-rose-50 font-bold transition">
                                        <i data-lucide="log-out" class="w-4 h-4"></i>
                                        <span>Keluar</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="p-4 sm:p-6 lg:p-8 ra-page-container">
                @if (session('success'))
                    <div data-flash-banner="success"
                         data-auto-dismiss="5000"
                         x-data="{ show: true }"
                         x-init="setTimeout(() => show = false, 5000)"
                         x-show="show"
                         x-transition:leave="transition ease-in duration-300"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="mb-4 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup notifikasi"
                                class="text-green-600/70 hover:text-green-900 p-1 rounded-lg transition shrink-0 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
                @if (session('warning'))
                    <div data-flash-banner="warning"
                         data-auto-dismiss="5000"
                         x-data="{ show: true }"
                         x-init="setTimeout(() => show = false, 5000)"
                         x-show="show"
                         x-transition:leave="transition ease-in duration-300"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="mb-4 p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 text-sm flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <i data-lucide="alert-triangle" class="w-5 h-5 shrink-0"></i>
                            <span>{{ session('warning') }}</span>
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup notifikasi"
                                class="text-amber-600/70 hover:text-amber-900 p-1 rounded-lg transition shrink-0 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
                @if (session('error'))
                    <div data-flash-banner="error"
                         data-auto-dismiss="5000"
                         x-data="{ show: true }"
                         x-init="setTimeout(() => show = false, 5000)"
                         x-show="show"
                         x-transition:leave="transition ease-in duration-300"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 -translate-y-2"
                         class="mb-4 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-sm flex items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <i data-lucide="x-circle" class="w-5 h-5 shrink-0"></i>
                            <span>{{ session('error') }}</span>
                        </div>
                        <button type="button" @click="show = false" aria-label="Tutup notifikasi"
                                class="text-rose-600/70 hover:text-rose-900 p-1 rounded-lg transition shrink-0 cursor-pointer">
                            <i data-lucide="x" class="w-4 h-4"></i>
                        </button>
                    </div>
                @endif
                @yield('content')
            </div>
        </main>
    </div>

    {{-- ======================================================================= --}}
    {{-- MODAL POP-UP: BUTUH BANTUAN? HUBUNGI ADMIN WILAYAH                      --}}
    {{-- ======================================================================= --}}
    <div x-show="openHelpModal"
         x-cloak
         x-transition.opacity.duration.200ms
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
        <div @click.away="openHelpModal = false"
             x-show="openHelpModal"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95 translate-y-2"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-95 translate-y-2"
             class="bg-white rounded-3xl border border-slate-200 max-w-md w-full p-7 shadow-2xl space-y-5">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-forest flex items-center justify-center flex-shrink-0">
                        <i data-lucide="shield-question" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <h3 class="text-lg font-extrabold text-slate-900">Pusat Bantuan Petugas</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Panduan layanan &amp; kontak Admin Wilayah RumahAsa.</p>
                    </div>
                </div>
                <button type="button" @click="openHelpModal = false" class="text-slate-400 hover:text-slate-600">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>

            <div class="space-y-3 text-xs text-slate-600">
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/70 space-y-1">
                    <p class="font-extrabold text-slate-900">Kontak Admin Wilayah</p>
                    <p>Email: <span class="font-semibold text-forest">helpdesk@rumahasa.go.id</span></p>
                    <p>Layanan Teknis: <span class="font-semibold text-slate-800">Senin–Jumat, 08.00–16.00 WIB</span></p>
                </div>

                <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/70 space-y-1 text-emerald-950">
                    <p class="font-bold">Hak Akses &amp; Alur Kerja ({{ $currUser?->role?->nama }})</p>
                    <p class="text-[11px] text-emerald-800 leading-relaxed">
                        @if ($currRoleKode === 'verifikator')
                            Verifikator meninjau pengajuan survei secara manual, mencatat penyaluran bantuan pada halaman Detail Penerima Bantuan, dan menetapkan status Selesai pada halaman Review Penyelesaian Renovasi saat progres mencapai 100%.
                        @elseif ($currRoleKode === 'surveyor')
                            Surveyor mengisi 7 komponen kelayakan rumah beserta foto bukti di wilayah tugasnya, serta melaporkan progres renovasi secara berkala.
                        @elseif ($currRoleKode === 'pimpinan')
                            Pimpinan memantau sebaran heatmap status rumah serta mengekspor laporan Rekap Dana Bantuan per triwulan (Excel/PDF).
                        @else
                            Admin mengelola data rumah awal, master wilayah berjenjang, manajemen akun petugas, dan memantau Audit Log sistem.
                        @endif
                    </p>
                </div>
            </div>

            <div class="flex items-center justify-end pt-1">
                <button type="button"
                        @click="openHelpModal = false"
                        class="px-5 py-2.5 rounded-xl bg-forest hover:bg-forest-light text-white text-xs font-bold shadow-sm transition ra-btn-press">
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    @stack('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            lucide.createIcons();
            if (window.raAutoCombobox) {
                window.raAutoCombobox.init();
            }
        });

        /**
         * Auto-Combobox Global RumahAsa:
         * Secara otomatis mengubah setiap elemen <select> yang memiliki > 10 data isian
         * menjadi Combobox searchable (bisa diketik lalu muncul pilihan cocok) pada seluruh panel role.
         * Tetap menjaga elemen <select> asli tersinkron penuh (form submit, onchange, Alpine x-model, disabled).
         */
        window.raAutoCombobox = (function() {
            const THRESHOLD = 10;
            const instances = new WeakMap();

            function countDataOptions(select) {
                let count = 0;
                for (let i = 0; i < select.options.length; i++) {
                    const opt = select.options[i];
                    if (opt.value !== '' && !opt.disabled) {
                        count++;
                    }
                }
                return count;
            }

            function getSelectedLabel(select) {
                const opt = select.options[select.selectedIndex];
                return opt ? opt.text.trim() : '';
            }

            function toggleSiblingDecorativeIcon(select, hide) {
                const parent = select.parentElement;
                if (!parent) return;
                parent.querySelectorAll('svg[data-lucide="chevron-down"], i[data-lucide="chevron-down"]').forEach(el => {
                    if (!el.closest('.ra-combobox-wrapper')) {
                        el.style.display = hide ? 'none' : '';
                    }
                });
            }

            function destroyInstance(select) {
                const inst = instances.get(select);
                if (!inst) return;
                if (inst.closeDropdown) {
                    inst.closeDropdown(false);
                }
                if (inst.docClickHandler) {
                    document.removeEventListener('click', inst.docClickHandler);
                }
                if (inst.dropdown && inst.dropdown.parentNode) {
                    inst.dropdown.parentNode.removeChild(inst.dropdown);
                }
                if (inst.wrapper && inst.wrapper.parentNode) {
                    inst.wrapper.parentNode.removeChild(inst.wrapper);
                }
                select.style.display = inst.origDisplay || '';
                select.removeAttribute('data-ra-combobox-active');
                toggleSiblingDecorativeIcon(select, false);
                instances.delete(select);
            }

            function createOrSync(select) {
                if (!select || select.tagName !== 'SELECT' || select.multiple || select.hasAttribute('data-no-combobox')) {
                    return;
                }

                const dataCount = countDataOptions(select);
                const existing = instances.get(select);

                if (dataCount <= THRESHOLD) {
                    if (existing) destroyInstance(select);
                    return;
                }

                if (existing) {
                    existing.syncFromSelect();
                    return;
                }

                const origDisplay = select.style.display;
                select.style.display = 'none';
                select.setAttribute('data-ra-combobox-active', '1');
                toggleSiblingDecorativeIcon(select, true);

                const wrapper = document.createElement('div');
                wrapper.className = 'ra-combobox-wrapper relative w-full';

                const isCompact = select.className.includes('text-xs');
                const isTransparent = select.className.includes('bg-transparent');
                const leftPadMatch = select.className.match(/\bpl-(9|10|11|12)\b/);
                const leftPadClass = leftPadMatch ? leftPadMatch[0] : 'pl-3';
                const inputBox = document.createElement('div');
                inputBox.className = 'relative flex items-center w-full';

                const input = document.createElement('input');
                input.type = 'text';
                input.autocomplete = 'off';
                input.setAttribute('role', 'combobox');
                input.setAttribute('aria-autocomplete', 'list');
                input.setAttribute('aria-expanded', 'false');
                input.className = isTransparent
                    ? 'w-full text-xs font-semibold text-slate-700 bg-transparent pr-7 py-0.5 focus:outline-none placeholder-slate-400 disabled:text-slate-400 disabled:cursor-not-allowed'
                    : (isCompact
                        ? `w-full ${leftPadClass} pr-8 py-2 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-forest/25 focus:border-forest placeholder-slate-400 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed`
                        : `w-full ${leftPadClass} pr-8 py-2 text-sm text-slate-800 bg-white border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-forest/25 focus:border-forest placeholder-slate-400 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed`);

                const toggleBtn = document.createElement('button');
                toggleBtn.type = 'button';
                toggleBtn.tabIndex = -1;
                toggleBtn.setAttribute('aria-label', 'Buka daftar pilihan');
                toggleBtn.className = 'absolute right-2 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-0.5 cursor-pointer disabled:cursor-not-allowed';
                toggleBtn.innerHTML = '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>';

                const dropdown = document.createElement('div');
                dropdown.setAttribute('data-ra-combobox-portal', '1');
                dropdown.style.zIndex = '9999';
                dropdown.className = 'hidden fixed bg-white border border-slate-200 rounded-xl shadow-2xl overflow-y-auto py-1 text-left';

                inputBox.appendChild(input);
                inputBox.appendChild(toggleBtn);
                wrapper.appendChild(inputBox);
                select.insertAdjacentElement('afterend', wrapper);
                document.body.appendChild(dropdown);

                let isOpen = false;
                let activeIndex = -1;
                let filteredOptions = [];
                let repositionRaf = null;

                function repositionDropdown() {
                    if (!isOpen) return;
                    if (!document.body.contains(inputBox)) {
                        closeDropdown(false);
                        return;
                    }
                    const rect = inputBox.getBoundingClientRect();
                    if (rect.width === 0 && rect.height === 0) {
                        closeDropdown(false);
                        return;
                    }

                    const viewportW = window.innerWidth;
                    const viewportH = window.innerHeight;
                    const dropWidth = Math.max(rect.width, 180);
                    const leftPos = Math.min(Math.max(8, rect.left), Math.max(8, viewportW - dropWidth - 8));
                    const spaceBelow = viewportH - rect.bottom - 12;
                    const spaceAbove = rect.top - 12;

                    dropdown.style.left = `${leftPos}px`;
                    dropdown.style.width = `${dropWidth}px`;

                    if (spaceBelow >= 200 || spaceBelow >= spaceAbove) {
                        dropdown.style.top = `${rect.bottom + 4}px`;
                        dropdown.style.bottom = 'auto';
                        dropdown.style.maxHeight = `${Math.min(240, Math.max(120, spaceBelow))}px`;
                    } else {
                        dropdown.style.top = 'auto';
                        dropdown.style.bottom = `${viewportH - rect.top + 4}px`;
                        dropdown.style.maxHeight = `${Math.min(240, Math.max(120, spaceAbove))}px`;
                    }
                }

                function scheduleReposition() {
                    if (!isOpen) return;
                    if (repositionRaf) cancelAnimationFrame(repositionRaf);
                    repositionRaf = requestAnimationFrame(() => {
                        repositionRaf = null;
                        repositionDropdown();
                    });
                }

                function syncFromSelect() {
                    const firstOpt = select.options[0];
                    const placeholderText = (firstOpt && firstOpt.value === '') ? firstOpt.text.trim() : 'Ketik untuk mencari...';
                    input.placeholder = placeholderText;
                    input.disabled = select.disabled;
                    toggleBtn.disabled = select.disabled;
                    if (!isOpen) {
                        input.value = select.value !== '' ? getSelectedLabel(select) : '';
                    }
                }

                function renderList(filterText) {
                    const q = (filterText || '').trim().toLowerCase();
                    filteredOptions = [];
                    for (let i = 0; i < select.options.length; i++) {
                        const opt = select.options[i];
                        if (opt.disabled) continue;
                        const label = opt.text.trim();
                        if (!q || label.toLowerCase().includes(q)) {
                            filteredOptions.push({ value: opt.value, label: label });
                        }
                    }

                    dropdown.innerHTML = '';
                    activeIndex = -1;

                    if (filteredOptions.length === 0) {
                        const empty = document.createElement('div');
                        empty.className = 'px-3 py-2.5 text-xs text-slate-400 italic';
                        empty.textContent = `Tidak ditemukan pilihan untuk "${filterText.trim()}"`;
                        dropdown.appendChild(empty);
                        return;
                    }

                    const limit = 120;
                    const visible = filteredOptions.slice(0, limit);
                    visible.forEach((item, idx) => {
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        const isSelected = String(select.value) === String(item.value);
                        btn.className = `ra-cb-opt w-full text-left px-3 py-2 text-xs flex items-center justify-between gap-2 transition cursor-pointer ${isSelected ? 'bg-emerald-50 text-forest font-bold' : 'text-slate-700 hover:bg-slate-50'}`;
                        btn.dataset.idx = String(idx);
                        btn.innerHTML = `<span class="truncate"></span>${isSelected ? '<span class="text-emerald-700 text-[10px] font-bold shrink-0">&#10003;</span>' : ''}`;
                        btn.querySelector('span').textContent = item.label;
                        btn.addEventListener('mousedown', (e) => {
                            e.preventDefault();
                            selectOption(item);
                        });
                        dropdown.appendChild(btn);
                    });

                    if (filteredOptions.length > limit) {
                        const more = document.createElement('div');
                        more.className = 'px-3 py-1.5 text-[11px] text-slate-400 border-t border-slate-100 bg-slate-50/70';
                        more.textContent = `Menampilkan ${limit} dari ${filteredOptions.length} pilihan — ketik lebih spesifik untuk mempersempit.`;
                        dropdown.appendChild(more);
                    }
                }

                function openDropdown(clearForSearch = false) {
                    if (select.disabled) return;
                    isOpen = true;
                    input.setAttribute('aria-expanded', 'true');
                    dropdown.classList.remove('hidden');
                    if (clearForSearch) {
                        input.select();
                    }
                    renderList(clearForSearch ? '' : input.value);
                    repositionDropdown();
                    window.addEventListener('scroll', scheduleReposition, true);
                    window.addEventListener('resize', scheduleReposition);
                }

                function closeDropdown(restoreSelected = true) {
                    if (!isOpen) return;
                    isOpen = false;
                    input.setAttribute('aria-expanded', 'false');
                    dropdown.classList.add('hidden');
                    window.removeEventListener('scroll', scheduleReposition, true);
                    window.removeEventListener('resize', scheduleReposition);
                    if (repositionRaf) {
                        cancelAnimationFrame(repositionRaf);
                        repositionRaf = null;
                    }
                    if (restoreSelected) {
                        input.value = select.value !== '' ? getSelectedLabel(select) : '';
                    }
                }

                function selectOption(item) {
                    const prevVal = select.value;
                    select.value = item.value;
                    closeDropdown(false);
                    input.value = item.value !== '' ? item.label : '';
                    if (prevVal !== item.value) {
                        select.dispatchEvent(new Event('input', { bubbles: true }));
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                function highlightOption(newIdx) {
                    const buttons = dropdown.querySelectorAll('.ra-cb-opt');
                    if (buttons.length === 0) return;
                    if (newIdx < 0) newIdx = buttons.length - 1;
                    if (newIdx >= buttons.length) newIdx = 0;
                    activeIndex = newIdx;
                    buttons.forEach((b, i) => {
                        b.classList.toggle('bg-slate-100', i === activeIndex);
                    });
                    buttons[activeIndex].scrollIntoView({ block: 'nearest' });
                }

                input.addEventListener('focus', () => openDropdown(true));
                input.addEventListener('click', () => {
                    if (!isOpen) openDropdown(true);
                });
                input.addEventListener('input', () => {
                    if (!isOpen) {
                        openDropdown(false);
                    }
                    renderList(input.value);
                    repositionDropdown();
                });
                input.addEventListener('keydown', (e) => {
                    if (e.key === 'ArrowDown') {
                        e.preventDefault();
                        if (!isOpen) openDropdown(false);
                        highlightOption(activeIndex + 1);
                    } else if (e.key === 'ArrowUp') {
                        e.preventDefault();
                        if (!isOpen) openDropdown(false);
                        highlightOption(activeIndex - 1);
                    } else if (e.key === 'Enter' && isOpen) {
                        e.preventDefault();
                        const target = activeIndex >= 0 ? filteredOptions[activeIndex] : filteredOptions[0];
                        if (target) selectOption(target);
                    } else if (e.key === 'Escape') {
                        closeDropdown(true);
                    }
                });

                toggleBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    if (isOpen) {
                        closeDropdown(true);
                    } else {
                        input.focus();
                        openDropdown(true);
                    }
                });

                select.addEventListener('change', () => syncFromSelect());

                const docClickHandler = (e) => {
                    if (!wrapper.contains(e.target) && !dropdown.contains(e.target)) {
                        closeDropdown(true);
                    }
                };
                document.addEventListener('click', docClickHandler);

                instances.set(select, {
                    wrapper,
                    input,
                    dropdown,
                    origDisplay,
                    docClickHandler,
                    syncFromSelect,
                    closeDropdown,
                });

                syncFromSelect();
            }

            function scanAll(root = document) {
                root.querySelectorAll('select').forEach(sel => createOrSync(sel));
            }

            function init() {
                scanAll(document);

                const observer = new MutationObserver((mutations) => {
                    const selectsToCheck = new Set();
                    mutations.forEach(m => {
                        if (m.type === 'childList') {
                            if (m.target && m.target.tagName === 'SELECT') {
                                selectsToCheck.add(m.target);
                            }
                            m.addedNodes.forEach(node => {
                                if (node.nodeType === 1) {
                                    if (node.tagName === 'SELECT') selectsToCheck.add(node);
                                    if (node.querySelectorAll) {
                                        node.querySelectorAll('select').forEach(s => selectsToCheck.add(s));
                                    }
                                }
                            });
                        } else if (m.type === 'attributes' && m.target && m.target.tagName === 'SELECT') {
                            selectsToCheck.add(m.target);
                        }
                    });
                    selectsToCheck.forEach(sel => createOrSync(sel));
                });

                observer.observe(document.body, {
                    childList: true,
                    subtree: true,
                    attributes: true,
                    attributeFilter: ['disabled'],
                });
            }

            return { init, scanAll, createOrSync };
        })();
    </script>
</body>
</html>
