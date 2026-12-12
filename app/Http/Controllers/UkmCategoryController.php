<?php

namespace App\Http\Controllers;

use App\Models\UkmCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class UkmCategoryController extends CrudController
{
    protected string $model = UkmCategory::class;
    protected string $routeName = 'ukm-categories';
    protected string $title = 'Kategori UKM';
    protected string $singular = 'kategori UKM';
    protected array $searchable = ['name', 'description'];

    protected function columns(): array
    {
        return [
            ['label' => 'Nama', 'key' => 'name'],
            ['label' => 'Deskripsi', 'key' => 'description'],
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama', 'required' => true],
            ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('ukm_categories', 'name')->ignore($record?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
