@extends('layouts.app')

@section('title', 'Rekap Aktivitas Mahasiswa')

@section('content')
    <div class="page-head no-print">
        <div>
            <h2>Rekap Aktivitas UKM</h2>
            <p class="muted">Gunakan tombol Cetak lalu pilih "Simpan sebagai PDF" untuk membuat berkas PDF.</p>
        </div>
        <div class="page-actions">
            @unless (auth()->user()->isMahasiswa())
                <a href="{{ route('reports.index', request()->query()) }}" class="btn btn-outline">Kembali</a>
            @endunless
            <button type="button" class="btn btn-primary" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <div class="print-header">
        <h2>Rekapitulasi Aktivitas Unit Kegiatan Mahasiswa</h2>
        <p>Bahan pendukung pendataan SKPI. Bukan pengganti dokumen SKPI resmi.</p>
    </div>

    <div class="card">
        <div class="card-head"><h3>Identitas Mahasiswa</h3></div>
        <div class="card-body">
            <dl class="detail-grid">
                <dt>Nama</dt><dd>{{ $student->user->name }}</dd>
                <dt>NIM</dt><dd>{{ $student->nim }}</dd>
                <dt>Program Studi</dt><dd>{{ $student->studyProgram->name ?? '-' }}</dd>
                <dt>Angkatan</dt><dd>{{ $student->angkatan }}</dd>
                <dt>Filter</dt>
                <dd>
                    Status prestasi: {{ $filters['status'] !== '' ? (\App\Models\Achievement::STATUS_LABELS[$filters['status']] ?? $filters['status']) : 'Semua' }}
                    &middot; Periode: {{ $filters['period']->name ?? 'Semua' }}
                    &middot; Dicetak: {{ now()->translatedFormat('d F Y') }}
                </dd>
            </dl>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>UKM, Jabatan, dan Periode Kepengurusan</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>UKM</th><th>Jabatan</th><th>Periode</th><th>Bergabung</th><th>Status</th></tr></thead>
                <tbody>
                    @forelse ($detail['memberships'] as $membership)
                        <tr>
                            <td>{{ $membership->ukm->name }}</td>
                            <td>{{ $membership->position->name }}</td>
                            <td>{{ $membership->managementPeriod->name }}</td>
                            <td>{{ $membership->joined_at ? $membership->joined_at->translatedFormat('d M Y') : '-' }}</td>
                            <td>{{ $membership->status_label }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Riwayat Kegiatan</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kegiatan</th><th>UKM</th><th>Tanggal</th><th>Peran</th><th>Kehadiran</th></tr></thead>
                <tbody>
                    @forelse ($detail['participations'] as $participation)
                        <tr>
                            <td>{{ $participation->activity->title }}</td>
                            <td>{{ $participation->activity->ukm->name }}</td>
                            <td>{{ $participation->activity->start_date->translatedFormat('d M Y') }}</td>
                            <td>{{ ucfirst($participation->participation_role) }}</td>
                            <td>{{ \App\Support\Options::ATTENDANCE[$participation->attendance_status] ?? $participation->attendance_status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Riwayat Perlombaan (terverifikasi)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Lomba</th><th>Mewakili UKM</th><th>Tingkat</th><th>Didaftarkan</th></tr></thead>
                <tbody>
                    @forelse ($detail['registrations'] as $registration)
                        <tr>
                            <td>{{ $registration->competition->name }}<br><small class="muted">{{ $registration->competition->organizer }}</small></td>
                            <td>{{ $registration->ukm->name }}</td>
                            <td>{{ ucfirst($registration->competition->level) }}</td>
                            <td>{{ $registration->registered_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="empty">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><h3>Prestasi dan Bukti Sertifikat</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Prestasi</th><th>UKM</th><th>Tingkat</th><th>Hasil</th><th>Tanggal</th><th>Status Verifikasi</th><th>Bukti</th></tr></thead>
                <tbody>
                    @forelse ($detail['achievements'] as $achievement)
                        <tr>
                            <td>{{ $achievement->title }}<br><small class="muted">{{ $achievement->organizer }}</small></td>
                            <td>{{ $achievement->ukm->name }}</td>
                            <td>{{ ucfirst($achievement->level) }}</td>
                            <td>{{ $achievement->result ?: ucfirst($achievement->participation_type) }}</td>
                            <td>{{ $achievement->achievement_date->translatedFormat('d M Y') }}</td>
                            <td><span class="badge {{ $achievement->status_class }}">{{ $achievement->status_label }}</span></td>
                            <td>
                                @forelse ($achievement->documents as $document)
                                    <div class="mini-line"><a href="{{ route('documents.show', $document) }}" target="_blank">{{ $document->original_name }}</a></div>
                                @empty
                                    -
                                @endforelse
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="empty">Tidak ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
