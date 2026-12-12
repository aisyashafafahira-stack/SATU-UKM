@extends('layouts.app')

@section('title', ($record ? 'Ubah ' : 'Tambah ') . $singular)

@section('content')
    <div class="page-head">
        <div>
            <h2>{{ $record ? 'Ubah' : 'Tambah' }} {{ $singular }}</h2>
            <p class="muted">Isian bertanda <span class="req">*</span> wajib diisi.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form method="POST"
                  action="{{ $record ? route($routeName . '.update', $record->id) : route($routeName . '.store') }}"
                  class="form form-grid" novalidate>
                @csrf
                @if ($record)
                    @method('PUT')
                @endif

                @foreach ($fields as $field)
                    @php
                        $name = $field['name'];
                        $type = $field['type'] ?? 'text';
                        $default = $field['value'] ?? (($record && $type !== 'password') ? $record->{$name} : null);
                        if ($default instanceof \Carbon\CarbonInterface) {
                            $default = $default->format('Y-m-d');
                        }
                        $value = old($name, $default);
                        $full = in_array($type, ['textarea', 'checkboxes'], true) || ! empty($field['full']);
                    @endphp

                    <div class="form-group {{ $full ? 'full' : '' }}">
                        @if ($type === 'checkbox')
                            <label class="checkbox">
                                <input type="checkbox" name="{{ $name }}" value="1" @checked(session()->hasOldInput() ? old($name) : $default)>
                                <span>{{ $field['label'] }}</span>
                            </label>
                        @else
                            <label for="f_{{ $name }}">
                                {{ $field['label'] }}
                                @if (! empty($field['required']))<span class="req">*</span>@endif
                            </label>

                            @if ($type === 'textarea')
                                <textarea id="f_{{ $name }}" name="{{ $name }}" rows="4"
                                          class="form-control @error($name) is-invalid @enderror"
                                          placeholder="{{ $field['placeholder'] ?? '' }}">{{ $value }}</textarea>
                            @elseif ($type === 'select')
                                <select id="f_{{ $name }}" name="{{ $name }}" class="form-control @error($name) is-invalid @enderror">
                                    <option value="">-- Pilih --</option>
                                    @foreach ($field['options'] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @elseif ($type === 'checkboxes')
                                <div class="checkbox-list">
                                    @foreach ($field['options'] as $optionValue => $optionLabel)
                                        <label class="checkbox">
                                            <input type="checkbox" name="{{ $name }}[]" value="{{ $optionValue }}"
                                                   @checked(in_array($optionValue, (array) old($name, $field['selected'] ?? [])))>
                                            <span>{{ $optionLabel }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            @else
                                <input type="{{ $type }}" id="f_{{ $name }}" name="{{ $name }}"
                                       value="{{ $type === 'password' ? '' : $value }}"
                                       class="form-control @error($name) is-invalid @enderror"
                                       placeholder="{{ $field['placeholder'] ?? '' }}"
                                       @if (isset($field['min'])) min="{{ $field['min'] }}" @endif
                                       @if (isset($field['max'])) max="{{ $field['max'] }}" @endif>
                            @endif
                        @endif

                        @error($name)
                            <small class="field-error">{{ $message }}</small>
                        @enderror
                        @if (! empty($field['help']))
                            <small class="muted">{{ $field['help'] }}</small>
                        @endif
                    </div>
                @endforeach

                <div class="form-actions full">
                    <button type="submit" class="btn btn-primary">Simpan</button>
                    <a href="{{ route($routeName . '.index') }}" class="btn btn-outline">Batal</a>
                </div>
            </form>
        </div>
    </div>
@endsection
