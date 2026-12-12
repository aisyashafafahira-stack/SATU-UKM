@extends('layouts.app')

@section('title', 'Profil Saya')

@section('content')
    <div class="page-head">
        <div>
            <h2>Profil Saya</h2>
            <p class="muted">
                {{ $user->role_label }}
                @if ($student) &middot; NIM {{ $student->nim }} @endif
                @if ($lecturer) &middot; NIDN {{ $lecturer->nidn }} @endif
            </p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST" action="{{ route('profile.update') }}" class="form form-grid" novalidate>
                @csrf
                @method('PUT')

                <div class="form-group">
                    <label for="name">Nama lengkap <span class="req">*</span></label>
                    <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}"
                           class="form-control @error('name') is-invalid @enderror" required>
                    @error('name')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="req">*</span></label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                           class="form-control @error('email') is-invalid @enderror" required>
                    @error('email')<small class="field-error">{{ $message }}</small>@enderror
                </div>

                @if ($student || $lecturer)
                    <div class="form-group">
                        <label for="phone">Nomor telepon</label>
                        <input type="text" id="phone" name="phone"
                               value="{{ old('phone', $student->phone ?? $lecturer->phone ?? '') }}"
                               class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                @endif

                @if ($student)
                    <div class="form-group full">
                        <label for="address">Alamat</label>
                        <textarea id="address" name="address" rows="3" class="form-control @error('address') is-invalid @enderror">{{ old('address', $student->address) }}</textarea>
                        @error('address')<small class="field-error">{{ $message }}</small>@enderror
                    </div>
                @endif

                <div class="form-group">
                    <label for="password">Kata sandi baru</label>
                    <input type="password" id="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password">
                    @error('password')<small class="field-error">{{ $message }}</small>@enderror
                    <small class="muted">Kosongkan jika tidak ingin mengubah. Minimal 8 karakter.</small>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Ulangi kata sandi baru</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" autocomplete="new-password">
                </div>

                <div class="form-actions full">
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endsection
