<?php

namespace App\Http\Controllers;

use App\Models\CompetitionCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CompetitionCategoryController extends CrudController
{
    protected string $model = CompetitionCategory::class;
    protected string $routeName = 'competition-categories';
    protected string $title = 'Kategori Perlombaan';
    protected string $singular = 'kategori perlombaan';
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
            'name' => ['required', 'string', 'max:100', Rule::unique('competition_categories', 'name')->ignore($record?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
