<?php

namespace App\Http\Controllers;

use App\Models\ActivityCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class ActivityCategoryController extends CrudController
{
    protected string $model = ActivityCategory::class;
    protected string $routeName = 'activity-categories';
    protected string $title = 'Kategori Kegiatan';
    protected string $singular = 'kategori kegiatan';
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
            'name' => ['required', 'string', 'max:100', Rule::unique('activity_categories', 'name')->ignore($record?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
