@extends('layouts.app')

@section('title', 'Ajukan Keanggotaan')

@section('content')
    <div class="page-head">
        <div>
            <h2>Ajukan Keanggotaan UKM</h2>
            <p class="muted">
                @if ($period)
                    Pengajuan berlaku untuk periode <strong>{{ $period->name }}</strong>. Pengurus UKM akan memprosesnya.
                @else
                    Belum ada periode aktif. Hubungi Admin Prodi.
                @endif
            </p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('applications.store') }}" class="form" novalidate>
                @csrf
                <div class="form-group">
                    <label for="ukm_id">Pilih UKM <span class="req">*</span></label>
                    <select name="ukm_id" id="ukm_id" class="form-control @error('ukm_id') is-invalid @enderror" required>
                        <option value="">-- Pilih UKM --</option>
                        @foreach ($ukms as $ukm)
                            <option value="{{ $ukm->id }}" @selected((int) old('ukm_id', $selected) === $ukm->id)>
                                {{ $ukm->name }} ({{ $ukm->category->name }})
                            </option>
                        @endforeach
                    </select>
                    @error('ukm_id')<small class="field-error">{{ $message }}</small>@enderror
                    <small class="muted">UKM yang sudah Anda ikuti atau sedang diajukan tidak muncul di daftar ini.</small>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
                    <a href="{{ route('applications.index') }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
