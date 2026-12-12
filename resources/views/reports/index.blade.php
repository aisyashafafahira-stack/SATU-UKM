@extends('layouts.app')

@section('title', 'Rekapitulasi SKPI')

@section('content')
    <div class="page-head">
        <div>
            <h2>Rekapitulasi Aktivitas UKM untuk SKPI</h2>
            <p class="muted">
                Bahan pendukung pendataan SKPI, bukan pengganti dokumen SKPI resmi.
                @if (auth()->user()->isDosen()) Data dibatasi pada UKM binaan Anda. @endif
            </p>
        </div>
        <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-primary">Unduh CSV (Excel)</a>
    </div>

    <div class="card">
        <form method="GET" class="filter-bar">
            <input type="search" name="q" value="{{ $filters['q'] }}" class="form-control" placeholder="Cari nama atau NIM mahasiswa...">

            <select name="ukm_id" class="form-control">
                <option value="">Semua UKM</option>
                @foreach ($ukmOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters['ukm_id'] === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="period_id" class="form-control">
                <option value="">Semua periode</option>
                @foreach ($periodOptions as $value => $label)
                    <option value="{{ $value }}" @selected((string) $filters['period_id'] === (string) $value)>{{ $label }}</option>
                @endforeach
            </select>

            <select name="status" class="form-control">
                <option value="" @selected($filters['status'] === '')>Semua status verifikasi</option>
                @foreach ($statusOptions as $value => $label)
                    <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline btn-sm">Reset</a>
        </form>

        <p class="filter-note muted">
            Status verifikasi memengaruhi kolom Prestasi. Bawaan: hanya prestasi yang <strong>Disetujui</strong>.
            Kolom Lomba menghitung pendaftaran yang sudah terverifikasi pengurus.
        </p>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Mahasiswa</th>
                        <th>UKM, Jabatan, dan Periode</th>
                        <th>Kegiatan</th>
                        <th>Lomba</th>
                        <th>Prestasi</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($students as $student)
                        <tr>
                            <td>
                                <strong>{{ $student->user->name }}</strong><br>
                                <small class="muted">{{ $student->nim }} &middot; {{ $student->studyProgram->name ?? '-' }}</small>
                            </td>
                            <td>
                                @forelse ($student->memberships as $membership)
                                    <div class="mini-line">
                                        {{ $membership->ukm->name }}
                                        <small class="muted">({{ $membership->position->name }}, {{ $membership->managementPeriod->name }})</small>
                                    </div>
                                @empty
                                    <span class="muted">-</span>
                                @endforelse
                            </td>
                            <td>{{ $student->activity_count }}</td>
                            <td>{{ $student->competition_count }}</td>
                            <td>{{ $student->achievement_count }}</td>
                            <td class="actions">
                                <a href="{{ route('reports.show', array_merge(['student' => $student->id], request()->query())) }}" class="btn btn-sm btn-outline">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="empty">Tidak ada data yang sesuai dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">
            <small class="muted">Menampilkan {{ $students->count() }} dari {{ $students->total() }} mahasiswa</small>
            {{ $students->links() }}
        </div>
    </div>
@endsection
