@extends('layouts.app')

@section('title', 'Panel Pengurus UKM')

@section('content')
    @if ($ukms->count() > 1)
        <div class="chip-row">
            @foreach ($ukms as $item)
                <a href="{{ route('pengurus.dashboard', ['ukm' => $item->id]) }}"
                   class="chip {{ $item->id === $ukm->id ? 'active' : '' }}">{{ $item->name }}</a>
            @endforeach
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <span class="badge badge-info">{{ $ukm->category->name }}</span>
            <h2 class="mt-sm">{{ $ukm->name }}</h2>
            <p class="muted">{{ $ukm->description }}</p>
            <p>
                <small class="muted">
                    Kontak: {{ $ukm->contact ?: '-' }} &middot;
                    Dosen pembimbing:
                    {{ $lecturers->map(fn ($lecturer) => $lecturer->user->name)->join(', ') ?: '-' }}
                </small>
            </p>
        </div>
    </div>

    @include('partials.stat-cards', ['stats' => $stats])

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h3>Pengajuan Anggota</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Mahasiswa</th><th>NIM</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($pendingMemberships as $membership)
                            <tr>
                                <td>{{ $membership->student->user->name }}</td>
                                <td>{{ $membership->student->nim }}</td>
                                <td><span class="badge {{ $membership->status_class }}">{{ $membership->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Tidak ada pengajuan yang menunggu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Susunan Pengurus</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Nama</th><th>Jabatan</th></tr></thead>
                    <tbody>
                        @forelse ($managementTeam as $membership)
                            <tr>
                                <td>{{ $membership->student->user->name }}</td>
                                <td>{{ $membership->position->name }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="empty">Belum ada pengurus.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h3>Kegiatan Terbaru</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Kegiatan</th><th>Kategori</th><th>Tanggal</th></tr></thead>
                    <tbody>
                        @forelse ($recentActivities as $activity)
                            <tr>
                                <td>{{ $activity->title }}</td>
                                <td>{{ $activity->category->name }}</td>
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
            <div class="card-head"><h3>Peserta Kegiatan Terbaru</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Mahasiswa</th><th>Kegiatan</th><th>Peran</th></tr></thead>
                    <tbody>
                        @forelse ($recentParticipants as $participant)
                            <tr>
                                <td>{{ $participant->student->user->name }}</td>
                                <td>{{ $participant->activity->title }}</td>
                                <td>{{ ucfirst($participant->participation_role) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="empty">Belum ada peserta.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Katalog Lomba untuk Kategori {{ $ukm->category->name }}</h3></div>
        @include('partials.competition-table', ['competitions' => $competitions])
    </div>
@endsection
