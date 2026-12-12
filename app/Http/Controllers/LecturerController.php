<?php

namespace App\Http\Controllers;

use App\Models\Lecturer;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class LecturerController extends CrudController
{
    protected string $model = Lecturer::class;
    protected string $routeName = 'lecturers';
    protected string $title = 'Profil Dosen';
    protected string $singular = 'profil dosen';
    protected array $searchable = ['nidn', 'user.name', 'user.email'];
    protected array $with = ['user', 'studyProgram'];

    protected function columns(): array
    {
        return [
            ['label' => 'NIDN', 'key' => 'nidn'],
            ['label' => 'Nama', 'key' => 'user.name'],
            ['label' => 'Email', 'key' => 'user.email'],
            ['label' => 'Program Studi', 'key' => 'studyProgram.name'],
            ['label' => 'Jabatan Akademik', 'key' => 'academic_title'],
            ['label' => 'Telepon', 'key' => 'phone'],
        ];
    }

    protected function recordLabel(Model $record): string
    {
        return $record->nidn . ' - ' . ($record->user->name ?? '');
    }

    protected function fields(?Model $record): array
    {
        $users = User::where('role', 'dosen')
            ->where(function ($query) use ($record) {
                $query->whereDoesntHave('lecturer');
                if ($record) {
                    $query->orWhere('id', $record->user_id);
                }
            })
            ->orderBy('name')->get()
            ->mapWithKeys(fn ($user) => [$user->id => $user->name . ' (' . $user->email . ')'])
            ->all();

        return [
            ['name' => 'user_id', 'label' => 'Akun pengguna', 'type' => 'select', 'options' => $users, 'required' => true,
                'help' => 'Hanya akun ber-role Dosen Pembimbing yang belum punya profil.'],
            ['name' => 'study_program_id', 'label' => 'Program studi', 'type' => 'select',
                'options' => StudyProgram::orderBy('name')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'nidn', 'label' => 'NIDN', 'required' => true],
            ['name' => 'academic_title', 'label' => 'Jabatan akademik'],
            ['name' => 'phone', 'label' => 'Nomor telepon'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'dosen'), Rule::unique('lecturers', 'user_id')->ignore($record?->id)],
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'nidn' => ['required', 'string', 'max:20', Rule::unique('lecturers', 'nidn')->ignore($record?->id)],
            'academic_title' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
