@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $title }}</h2>
            @if ($intro)
                <p class="muted">{{ $intro }}</p>
            @endif
        </div>
        @if ($canCreate)
            <a href="{{ route($routeName . '.create') }}" class="btn btn-primary">+ Tambah {{ $singular }}</a>
        @endif
    </div>

    <div class="card">
        @if ($hasSearch || count($filters))
            <form method="GET" class="filter-bar">
                @if ($hasSearch)
                    <input type="search" name="q" value="{{ $keyword }}" class="form-control" placeholder="Cari...">
                @endif

                @foreach ($filters as $filter)
                    <select name="{{ $filter['name'] }}" class="form-control">
                        <option value="">{{ $filter['label'] }}</option>
                        @foreach ($filter['options'] as $value => $label)
                            <option value="{{ $value }}" @selected((string) request($filter['name']) === (string) $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                @endforeach

                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                @if (request()->query())
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-outline btn-sm">Reset</a>
                @endif
            </form>
        @endif

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        @foreach ($columns as $column)
                            <th>{{ $column['label'] }}</th>
                        @endforeach
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($records as $row)
                        <tr>
                            @foreach ($columns as $column)
                                <td>
                                    @php
                                        if (isset($column['badge'])) {
                                            [$badgeClass, $badgeText] = $column['badge']($row);
                                        } else {
                                            $cell = isset($column['value']) ? $column['value']($row) : data_get($row, $column['key']);
                                        }
                                    @endphp
                                    @if (isset($column['badge']))
                                        <span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
                                    @elseif ($cell instanceof \Carbon\CarbonInterface)
                                        {{ $cell->translatedFormat('d M Y') }}
                                    @elseif (is_bool($cell))
                                        <span class="badge {{ $cell ? 'badge-success' : 'badge-muted' }}">{{ $cell ? 'Ya' : 'Tidak' }}</span>
                                    @elseif ($cell === null || $cell === '')
                                        -
                                    @else
                                        {{ $cell }}
                                    @endif
                                </td>
                            @endforeach

                            <td class="actions">
                                @foreach ($extraActions($row) as $action)
                                    @if (($action['method'] ?? 'GET') === 'POST')
                                        <form method="POST" action="{{ $action['url'] }}" class="inline-form">
                                            @csrf
                                            <button type="submit" class="btn btn-sm {{ $action['class'] ?? 'btn-outline' }}">{{ $action['label'] }}</button>
                                        </form>
                                    @else
                                        <a href="{{ $action['url'] }}" class="btn btn-sm {{ $action['class'] ?? 'btn-outline' }}"
                                           @if (! empty($action['external'])) target="_blank" rel="noopener" @endif>{{ $action['label'] }}</a>
                                    @endif
                                @endforeach

                                @if ($canUpdate($row))
                                    <a href="{{ route($routeName . '.edit', $row->id) }}" class="btn btn-sm btn-outline">Ubah</a>
                                @endif

                                @if ($canDelete($row))
                                    <button type="button" class="btn btn-sm btn-danger-outline"
                                            data-delete-url="{{ route($routeName . '.destroy', $row->id) }}"
                                            data-delete-name="{{ $recordLabel($row) }}">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="{{ count($columns) + 1 }}" class="empty">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">
            <small class="muted">Menampilkan {{ $records->count() }} dari {{ $records->total() }} data</small>
            {{ $records->links() }}
        </div>
    </div>
@endsection
