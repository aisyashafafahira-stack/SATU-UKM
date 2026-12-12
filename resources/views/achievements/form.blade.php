@extends('layouts.app')

@section('title', $achievement ? 'Ubah Prestasi' : 'Input Prestasi')

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $achievement ? 'Ubah Prestasi' : 'Input Prestasi' }}</h2>
            <p class="muted">Isian bertanda <span class="req">*</span> wajib diisi.
                @if (! $achievement) Setelah dikirim, prestasi diperiksa pengurus UKM lalu divalidasi dosen pembimbing. @endif
            </p>
        </div>
    </div>

    @if ($achievement && $achievement->status === \App\Models\Achievement::STATUS_PERLU_REVISI)
        <div class="alert alert-info"><span>Prestasi ini diminta direvisi. Setelah disimpan, prestasi kembali ke tahap pemeriksaan pengurus.</span></div>
    @endif

    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ $achievement ? route('achievements.update', $achievement) : route('achievements.store') }}"
                  enctype="multipart/form-data" class="form form-grid" novalidate>
                @csrf
                @if ($achievement)
                    @method('PUT')
                @endif

                <div class="form-group">
                    <label for="ukm_id">UKM terkait <span class="req">*</span></label>
                    <select id="ukm_id" name="ukm_id" class="form-control @error('ukm_id') is-invalid @enderror">
                        <option value="">-- Pilih UKM --</option>
                        @foreach ($ukmOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('ukm_id', $achievement->ukm_id ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('ukm_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="competition_id">Lomba di katalog (opsional)</label>
                    <select id="competition_id" name="competition_id" class="form-control @error('competition_id') is-invalid @enderror">
                        <option value="">-- Tidak ada / di luar katalog --</option>
                        @foreach ($competitionOptions as $value => $label)
                            <option value="{{ $value }}" @selected((string) old('competition_id', $achievement->competition_id ?? '') === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('competition_id')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group full">
                    <label for="title">Nama kegiatan atau perlombaan <span class="req">*</span></label>
                    <input type="text" id="title" name="title" value="{{ old('title', $achievement->title ?? '') }}"
                           class="form-control @error('title') is-invalid @enderror">
                    @error('title')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="organizer">Penyelenggara <span class="req">*</span></label>
                    <input type="text" id="organizer" name="organizer" value="{{ old('organizer', $achievement->organizer ?? '') }}"
                           class="form-control @error('organizer') is-invalid @enderror">
                    @error('organizer')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="achievement_date">Tanggal kegiatan <span class="req">*</span></label>
                    <input type="date" id="achievement_date" name="achievement_date"
                           value="{{ old('achievement_date', optional($achievement?->achievement_date)->format('Y-m-d')) }}"
                           max="{{ today()->format('Y-m-d') }}" class="form-control @error('achievement_date') is-invalid @enderror">
                    @error('achievement_date')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="participation_type">Jenis keikutsertaan <span class="req">*</span></label>
                    <select id="participation_type" name="participation_type" class="form-control @error('participation_type') is-invalid @enderror">
                        <option value="">-- Pilih --</option>
                        @foreach ($participationTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('participation_type', $achievement->participation_type ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('participation_type')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="level">Tingkat kompetisi <span class="req">*</span></label>
                    <select id="level" name="level" class="form-control @error('level') is-invalid @enderror">
                        <option value="">-- Pilih --</option>
                        @foreach ($levels as $value => $label)
                            <option value="{{ $value }}" @selected(old('level', $achievement->level ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('level')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group full">
                    <label for="result">Hasil atau peringkat</label>
                    <input type="text" id="result" name="result" value="{{ old('result', $achievement->result ?? '') }}"
                           placeholder="Mis. Juara 2, Finalis, Peserta" class="form-control @error('result') is-invalid @enderror">
                    @error('result')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group full">
                    <label for="description">Deskripsi</label>
                    <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $achievement->description ?? '') }}</textarea>
                    @error('description')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                @if (! $achievement)
                    <div class="form-group">
                        <label for="document_type">Jenis berkas bukti <span class="req">*</span></label>
                        <select id="document_type" name="document_type" class="form-control @error('document_type') is-invalid @enderror">
                            @foreach ($documentTypes as $value => $label)
                                <option value="{{ $value }}" @selected(old('document_type', 'sertifikat') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('document_type')<small class="field-error">{{ $message }}</small>@enderror
                    </div>

                    <div class="form-group">
                        <label for="document">Berkas bukti <span class="req">*</span></label>
                        <input type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png"
                               class="form-control @error('document') is-invalid @enderror">
                        @error('document')<small class="field-error">{{ $message }}</small>@enderror
                        <small class="muted">PDF, JPG, atau PNG. Maksimal 2 MB. Berkas tambahan bisa diunggah setelah prestasi tersimpan.</small>
                    </div>
                @elseif ($achievement->status === \App\Models\Achievement::STATUS_PERLU_REVISI)
                    <div class="form-group full">
                        <label for="revision_note">Catatan perbaikan untuk pemeriksa (opsional)</label>
                        <textarea id="revision_note" name="revision_note" rows="3" class="form-control @error('revision_note') is-invalid @enderror">{{ old('revision_note') }}</textarea>
                        @error('revision_note')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                @endif

                <div class="form-actions full">
                    <button type="submit" class="btn btn-primary">{{ $achievement ? 'Simpan Perubahan' : 'Kirim Prestasi' }}</button>
                    <a href="{{ $achievement ? route('achievements.show', $achievement) : route('achievements.index') }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
