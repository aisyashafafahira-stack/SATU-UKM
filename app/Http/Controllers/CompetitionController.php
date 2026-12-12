<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\CompetitionCategory;
use App\Models\UkmCategory;
use App\Support\Options;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CompetitionController extends CrudController
{
    protected string $model = Competition::class;
    protected string $routeName = 'competitions';
    protected string $title = 'Katalog Perlombaan';
    protected string $singular = 'perlombaan';
    protected array $viewRoles = ['admin', 'dosen', 'pengurus', 'anggota'];
    protected array $writeRoles = ['admin', 'pengurus'];
    protected array $searchable = ['name', 'organizer', 'description'];
    protected array $with = ['category', 'ukmCategories'];

    protected function intro(): ?string
    {
        return 'Pengurus dapat mengubah atau menghapus lomba yang diinputnya sendiri. Lomba rekomendasi untuk Anda ada di menu Rekomendasi Lomba.';
    }

    protected function orderBy(Builder $query): Builder
    {
        return $query->orderByDesc('registration_deadline');
    }

    protected function canManage(Model $record, string $action): bool
    {
        return $this->hasRole('admin') || $record->created_by === auth()->id();
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Lomba', 'value' => fn ($row) => $row->name . ' (' . $row->organizer . ')'],
            ['label' => 'Kategori', 'key' => 'category.name'],
            ['label' => 'Untuk UKM', 'value' => fn ($row) => $row->ukmCategories->pluck('name')->join(', ')],
            ['label' => 'Tingkat', 'value' => fn ($row) => Options::LEVELS[$row->level] ?? $row->level],
            ['label' => 'Pelaksanaan', 'key' => 'event_date'],
            ['label' => 'Tenggat', 'key' => 'registration_deadline'],
            ['label' => 'Pendaftaran', 'badge' => fn ($row) => $row->registration_deadline->gte(today())
                ? ['badge-success', 'Dibuka'] : ['badge-muted', 'Ditutup']],
        ];
    }

    protected function filters(): array
    {
        return [
            [
                'name' => 'competition_category_id', 'label' => 'Semua kategori lomba',
                'options' => CompetitionCategory::orderBy('name')->pluck('name', 'id')->all(),
                'apply' => fn ($query, $value) => $query->where('competition_category_id', $value),
            ],
            [
                'name' => 'level', 'label' => 'Semua tingkat', 'options' => Options::LEVELS,
                'apply' => fn ($query, $value) => $query->where('level', $value),
            ],
            [
                'name' => 'status', 'label' => 'Semua status',
                'options' => ['buka' => 'Pendaftaran dibuka', 'tutup' => 'Pendaftaran ditutup'],
                'apply' => fn ($query, $value) => $value === 'buka'
                    ? $query->open()
                    : $query->whereDate('registration_deadline', '<', today()),
            ],
        ];
    }

    protected function extraActions(Model $record): array
    {
        $actions = [];

        if ($record->registration_url) {
            $actions[] = ['label' => 'Tautan', 'url' => $record->registration_url, 'external' => true, 'class' => 'btn-outline'];
        }

        if ($this->hasRole('anggota') && $record->registration_deadline->gte(today())) {
            $actions[] = ['label' => 'Daftar', 'url' => route('registrations.create', ['competition' => $record->id]), 'class' => 'btn-primary'];
        }

        return $actions;
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama kompetisi', 'required' => true, 'full' => true],
            ['name' => 'organizer', 'label' => 'Penyelenggara', 'required' => true],
            ['name' => 'competition_category_id', 'label' => 'Kategori lomba', 'type' => 'select',
                'options' => CompetitionCategory::orderBy('name')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'level', 'label' => 'Tingkat', 'type' => 'select', 'options' => Options::LEVELS, 'required' => true],
            ['name' => 'registration_url', 'label' => 'Tautan pendaftaran', 'type' => 'url', 'placeholder' => 'https://'],
            ['name' => 'event_date', 'label' => 'Tanggal pelaksanaan', 'type' => 'date', 'required' => true],
            ['name' => 'event_end_date', 'label' => 'Tanggal selesai', 'type' => 'date'],
            ['name' => 'registration_deadline', 'label' => 'Tenggat pendaftaran', 'type' => 'date', 'required' => true],
            ['name' => 'ukm_category_ids', 'label' => 'Kategori UKM terkait (dasar rekomendasi)', 'type' => 'checkboxes', 'required' => true,
                'options' => UkmCategory::orderBy('name')->pluck('name', 'id')->all(),
                'selected' => $record ? $record->ukmCategories->pluck('id')->all() : []],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
            ['name' => 'requirements', 'label' => 'Persyaratan', 'type' => 'textarea'],
            ['name' => 'is_public', 'label' => 'Tampilkan di halaman publik (Guest)', 'type' => 'checkbox', 'value' => true],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:200'],
            'organizer' => ['required', 'string', 'max:200'],
            'competition_category_id' => ['required', 'exists:competition_categories,id'],
            'level' => ['required', Rule::in(array_keys(Options::LEVELS))],
            'registration_url' => ['nullable', 'url', 'max:500'],
            'event_date' => ['required', 'date'],
            'event_end_date' => ['nullable', 'date', 'after_or_equal:event_date'],
            'registration_deadline' => ['required', 'date', 'before_or_equal:event_date'],
            'ukm_category_ids' => ['required', 'array', 'min:1'],
            'ukm_category_ids.*' => ['exists:ukm_categories,id'],
            'description' => ['nullable', 'string', 'max:3000'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'is_public' => ['nullable', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'ukm_category_ids.required' => 'Pilih minimal satu kategori UKM terkait.',
            'registration_deadline.before_or_equal' => 'Tenggat pendaftaran tidak boleh melewati tanggal pelaksanaan.',
        ];
    }

    protected function beforeSave(array $data, ?Model $record, Request $request): array
    {
        if (! $record) {
            $data['created_by'] = $request->user()->id;
        }

        return $data;
    }

    protected function afterSave(Model $record, Request $request): void
    {
        $record->ukmCategories()->sync($request->input('ukm_category_ids', []));
    }

    protected function deleteBlockedReason(Model $record): ?string
    {
        return $record->registrations()->exists()
            ? 'Lomba ini sudah punya data pendaftaran sehingga tidak dapat dihapus.'
            : null;
    }
}
