@php
    $isDrawer = $isDrawer ?? false;
@endphp

<div class="px-6 py-5 border-b border-forest-light/60 flex items-center justify-between gap-2">
    <a href="{{ route('dashboard') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="flex items-center gap-3 group">
        <img src="{{ asset('logo.svg') }}" alt="RumahAsa Logo" class="w-8 h-8 group-hover:scale-105 transition duration-200">
        <div>
            <h1 class="text-lg font-extrabold leading-none tracking-tight">Rumah<span class="text-terracotta">Asa</span></h1>
        </div>
    </a>

    @if ($isDrawer)
        <button type="button"
                @click="mobileNavOpen = false"
                aria-label="Tutup menu navigasi"
                class="w-9 h-9 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
            <i data-lucide="x" class="w-4 h-4"></i>
        </button>
    @endif
</div>

{{-- Kartu Wilayah Tugas / Unit Peran di Sidebar Kiri --}}
<div class="mx-4 mt-4 rounded-xl bg-forest-light/80 border border-white/10 p-3">
    <div class="flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-cream text-forest font-extrabold text-xs flex items-center justify-center flex-shrink-0 shadow-xs">
            {{ $unitBadge }}
        </div>
        <div class="min-w-0">
            <p class="text-xs font-bold text-white truncate">{{ $unitTitle }}</p>
            <p class="text-[11px] text-green-200/90 truncate mt-0.5">{{ $wilayahSidebarLabel }}</p>
        </div>
    </div>
</div>

<nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto" aria-label="Navigasi utama">
    <p class="px-3 pb-1.5 text-[10px] font-bold uppercase tracking-wider text-green-200/60">Menu Utama</p>
    <a href="{{ route('dashboard') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('dashboard') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="home" class="w-4 h-4 shrink-0"></i>
        <span>Dashboard</span>
    </a>

    {{-- Khusus Verifikator: Review Pengajuan Survei --}}
    @can('access-verifikator')
    <a href="{{ route('verifikator.survei.index') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center justify-between px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('verifikator.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <div class="flex items-center gap-3">
            <i data-lucide="clipboard-check" class="w-4 h-4 shrink-0"></i>
            <span>Review Survei</span>
        </div>
        @if ($antreanDiajukanCount > 0)
            <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-500 text-slate-900">{{ $antreanDiajukanCount }}</span>
        @endif
    </a>
    @endcan

    {{-- Data Rumah: Surveyor, Verifikator, Admin (Pimpinan tidak membuka detail rumah — FR-29) --}}
    @if ($currRoleKode !== 'pimpinan')
    <a href="{{ route('rumah.index') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ (request()->routeIs('rumah.index') && request()->query('status') !== 'Dalam Renovasi') || request()->routeIs('rumah.show') || request()->routeIs('rumah.edit') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="building-2" class="w-4 h-4 shrink-0"></i>
        <span>Data Rumah</span>
    </a>
    @endif

    {{-- Khusus Admin: Input Rumah Baru --}}
    @can('input-rumah')
    <a href="{{ route('rumah.create') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('rumah.create') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="plus-circle" class="w-4 h-4 shrink-0"></i>
        <span>Input Rumah</span>
    </a>
    @endcan

    {{-- Khusus Surveyor: Progres Renovasi di Wilayah Tugas --}}
    @can('access-surveyor')
    <a href="{{ route('rumah.index', ['status' => 'Dalam Renovasi']) }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->query('status') === 'Dalam Renovasi' || request()->routeIs('bantuan.progres.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="clipboard-list" class="w-4 h-4 shrink-0"></i>
        <span>Progres Renovasi</span>
    </a>
    @endcan

    {{-- Khusus Verifikator, Admin, Pimpinan: Daftar Penerima Bantuan, Progres Renovasi, Rekap Dana --}}
    @canany(['verifikator', 'admin', 'pimpinan'])
    <a href="{{ route('bantuan.index') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ (request()->routeIs('bantuan.index') && request()->query('mode') !== 'progres') || request()->routeIs('bantuan.penerima.show') || request()->routeIs('bantuan.salurkan.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="hand-heart" class="w-4 h-4 shrink-0"></i>
        <span>Daftar Penerima Bantuan</span>
    </a>
    <a href="{{ route('bantuan.index', ['mode' => 'progres']) }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ (request()->routeIs('bantuan.index') && request()->query('mode') === 'progres') || request()->routeIs('bantuan.show') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="clipboard-list" class="w-4 h-4 shrink-0"></i>
        <span>Progres Renovasi</span>
    </a>
    <a href="{{ route('bantuan.rekap') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('bantuan.rekap') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="pie-chart" class="w-4 h-4 shrink-0"></i>
        <span>Rekap Dana</span>
    </a>
    @endcanany

    {{-- Menu Khusus Admin --}}
    @can('admin')
    <a href="{{ route('kelola-bantuan.index') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('kelola-bantuan.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="sliders-horizontal" class="w-4 h-4 shrink-0"></i>
        <span>Kelola Data Bantuan</span>
    </a>
    @endcan
    @can('manage-wilayah')
    <a href="{{ route('wilayah.view') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('wilayah.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="map" class="w-4 h-4 shrink-0"></i>
        <span>Kelola Wilayah</span>
    </a>
    @endcan
    @can('manage-users')
    <a href="{{ route('users.view') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('users.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="users" class="w-4 h-4 shrink-0"></i>
        <span>Kelola User</span>
    </a>
    @endcan
    @can('view-audit-log')
    <a href="{{ route('audit.view') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('audit.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="shield-check" class="w-4 h-4 shrink-0"></i>
        <span>Audit Log</span>
    </a>
    @endcan

    {{-- Profil --}}
    <a href="{{ route('password.change') }}" @if ($isDrawer) @click="mobileNavOpen = false" @endif class="ra-nav-link flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light {{ request()->routeIs('password.*') ? 'bg-forest-light font-semibold shadow-2xs' : '' }}">
        <i data-lucide="user" class="w-4 h-4 shrink-0"></i>
        <span>Profil</span>
    </a>
</nav>

{{-- Kartu Butuh Bantuan --}}
<button type="button"
        @click="mobileNavOpen = false; openHelpModal = true"
        class="mx-4 mb-3 rounded-xl bg-forest-light/70 hover:bg-forest-light p-3.5 border border-white/10 text-left transition group cursor-pointer">
    <div class="flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-white/10 group-hover:bg-white/15 flex items-center justify-center flex-shrink-0 text-terracotta transition">
            <i data-lucide="shield-question" class="w-4 h-4"></i>
        </div>
        <div>
            <p class="text-xs font-bold text-white">Butuh bantuan?</p>
            <p class="text-[11px] text-green-200/90 mt-0.5 leading-snug">Hubungi admin wilayah</p>
        </div>
    </div>
</button>

<div class="p-4 border-t border-forest-light/60">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="ra-nav-link w-full flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm hover:bg-forest-light text-green-100 hover:text-white cursor-pointer">
            <i data-lucide="log-out" class="w-4 h-4 shrink-0"></i>
            <span>Keluar</span>
        </button>
    </form>
</div>
