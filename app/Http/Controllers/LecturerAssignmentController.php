<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use App\Models\LecturerUkmAssignment;
use App\Models\Ukm;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class LecturerAssignmentController extends CrudController
{
    protected string $model = LecturerUkmAssignment::class;
    protected string $routeName = 'assignments';
    protected string $title = 'Penugasan Dosen Pembimbing';
    protected string $singular = 'penugasan dosen';
    protected array $searchable = ['lecturer.user.name', 'ukm.name'];
    protected array $with = ['lecturer.user', 'ukm'];

    protected function columns(): array
    {
        return [
            ['label' => 'Dosen', 'key' => 'lecturer.user.name'],
            ['label' => 'UKM', 'key' => 'ukm.name'],
            ['label' => 'Mulai', 'key' => 'start_date'],
            ['label' => 'Selesai', 'key' => 'end_date'],
            ['label' => 'Aktif', 'value' => fn ($row) => $row->is_active],
        ];
    }

    protected function recordLabel(Model $record): string
    {
        return ($record->lecturer->user->name ?? '-') . ' - ' . ($record->ukm->name ?? '-');
    }

    protected function fields(?Model $record): array
    {
        $lecturers = Lecturer::with('user')->get()
            ->mapWithKeys(fn ($lecturer) => [$lecturer->id => $lecturer->user->name . ' (' . $lecturer->nidn . ')'])
            ->all();

        return [
            ['name' => 'lecturer_id', 'label' => 'Dosen pembimbing', 'type' => 'select', 'options' => $lecturers, 'required' => true],
            ['name' => 'ukm_id', 'label' => 'UKM', 'type' => 'select', 'options' => Ukm::orderBy('name')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'start_date', 'label' => 'Mulai bertugas', 'type' => 'date', 'required' => true],
            ['name' => 'end_date', 'label' => 'Selesai bertugas', 'type' => 'date'],
            ['name' => 'is_active', 'label' => 'Penugasan aktif', 'type' => 'checkbox', 'value' => true],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'lecturer_id' => ['required', 'exists:lecturers,id'],
            'ukm_id' => ['required', 'exists:ukms,id'],
            'start_date' => [
                'required', 'date',
                Rule::unique('lecturer_ukm_assignments', 'start_date')
                    ->where(fn ($query) => $query
                        ->where('lecturer_id', request('lecturer_id'))
                        ->where('ukm_id', request('ukm_id')))
                    ->ignore($record?->id),
            ],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function messages(): array
    {
        return ['start_date.unique' => 'Penugasan dosen ke UKM ini dengan tanggal mulai yang sama sudah ada.'];
    }
}
