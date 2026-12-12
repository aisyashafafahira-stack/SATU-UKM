@extends('layouts.app')

@section('title', 'Prestasi')

@section('content')
    <div class="page-head">
        <div>
            <h2>Prestasi dan Keikutsertaan</h2>
            <p class="muted">
                @if (auth()->user()->isAdminProdi())
                    Semua prestasi mahasiswa beserta status verifikasinya.
                @elseif (auth()->user()->isDosen())
                    Prestasi mahasiswa di UKM binaan Anda. Buka detail untuk memvalidasi yang berstatus "Menunggu validasi dosen".
                @else
                    Prestasi Anda, dan prestasi anggota UKM yang Anda kelola (jika Anda pengurus).
                @endif
            </p>
        </div>
        @if ($canCreate)
            <a href="{{ route('achievements.create') }}" class="btn btn-primary">+ Input Prestasi</a>
        @endif
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="search" name="q" value="{{ $keyword }}" class="form-control" placeholder="Cari judul, nama, atau NIM...">
            <select name="status" class="form-control">
                <option value="">Semua status</option>
                @foreach (\App\Models\Achievement::STATUS_LABELS as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="ukm_id" class="form-control">
                <option value="">Semua UKM</option>
                @foreach ($ukmOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) request('ukm_id') === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            @if (request()->query())
                <a href="{{ route('achievements.index') }}" class="btn btn-outline btn-sm">Reset</a>
            @endif
        </form>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Prestasi</th><th>Mahasiswa</th><th>UKM</th><th>Tingkat</th><th>Hasil</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($achievements as $achievement)
                        <tr>
                            <td>{{ $achievement->title }}<br><small class="muted">{{ $achievement->achievement_date->translatedFormat('d M Y') }}</small></td>
                            <td>{{ $achievement->student->user->name }}<br><small class="muted">{{ $achievement->student->nim }}</small></td>
                            <td>{{ $achievement->ukm->name }}</td>
                            <td>{{ ucfirst($achievement->level) }}</td>
                            <td>{{ $achievement->result ?: '-' }}</td>
                            <td><span class="badge {{ $achievement->status_class }}">{{ $achievement->status_label }}</span></td>
                            <td class="actions"><a href="{{ route('achievements.show', $achievement) }}" class="btn btn-sm btn-outline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Belum ada prestasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">
            <small class="muted">Menampilkan {{ $achievements->count() }} dari {{ $achievements->total() }} data</small>
            {{ $achievements->links() }}
        </div>
    </div>
@endsection
