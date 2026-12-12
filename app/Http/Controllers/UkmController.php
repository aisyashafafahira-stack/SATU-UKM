<?php

namespace App\Http\Controllers;

use App\Models\Ukm;
use App\Models\UkmCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class UkmController extends CrudController
{
    protected string $model = Ukm::class;
    protected string $routeName = 'ukms';
    protected string $title = 'UKM';
    protected string $singular = 'UKM';
    protected array $viewRoles = ['admin', 'dosen', 'pengurus', 'anggota'];
    protected array $writeRoles = ['admin', 'pengurus'];
    protected array $searchable = ['code', 'name', 'description'];
    protected array $with = ['category'];

    protected function intro(): ?string
    {
        if ($this->hasRole('admin')) {
            return 'Kelola data UKM. Pengurus hanya dapat mengubah deskripsi dan kontak UKM-nya.';
        }

        return $this->hasRole('dosen') ? 'UKM yang Anda bina.' : 'Daftar UKM. Klik "Ajukan" untuk mengajukan keanggotaan.';
    }

    protected function scope(Builder $query): Builder
    {
        $query->withCount(['memberships as active_members' => fn ($member) => $member->where('status', 'aktif')]);

        if ($this->hasRole('admin')) {
            return $query;
        }

        if (auth()->user()->isDosen()) {
            return $query->whereIn('id', $this->binaanUkmIds());
        }

        // Mahasiswa: semua UKM aktif, ditambah UKM yang dikelolanya
        return $query->where(fn ($where) => $where->where('is_active', true)->orWhereIn('id', $this->managedUkmIds()));
    }

    protected function can(string $action, ?Model $record = null): bool
    {
        if (in_array($action, ['create', 'delete'], true)) {
            return $this->hasRole('admin');
        }

        return parent::can($action, $record);
    }

    protected function canManage(Model $record, string $action): bool
    {
        return $this->hasRole('admin') || in_array($record->id, $this->managedUkmIds(), true);
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'key' => 'code'],
            ['label' => 'Nama UKM', 'key' => 'name'],
            ['label' => 'Kategori', 'key' => 'category.name'],
            ['label' => 'Anggota Aktif', 'key' => 'active_members'],
            ['label' => 'Kontak', 'key' => 'contact'],
            ['label' => 'Aktif', 'value' => fn ($row) => $row->is_active],
        ];
    }

    protected function filters(): array
    {
        return [[
            'name' => 'ukm_category_id',
            'label' => 'Semua kategori',
            'options' => UkmCategory::orderBy('name')->pluck('name', 'id')->all(),
            'apply' => fn ($query, $value) => $query->where('ukm_category_id', $value),
        ]];
    }

    protected function extraActions(Model $record): array
    {
        if ($this->hasRole('anggota') && ! in_array($record->id, $this->memberUkmIds(), true)) {
            return [['label' => 'Ajukan', 'url' => route('applications.create', ['ukm' => $record->id]), 'class' => 'btn-primary']];
        }

        return [];
    }

    protected function fields(?Model $record): array
    {
        $descriptionFields = [
            ['name' => 'description', 'label' => 'Deskripsi (tampil di halaman publik)', 'type' => 'textarea'],
            ['name' => 'contact', 'label' => 'Kontak atau Instagram'],
        ];

        if (! $this->hasRole('admin')) {
            return $descriptionFields;
        }

        return array_merge([
            ['name' => 'ukm_category_id', 'label' => 'Kategori UKM', 'type' => 'select',
                'options' => UkmCategory::orderBy('name')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'code', 'label' => 'Kode UKM', 'required' => true],
            ['name' => 'name', 'label' => 'Nama UKM', 'required' => true],
        ], $descriptionFields, [
            ['name' => 'is_active', 'label' => 'UKM aktif (tampil di halaman publik)', 'type' => 'checkbox', 'value' => true],
        ]);
    }

    protected function rules(?Model $record): array
    {
        return [
            'ukm_category_id' => ['required', 'exists:ukm_categories,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('ukms', 'code')->ignore($record?->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'contact' => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function deleteBlockedReason(Model $record): ?string
    {
        return $record->memberships()->exists()
            ? 'UKM ini sudah punya data keanggotaan. Nonaktifkan saja UKM-nya agar riwayat tetap ada.'
            : null;
    }
}
