<?php

namespace App\Http\Controllers;

use App\Models\StudyProgram;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class StudyProgramController extends CrudController
{
    protected string $model = StudyProgram::class;
    protected string $routeName = 'study-programs';
    protected string $title = 'Program Studi';
    protected string $singular = 'program studi';
    protected array $searchable = ['code', 'name', 'faculty'];

    protected function columns(): array
    {
        return [
            ['label' => 'Kode', 'key' => 'code'],
            ['label' => 'Nama Program Studi', 'key' => 'name'],
            ['label' => 'Fakultas', 'key' => 'faculty'],
        ];
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'code', 'label' => 'Kode', 'required' => true],
            ['name' => 'name', 'label' => 'Nama program studi', 'required' => true],
            ['name' => 'faculty', 'label' => 'Fakultas'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'code' => ['required', 'string', 'max:20', Rule::unique('study_programs', 'code')->ignore($record?->id)],
            'name' => ['required', 'string', 'max:150'],
            'faculty' => ['nullable', 'string', 'max:150'],
        ];
    }
}
