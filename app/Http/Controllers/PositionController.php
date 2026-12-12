<?php

namespace App\Http\Controllers;

use App\Models\Position;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class PositionController extends CrudController
{
    protected string $model = Position::class;
    protected string $routeName = 'positions';
    protected string $title = 'Jabatan UKM';
    protected string $singular = 'jabatan';
    protected array $searchable = ['name'];

    protected function intro(): ?string
    {
        return 'Jabatan bertanda "pengurus" membuat pemegangnya bisa mengelola UKM-nya (Panel Pengurus).';
    }

    protected function columns(): array
    {
        return [
            ['label' => 'Nama Jabatan', 'key' => 'name'],
            ['label' => 'Pengurus', 'value' => fn ($row) => $row->is_management],
            ['label' => 'Deskripsi', 'key' => 'description'],
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama jabatan', 'required' => true],
            ['name' => 'is_management', 'label' => 'Jabatan pengurus (bisa mengelola UKM)', 'type' => 'checkbox'],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('positions', 'name')->ignore($record?->id)],
            'is_management' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
