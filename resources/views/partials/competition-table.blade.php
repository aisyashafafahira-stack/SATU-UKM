<div class="table-wrap">
    <table class="table">
        <thead>
            <tr>
                <th>Lomba</th>
                <th>Kategori</th>
                <th>Tingkat</th>
                <th>Pelaksanaan</th>
                <th>Tenggat</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($competitions as $competition)
                <tr>
                    <td>
                        <strong>{{ $competition->name }}</strong><br>
                        <small class="muted">{{ $competition->organizer }}</small>
                    </td>
                    <td>{{ $competition->category->name }}</td>
                    <td>{{ ucfirst($competition->level) }}</td>
                    <td>{{ $competition->event_date->translatedFormat('d M Y') }}</td>
                    <td>{{ $competition->registration_deadline->translatedFormat('d M Y') }}</td>
                    <td>
                        @if ($competition->registration_url)
                            <a href="{{ $competition->registration_url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Tautan</a>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">Belum ada lomba yang sesuai.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
