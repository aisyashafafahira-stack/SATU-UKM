@php
    $authUser = auth()->user();
@endphp
<aside class="sidebar" id="sidebar">
    <a href="{{ route('home') }}" class="sidebar-brand">
        <span class="brand-mark">S</span>
        <span class="brand-text">
            <strong>SATU-UKM</strong>
            <small>Sistem Aktivitas Terpadu UKM</small>
        </span>
    </a>

    <nav class="sidebar-nav">
        <p class="nav-label">{{ $authUser->role_label }}</p>

        @if ($authUser->isAdminProdi())
            <a href="{{ route('admin.dashboard') }}"
               class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a>
        @endif

        @if ($authUser->isDosen())
            <a href="{{ route('dosen.dashboard') }}"
               class="nav-link {{ request()->routeIs('dosen.dashboard') ? 'active' : '' }}">Dashboard</a>
        @endif

        @if ($authUser->isMahasiswa())
            <a href="{{ route('anggota.dashboard') }}"
               class="nav-link {{ request()->routeIs('anggota.dashboard') ? 'active' : '' }}">Dashboard Saya</a>

            @if ($authUser->isPengurus())
                <p class="nav-label">Pengurus UKM</p>
                <a href="{{ route('pengurus.dashboard') }}"
                   class="nav-link {{ request()->routeIs('pengurus.dashboard') ? 'active' : '' }}">Panel Pengurus</a>
            @endif
        @endif

        {{-- Menu modul (CRUD) akan ditambahkan di tahap berikutnya --}}
    </nav>

    <div class="sidebar-footer">
        <a href="{{ route('home') }}" class="nav-link">Halaman Publik</a>
    </div>
</aside>
