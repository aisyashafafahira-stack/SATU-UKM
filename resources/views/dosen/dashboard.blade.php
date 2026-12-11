@extends('layouts.app')

@section('title', 'Dashboard Dosen Pembimbing')

@section('content')
    <div class="page-head">
        <div>
            <h2>Halo, {{ auth()->user()->name }}</h2>
            <p class="muted">Ringkasan UKM binaan Anda.</p>
        </div>
    </div>

    @include('partials.stat-cards', ['stats' => $stats])

    <div class="card">
        <div class="card-head"><h3>UKM Binaan</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>UKM</th><th>Kategori</th><th>Anggota Aktif</th></tr>
                </thead>
                <tbody>
                    @forelse ($ukms as $ukm)
                        <tr>
                            <td><strong>{{ $ukm->name }}</strong></td>
                            <td>{{ $ukm->category->name }}</td>
                            <td>{{ $ukm->active_members }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="empty">Anda belum ditugaskan ke UKM mana pun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Prestasi Menunggu Validasi Anda</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Mahasiswa</th><th>UKM</th><th>Prestasi</th><th>Tanggal</th></tr>
                </thead>
                <tbody>
                    @forelse ($pendingAchievements as $achievement)
                        <tr>
                            <td>{{ $achievement->student->user->name }}</td>
                            <td>{{ $achievement->ukm->name }}</td>
                            <td>{{ $achievement->title }}</td>
                            <td>{{ $achievement->achievement_date->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Tidak ada prestasi yang menunggu validasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h3>Aktivitas UKM Terbaru</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kegiatan</th><th>UKM</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @forelse ($recentActivities as $activity)
                            <tr>
                                <td>{{ $activity->title }}</td>
                                <td>{{ $activity->ukm->name }}</td>
                                <td>{{ $activity->start_date->translatedFormat('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum ada kegiatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Riwayat Validasi Anda</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Prestasi</th><th>Keputusan</th><th>Waktu</th></tr></thead>
                    <tbody>
                        @forelse ($validationHistory as $verification)
                            <tr>
                                <td>{{ $verification->achievement->title }}<br><small class="muted">{{ $verification->achievement->student->user->name }}</small></td>
                                <td>{{ ucfirst(str_replace('_', ' ', $verification->decision)) }}</td>
                                <td>{{ $verification->verified_at->translatedFormat('d M Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum ada riwayat validasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
