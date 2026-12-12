@extends('layouts.app')

@section('title', 'Pengajuan Keanggotaan')

@section('content')
    <div class="page-head">
        <div>
            <h2>Pengajuan Keanggotaan</h2>
            <p class="muted">Ajukan keanggotaan UKM dan pantau statusnya.</p>
        </div>
        <a href="{{ route('applications.create') }}" class="btn btn-primary">+ Ajukan Keanggotaan</a>
    </div>

    @if ($incoming->isNotEmpty() || auth()->user()->isPengurus())
        <div class="card">
            <div class="card-head"><h3>Pengajuan Masuk ke UKM yang Anda Kelola</h3></div>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Mahasiswa</th><th>UKM</th><th>Diajukan</th><th>Keputusan</th></tr>
                    </thead>
                    <tbody>
                        @forelse ($incoming as $row)
                            <tr>
                                <td>{{ $row->student->user->name }}<br><small class="muted">{{ $row->student->nim }}</small></td>
                                <td>{{ $row->ukm->name }}</td>
                                <td>{{ $row->created_at->translatedFormat('d M Y') }}</td>
                                <td>
                                    @if ($row->student_id === $ownStudentId)
                                        <small class="muted">Menunggu pengurus lain</small>
                                    @else
                                        <form method="POST" action="{{ route('applications.process', $row) }}" class="process-form">
                                            @csrf
                                            @method('PATCH')
                                            <select name="decision" class="form-control" required>
                                                <option value="terima">Terima</option>
                                                <option value="tolak">Tolak</option>
                                            </select>
                                            <input type="text" name="rejection_reason" class="form-control" placeholder="Alasan (wajib jika ditolak)" maxlength="500">
                                            <button type="submit" class="btn btn-sm btn-primary">Proses</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty">Tidak ada pengajuan yang menunggu.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-head"><h3>Pengajuan Saya</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>UKM</th><th>Jabatan</th><th>Periode</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($mine as $row)
                        <tr>
                            <td>{{ $row->ukm->name }}</td>
                            <td>{{ $row->position->name }}</td>
                            <td>{{ $row->managementPeriod->name }}</td>
                            <td>
                                <span class="badge {{ $row->status_class }}">{{ $row->status_label }}</span>
                                @if ($row->status === 'ditolak' && $row->rejection_reason)
                                    <br><small class="muted">Alasan: {{ $row->rejection_reason }}</small>
                                @endif
                            </td>
                            <td class="actions">
                                @if ($row->status === 'menunggu')
                                    <button type="button" class="btn btn-sm btn-danger-outline"
                                            data-delete-url="{{ route('applications.destroy', $row) }}"
                                            data-delete-name="pengajuan ke {{ $row->ukm->name }}">Batalkan</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="empty">Belum ada pengajuan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
