@extends('layouts.app')

@section('title', 'Detail Prestasi')

@php
    $stageLabels = ['mahasiswa' => 'Mahasiswa', 'pengurus' => 'Pengurus UKM', 'dosen' => 'Dosen Pembimbing'];
    $decisionLabels = [
        'diajukan' => 'Diajukan', 'diajukan_ulang' => 'Diajukan ulang', 'disetujui' => 'Disetujui',
        'perlu_revisi' => 'Perlu revisi', 'ditolak' => 'Ditolak',
    ];
    $decisionClasses = [
        'diajukan' => 'badge-muted', 'diajukan_ulang' => 'badge-info', 'disetujui' => 'badge-success',
        'perlu_revisi' => 'badge-orange', 'ditolak' => 'badge-danger',
    ];
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $achievement->title }}</h2>
            <p>
                <span class="badge {{ $achievement->status_class }}">{{ $achievement->status_label }}</span>
                @if ($achievement->is_published)
                    <span class="badge badge-info">Tampil di halaman publik</span>
                @endif
            </p>
        </div>
        <div class="page-actions">
            <a href="{{ route('achievements.index') }}" class="btn btn-outline">Kembali</a>
            @if ($canEdit)
                <a href="{{ route('achievements.edit', $achievement) }}" class="btn btn-primary">Ubah</a>
            @endif
            @if ($canDelete)
                <button type="button" class="btn btn-danger-outline"
                        data-delete-url="{{ route('achievements.destroy', $achievement) }}"
                        data-delete-name="prestasi {{ $achievement->title }}">Hapus</button>
            @endif
            @if ($canPublish)
                <form method="POST" action="{{ route('achievements.publish', $achievement) }}" class="inline-form">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-outline">{{ $achievement->is_published ? 'Sembunyikan dari publik' : 'Publikasikan' }}</button>
                </form>
            @endif
        </div>
    </div>

    <div class="grid-2">
        <div class="card">
            <div class="card-head"><h3>Data Prestasi</h3></div>
            <div class="card-body">
                <dl class="detail-grid">
                    <dt>Mahasiswa</dt><dd>{{ $achievement->student->user->name }} ({{ $achievement->student->nim }})</dd>
                    <dt>UKM</dt><dd>{{ $achievement->ukm->name }}</dd>
                    <dt>Lomba di katalog</dt><dd>{{ $achievement->competition->name ?? '-' }}</dd>
                    <dt>Penyelenggara</dt><dd>{{ $achievement->organizer }}</dd>
                    <dt>Jenis keikutsertaan</dt><dd>{{ \App\Support\Options::PARTICIPATION_TYPES[$achievement->participation_type] ?? $achievement->participation_type }}</dd>
                    <dt>Tingkat</dt><dd>{{ \App\Support\Options::LEVELS[$achievement->level] ?? $achievement->level }}</dd>
                    <dt>Hasil</dt><dd>{{ $achievement->result ?: '-' }}</dd>
                    <dt>Tanggal</dt><dd>{{ $achievement->achievement_date->translatedFormat('d F Y') }}</dd>
                    <dt>Deskripsi</dt><dd>{{ $achievement->description ?: '-' }}</dd>
                </dl>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><h3>Berkas Bukti</h3></div>
            <div class="card-body">
                @forelse ($achievement->documents as $document)
                    <div class="file-row">
                        <div>
                            <strong>{{ $document->original_name }}</strong><br>
                            <small class="muted">{{ \App\Support\Options::DOCUMENT_TYPES[$document->document_type] ?? $document->document_type }}
                                &middot; {{ number_format($document->file_size / 1024, 0) }} KB</small>
                        </div>
                        <div class="actions">
                            <a href="{{ route('documents.show', $document) }}" target="_blank" class="btn btn-sm btn-outline">Lihat</a>
                            <a href="{{ route('documents.show', [$document, 'unduh' => 1]) }}" class="btn btn-sm btn-outline">Unduh</a>
                            @if ($canEdit)
                                <a href="{{ route('documents.edit', $document) }}" class="btn btn-sm btn-outline">Ubah</a>
                                <button type="button" class="btn btn-sm btn-danger-outline"
                                        data-delete-url="{{ route('documents.destroy', $document) }}"
                                        data-delete-name="berkas {{ $document->original_name }}">Hapus</button>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="empty">Belum ada berkas.</p>
                @endforelse

                @if ($canEdit)
                    <form method="POST" action="{{ route('documents.store', $achievement) }}" enctype="multipart/form-data" class="upload-form">
                        @csrf
                        <strong>Unggah berkas tambahan</strong>
                        <div class="upload-row">
                            <select name="document_type" class="form-control">
                                @foreach (\App\Support\Options::DOCUMENT_TYPES as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" class="form-control" required>
                            <button type="submit" class="btn btn-sm btn-primary">Unggah</button>
                        </div>
                        <small class="muted">PDF, JPG, atau PNG. Maksimal 2 MB.</small>
                    </form>
                @endif
            </div>
        </div>
    </div>

    @if ($stage)
        <div class="card">
            <div class="card-head">
                <h3>{{ $stage === 'pengurus' ? 'Pemeriksaan Pengurus UKM (Tahap 1)' : 'Validasi Dosen Pembimbing (Tahap 2)' }}</h3>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('verifications.store', $achievement) }}" class="form" novalidate>
                    @csrf
                    <div class="form-group">
                        <label>Keputusan <span class="req">*</span></label>
                        <div class="radio-list">
                            <label class="checkbox">
                                <input type="radio" name="decision" value="disetujui" @checked(old('decision') === 'disetujui')>
                                <span>{{ $stage === 'pengurus' ? 'Sesuai, teruskan ke dosen pembimbing' : 'Setujui (validasi akhir)' }}</span>
                            </label>
                            <label class="checkbox">
                                <input type="radio" name="decision" value="perlu_revisi" @checked(old('decision') === 'perlu_revisi')>
                                <span>Perlu revisi (dikembalikan ke mahasiswa)</span>
                            </label>
                            <label class="checkbox">
                                <input type="radio" name="decision" value="ditolak" @checked(old('decision') === 'ditolak')>
                                <span>Tolak</span>
                            </label>
                        </div>
                        @error('decision')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="note">Catatan <small class="muted">(wajib untuk revisi atau penolakan)</small></label>
                        <textarea id="note" name="note" rows="3" class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                        @error('note')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    @if ($stage === 'dosen')
                        <label class="checkbox">
                            <input type="checkbox" name="publish" value="1" @checked(old('publish'))>
                            <span>Izinkan tampil sebagai sorotan di halaman publik (berlaku jika disetujui)</span>
                        </label>
                    @endif

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan Keputusan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-head"><h3>Riwayat Verifikasi</h3></div>
        <div class="card-body">
            <div class="timeline">
                @forelse ($achievement->verifications as $verification)
                    <div class="timeline-item">
                        <span class="timeline-dot"></span>
                        <div class="timeline-body">
                            <div class="timeline-head">
                                <strong>{{ $stageLabels[$verification->stage] ?? $verification->stage }}</strong>
                                <span class="badge {{ $decisionClasses[$verification->decision] ?? 'badge-muted' }}">{{ $decisionLabels[$verification->decision] ?? $verification->decision }}</span>
                            </div>
                            <small class="muted">
                                {{ $verification->verifier->name }} &middot; {{ $verification->verified_at->translatedFormat('d M Y H:i') }}
                                &middot; {{ \App\Models\Achievement::STATUS_LABELS[$verification->from_status] ?? ucfirst($verification->from_status) }}
                                &rarr; {{ \App\Models\Achievement::STATUS_LABELS[$verification->to_status] ?? $verification->to_status }}
                            </small>

                            @foreach ($verification->notes as $note)
                                <div class="note">
                                    <p>{{ $note->note }}</p>
                                    <small class="muted">Catatan oleh {{ $note->author->name }} &middot; {{ $note->created_at->translatedFormat('d M Y H:i') }}</small>

                                    @if ($note->created_by === auth()->id())
                                        <div class="note-tools">
                                            <details>
                                                <summary>Ubah catatan</summary>
                                                <form method="POST" action="{{ route('notes.update', $note) }}" class="note-form">
                                                    @csrf
                                                    @method('PUT')
                                                    <textarea name="note" rows="2" class="form-control" required>{{ $note->note }}</textarea>
                                                    <button type="submit" class="btn btn-sm btn-primary">Simpan</button>
                                                </form>
                                            </details>
                                            <button type="button" class="btn btn-sm btn-danger-outline"
                                                    data-delete-url="{{ route('notes.destroy', $note) }}"
                                                    data-delete-name="catatan ini">Hapus</button>
                                        </div>
                                    @endif
                                </div>
                            @endforeach

                            @if ($verification->verifier_id === auth()->id())
                                <details class="note-add">
                                    <summary>+ Tambah catatan</summary>
                                    <form method="POST" action="{{ route('notes.store', $verification) }}" class="note-form">
                                        @csrf
                                        <textarea name="note" rows="2" class="form-control" placeholder="Tulis catatan..." required></textarea>
                                        <button type="submit" class="btn btn-sm btn-primary">Tambah</button>
                                    </form>
                                </details>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="empty">Belum ada riwayat.</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection
