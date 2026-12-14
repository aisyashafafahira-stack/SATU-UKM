<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - SATU-UKM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/crud.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}">
</head>
<body>
<div class="app-shell">
    @include('partials.sidebar')
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <div class="main">
        <header class="topbar">
            <button type="button" class="icon-btn" id="sidebarToggle" aria-label="Buka menu">
                <span></span><span></span><span></span>
            </button>
            <h1 class="topbar-title">@yield('title', 'Dashboard')</h1>

            <div class="dropdown">
                <button type="button" class="user-chip dropdown-toggle">
                    <span class="avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="user-chip-name">{{ auth()->user()->name }}</span>
                </button>
                <div class="dropdown-menu">
                    <div class="dropdown-info">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->role_label }}</small>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="dropdown-link">Profil Saya</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dropdown-item">Keluar</button>
                    </form>
                </div>
            </div>
        </header>

        <main class="content">
            @include('partials.alerts')
            @yield('content')
        </main>
    </div>
</div>

@include('partials.delete-modal')

<script src="{{ asset('js/app.js') }}"></script>
<script src="{{ asset('js/crud.js') }}"></script>
@stack('scripts')
</body>
</html>
