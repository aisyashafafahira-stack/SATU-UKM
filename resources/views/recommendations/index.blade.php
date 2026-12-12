@extends('layouts.app')

@section('title', 'Rekomendasi Lomba')

@section('content')
    <div class="page-head">
        <div>
            <h2>Rekomendasi Lomba untuk Anda</h2>
            <p class="muted">Lomba dicocokkan dengan kategori UKM yang Anda ikuti, dan hanya yang pendaftarannya masih dibuka.</p>
        </div>
    </div>

    @forelse ($groups as $group)
        @php $membership = $group['membership']; @endphp
        <div class="card">
            <div class="card-head">
                <h3>Karena Anda anggota {{ $membership->ukm->name }}</h3>
                <small class="muted">Kategori UKM: {{ $membership->ukm->category->name }} &middot; Jabatan: {{ $membership->position->name }}</small>
            </div>
            <div class="card-body">
                <div class="rec-grid">
                    @forelse ($group['competitions'] as $competition)
                        <article class="rec-card">
                            <span class="badge badge-info">{{ $competition->category->name }}</span>
                            <h4>{{ $competition->name }}</h4>
                            <p class="muted">{{ $competition->organizer }} &middot; {{ ucfirst($competition->level) }}</p>
                            <p>
                                <small>Pelaksanaan: {{ $competition->event_date->translatedFormat('d M Y') }}</small><br>
                                <small>Tenggat: <strong>{{ $competition->registration_deadline->translatedFormat('d M Y') }}</strong></small>
                            </p>
                            <div class="rec-actions">
                                @if ($competition->registration_url)
                                    <a href="{{ $competition->registration_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Tautan</a>
                                @endif
                                @if (in_array($competition->id, $registeredIds))
                                    <span class="badge badge-success">Sudah didaftarkan</span>
                                @else
                                    <a href="{{ route('registrations.create', ['competition' => $competition->id, 'ukm' => $membership->ukm_id]) }}"
                                       class="btn btn-sm btn-primary">Daftar</a>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="empty">Belum ada lomba yang sesuai untuk UKM ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @empty
        <div class="card">
            <div class="card-body">
                <p class="empty">Anda belum menjadi anggota aktif UKM mana pun, jadi belum ada rekomendasi.
                    <a href="{{ route('applications.create') }}">Ajukan keanggotaan</a> terlebih dahulu.</p>
            </div>
        </div>
    @endforelse
@endsection
