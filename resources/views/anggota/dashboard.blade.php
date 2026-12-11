@extends('layouts.app')

@section('title', 'Dashboard Mahasiswa')

@section('content')
    @if ($isPengurus)
        <div class="alert alert-info">
            <span>Anda terdaftar sebagai pengurus UKM.</span>
            <a href="{{ route('pengurus.dashboard') }}" class="btn btn-sm btn-primary">Buka Panel Pengurus</a>
        </div>
    @endif

    <div class="card">
        <div class="card-body profile">
            <span class="avatar avatar-lg">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
            <div>
                <h2>{{ auth()->user()->name }}</h2>
                <p class="muted">
                    NIM {{ $student->nim }} &middot; {{ $student->studyProgram->name }} &middot; Angkatan {{ $student->angkatan }}
                </p>
            </div>
        </div>
    </div>

    @include('partials.stat-cards', ['stats' => $stats])

    <div class="card">
        <div class="card-head"><h3>Keanggotaan dan Riwayat Jabatan</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>UKM</th><th>Jabatan</th><th>Periode</th><th>Bergabung</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($memberships as $membership)
                        <tr>
                            <td>{{ $membership->ukm->name }}<br><small class="muted">{{ $membership->ukm->category->name }}</small></td>
                            <td>{{ $membership->position->name }}</td>
                            <td>{{ $membership->managementPeriod->name }}</td>
                            <td>{{ $membership->joined_at ? $membership->joined_at->translatedFormat('d M Y') : '-' }}</td>
                            <td>
                                <span class="badge {{ $membership->status_class }}">{{ $membership->status_label }}</span>
                                @if ($membership->status === 'ditolak' && $membership->rejection_reason)
                                    <br><small class="muted">{{ $membership->rejection_reason }}</small>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Anda belum tergabung di UKM mana pun.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Rekomendasi Lomba untuk Anda</h3></div>
        @include('partials.competition-table', ['competitions' => $recommended])
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h3>Kegiatan yang Diikuti</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kegiatan</th><th>UKM</th><th>Peran</th></tr></thead>
                    <tbody>
                        @forelse ($participations as $participation)
                            <tr>
                                <td>{{ $participation->activity->title }}<br><small class="muted">{{ $participation->activity->start_date->translatedFormat('d M Y') }}</small></td>
                                <td>{{ $participation->activity->ukm->name }}</td>
                                <td>{{ ucfirst($participation->participation_role) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum ada kegiatan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Perlombaan yang Diikuti</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Lomba</th><th>UKM</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($registrations as $registration)
                            <tr>
                                <td>{{ $registration->competition->name }}</td>
                                <td>{{ $registration->ukm->name }}</td>
                                <td><span class="badge {{ $registration->status_class }}">{{ $registration->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum mendaftar lomba.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Prestasi dan Status Verifikasi</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Prestasi</th><th>UKM</th><th>Tingkat</th><th>Hasil</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($achievements as $achievement)
                        <tr>
                            <td>{{ $achievement->title }}<br><small class="muted">{{ $achievement->achievement_date->translatedFormat('d M Y') }}</small></td>
                            <td>{{ $achievement->ukm->name }}</td>
                            <td>{{ ucfirst($achievement->level) }}</td>
                            <td>{{ $achievement->result ?: '-' }}</td>
                            <td><span class="badge {{ $achievement->status_class }}">{{ $achievement->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Belum ada prestasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
