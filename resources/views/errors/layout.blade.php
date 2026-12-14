<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - SATU-UKM</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/brand.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/logo.svg') }}">
    <style>
        .error-page { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; }
        .error-card { width: 100%; max-width: 480px; text-align: center; background: #fff; border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); padding: 36px 28px; }
        .error-card .brand-logo { margin: 0 auto 18px; width: 52px; height: 52px; box-shadow: none; }
        .error-code { font-size: 3.4rem; font-weight: 800; line-height: 1; color: var(--blue); margin-bottom: 8px; }
        .error-actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; margin-top: 20px; }
    </style>
</head>
<body>
<main class="error-page">
    <div class="error-card">
        <img src="{{ asset('images/logo.svg') }}" alt="Logo SATU-UKM" class="brand-logo">
        <div class="error-code">@yield('code')</div>
        <h2>@yield('title')</h2>
        <p class="muted">@yield('message')</p>
        <div class="error-actions">
            <a href="javascript:history.back()" class="btn btn-outline">Kembali</a>
            <a href="{{ url('/') }}" class="btn btn-primary">Ke Beranda</a>
        </div>
    </div>
</main>
</body>
</html>
