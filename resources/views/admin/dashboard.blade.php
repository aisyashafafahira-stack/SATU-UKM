@extends('layouts.app')

@section('title', 'Dashboard Admin Prodi')

@section('content')
    <div class="page-head">
        <div>
            <h2>Halo, {{ auth()->user()->name }}</h2>
            <p class="muted">Ringkasan aktivitas UKM mahasiswa di Program Studi.</p>
        </div>
    </div>

    @include('partials.stat-cards', ['stats' => $stats])

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h3>Status Verifikasi Prestasi</h3></div>
            <div class="card-body">
                @php $maxStatus = max(1, (int) ($statusCounts->max() ?? 1)); @endphp
                @foreach ($statusLabels as $key => $label)
                    @php $total = $statusCounts[$key] ?? 0; @endphp
                    <div class="bar-row">
                        <span class="bar-label">{{ $label }}</span>
                        <div class="bar-track"><div class="bar-fill" style="width: {{ ($total / $maxStatus) * 100 }}%"></div></div>
                        <span class="bar-value">{{ $total }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Anggota Aktif per UKM</h3></div>
            <div class="card-body">
                @php $maxMembers = max(1, (int) $ukmMembers->max('active_members')); @endphp
                @forelse ($ukmMembers as $ukm)
                    <div class="bar-row">
                        <span class="bar-label">{{ $ukm->name }}</span>
                        <div class="bar-track"><div class="bar-fill alt" style="width: {{ ($ukm->active_members / $maxMembers) * 100 }}%"></div></div>
                        <span class="bar-value">{{ $ukm->active_members }}</span>
                    </div>
                @empty
                    <p class="empty">Belum ada UKM.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Prestasi Terbaru</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Mahasiswa</th><th>UKM</th><th>Prestasi</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @forelse ($latestAchievements as $achievement)
                        <tr>
                            <td>{{ $achievement->student->user->name }}<br><small class="muted">{{ $achievement->student->nim }}</small></td>
                            <td>{{ $achievement->ukm->name }}</td>
                            <td>{{ $achievement->title }}</td>
                            <td><span class="badge {{ $achievement->status_class }}">{{ $achievement->status_label }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Belum ada prestasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
