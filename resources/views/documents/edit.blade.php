@extends('layouts.app')

@section('title', 'Ubah Berkas Bukti')

@section('content')
    <div class="page-head">
        <div>
            <h2>Ubah Berkas Bukti</h2>
            <p class="muted">Berkas saat ini: {{ $document->original_name }}</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('documents.update', $document) }}" enctype="multipart/form-data" class="form" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="document_type">Jenis berkas <span class="req">*</span></label>
                    <select id="document_type" name="document_type" class="form-control @error('document_type') is-invalid @enderror">
                        @foreach ($documentTypes as $value => $label)
                            <option value="{{ $value }}" @selected(old('document_type', $document->document_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('document_type')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="document">Ganti berkas (opsional)</label>
                    <input type="file" id="document" name="document" accept=".pdf,.jpg,.jpeg,.png" class="form-control @error('document') is-invalid @enderror">
                    @error('document')<small class="field-error">{{ $message }}</small>@enderror
                    <small class="muted">PDF, JPG, atau PNG. Maksimal 2 MB. Kosongkan jika hanya mengubah jenis berkas.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route('achievements.show', $document->achievement_id) }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
