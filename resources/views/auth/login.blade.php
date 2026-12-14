<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - SATU-UKM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <section class="auth-aside">
        <a href="{{ route('home') }}" class="auth-brand">
            <img src="{{ asset('images/logo.svg') }}" alt="Logo SATU-UKM" class="brand-logo">
            <strong>SATU-UKM</strong>
        </a>
        <h1>Sistem Aktivitas Terpadu Unit Kegiatan Mahasiswa</h1>
        <p>Satu tempat untuk mencatat keanggotaan, kegiatan, lomba, dan prestasi mahasiswa sebagai bahan pendukung SKPI Program Studi.</p>
    </section>

    <section class="auth-panel">
        <div class="auth-card">
            <h2>Masuk</h2>
            <p class="muted">Gunakan akun yang diberikan oleh Admin Prodi.</p>

            @include('partials.alerts')

            <form method="POST" action="{{ route('login.process') }}" class="form" novalidate>
                @csrf

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="nama@contoh.com" autocomplete="email" autofocus required>
                </div>

                <div class="form-group">
                    <label for="password">Kata sandi</label>
                    <div class="input-group">
                        <input type="password" id="password" name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Kata sandi" autocomplete="current-password" required>
                        <button type="button" class="btn btn-outline btn-sm" data-toggle-password="#password">Lihat</button>
                    </div>
                </div>

                <label class="checkbox">
                    <input type="checkbox" name="remember" value="1">
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>

            @if (app()->environment('local'))
                <div class="demo-box">
                    <strong>Akun contoh (hanya tampil di lingkungan lokal)</strong>
                    <p>Kata sandi semua akun: <code>password</code></p>
                    <ul>
                        <li>Admin Prodi: <code>admin@satu-ukm.test</code></li>
                        <li>Dosen: <code>dosen1@satu-ukm.test</code>, <code>dosen2@satu-ukm.test</code></li>
                        <li>Mahasiswa (anggota/pengurus): <code>mahasiswa1@satu-ukm.test</code> sampai <code>mahasiswa6@satu-ukm.test</code></li>
                    </ul>
                </div>
            @endif

            <a href="{{ route('home') }}" class="back-link">&larr; Kembali ke halaman utama</a>
        </div>
    </section>
</div>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
