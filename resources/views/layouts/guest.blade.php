<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SATU-UKM') - Sistem Aktivitas Terpadu UKM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}">
</head>
<body class="guest-body">
<header class="guest-nav">
    <div class="container guest-nav-inner">
        <a href="{{ route('home') }}" class="auth-brand dark">
            <img src="{{ asset('images/logo.svg') }}" alt="Logo SATU-UKM" class="brand-logo">
            <strong>SATU-UKM</strong>
        </a>
        <nav class="guest-links">
            <a href="#tentang">Tentang</a>
            <a href="#ukm">UKM</a>
            <a href="#lomba">Lomba</a>
            <a href="#prestasi">Prestasi</a>
        </nav>
        @auth
            <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Dashboard</a>
        @else
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Masuk</a>
        @endauth
    </div>
</header>

@include('partials.alerts')

@yield('content')

<footer class="guest-footer">
    <div class="container">
        <strong>SATU-UKM</strong> &middot; Sistem Aktivitas Terpadu Unit Kegiatan Mahasiswa
        <p class="muted">Laporan dari sistem ini merupakan bahan pendukung pendataan SKPI, bukan pengganti dokumen SKPI resmi.</p>
    </div>
</footer>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
