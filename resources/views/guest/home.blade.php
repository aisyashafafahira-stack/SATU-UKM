@extends('layouts.guest')

@section('title', 'Beranda')

@section('content')
    <section class="hero">
        <div class="container hero-inner">
            <span class="pill">Program Studi &middot; Unit Kegiatan Mahasiswa</span>
            <h1>Satu sistem untuk keaktifan UKM mahasiswa</h1>
            <p>
                SATU-UKM membantu Program Studi mengumpulkan data keanggotaan, jabatan, kegiatan, lomba,
                dan prestasi mahasiswa yang selama ini tersebar di masing-masing UKM.
            </p>
            <div class="hero-actions">
                <a href="{{ route('login') }}" class="btn btn-light">Masuk ke Sistem</a>
                <a href="#ukm" class="btn btn-ghost">Lihat Daftar UKM</a>
            </div>
        </div>
    </section>

    <section class="section" id="tentang">
        <div class="container">
            <h2 class="section-title">Apa yang bisa dilakukan?</h2>
            <div class="feature-grid">
                <div class="feature">
                    <h3>Data keanggotaan terpusat</h3>
                    <p>Keanggotaan, jabatan, dan periode kepengurusan tercatat rapi di satu tempat.</p>
                </div>
                <div class="feature">
                    <h3>Rekomendasi lomba</h3>
                    <p>Lomba disarankan sesuai kategori UKM yang diikuti mahasiswa, bukan acak.</p>
                </div>
                <div class="feature">
                    <h3>Validasi bertingkat</h3>
                    <p>Prestasi diperiksa pengurus, lalu divalidasi dosen pembimbing, lengkap dengan catatan.</p>
                </div>
                <div class="feature">
                    <h3>Rekap untuk SKPI</h3>
                    <p>Data yang sudah disetujui menjadi bahan pendukung pendataan SKPI Program Studi.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="section alt" id="ukm">
        <div class="container">
            <h2 class="section-title">Daftar UKM</h2>
            <div class="card-grid">
                @forelse ($ukms as $ukm)
                    <article class="card ukm-card">
                        <span class="badge badge-info">{{ $ukm->category->name }}</span>
                        <h3>{{ $ukm->name }}</h3>
                        <p class="muted">{{ $ukm->description }}</p>
                        @if ($ukm->contact)
                            <small class="muted">Kontak: {{ $ukm->contact }}</small>
                        @endif
                    </article>
                @empty
                    <p class="empty">Belum ada UKM yang terdaftar.</p>
                @endforelse
            </div>
        </div>
    </section>

    <section class="section" id="lomba">
        <div class="container">
            <h2 class="section-title">Informasi Lomba</h2>
            <div class="card">
                @include('partials.competition-table', ['competitions' => $competitions])
            </div>
        </div>
    </section>

    <section class="section alt" id="prestasi">
        <div class="container">
            <h2 class="section-title">Sorotan Prestasi</h2>
            <div class="card-grid">
                @forelse ($highlights as $item)
                    <article class="card highlight-card">
                        <span class="badge badge-success">{{ $item->result ?: ucfirst($item->participation_type) }}</span>
                        <h3>{{ $item->title }}</h3>
                        <p class="muted">{{ $item->organizer }} &middot; {{ ucfirst($item->level) }}</p>
                        <p><strong>{{ $item->student->user->name }}</strong><br><small class="muted">{{ $item->ukm->name }}</small></p>
                    </article>
                @empty
                    <p class="empty">Belum ada prestasi yang dipublikasikan.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
