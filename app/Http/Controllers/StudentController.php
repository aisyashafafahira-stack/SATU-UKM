<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class StudentController extends CrudController
{
    protected string $model = Student::class;
    protected string $routeName = 'students';
    protected string $title = 'Profil Mahasiswa';
    protected string $singular = 'profil mahasiswa';
    protected array $searchable = ['nim', 'user.name', 'user.email'];
    protected array $with = ['user', 'studyProgram'];

    protected function columns(): array
    {
        return [
            ['label' => 'NIM', 'key' => 'nim'],
            ['label' => 'Nama', 'key' => 'user.name'],
            ['label' => 'Email', 'key' => 'user.email'],
            ['label' => 'Program Studi', 'key' => 'studyProgram.name'],
            ['label' => 'Angkatan', 'key' => 'angkatan'],
            ['label' => 'Telepon', 'key' => 'phone'],
        ];
    }

    protected function filters(): array
    {
        return [[
            'name' => 'study_program_id',
            'label' => 'Semua program studi',
            'options' => StudyProgram::orderBy('name')->pluck('name', 'id')->all(),
            'apply' => fn ($query, $value) => $query->where('study_program_id', $value),
        ]];
    }

    protected function recordLabel(Model $record): string
    {
        return $record->nim . ' - ' . ($record->user->name ?? '');
    }

    protected function fields(?Model $record): array
    {
        // Akun mahasiswa yang belum punya profil (plus akun milik profil yang sedang diubah)
        $users = User::where('role', 'mahasiswa')
            ->where(function ($query) use ($record) {
                $query->whereDoesntHave('student');
                if ($record) {
                    $query->orWhere('id', $record->user_id);
                }
            })
            ->orderBy('name')->get()
            ->mapWithKeys(fn ($user) => [$user->id => $user->name . ' (' . $user->email . ')'])
            ->all();

        return [
            ['name' => 'user_id', 'label' => 'Akun pengguna', 'type' => 'select', 'options' => $users, 'required' => true,
                'help' => 'Hanya akun ber-role Mahasiswa yang belum punya profil. Buat akunnya dulu di menu Akun Pengguna.'],
            ['name' => 'study_program_id', 'label' => 'Program studi', 'type' => 'select',
                'options' => StudyProgram::orderBy('name')->pluck('name', 'id')->all(), 'required' => true],
            ['name' => 'nim', 'label' => 'NIM', 'required' => true],
            ['name' => 'angkatan', 'label' => 'Angkatan (tahun masuk)', 'type' => 'number', 'min' => 2000, 'max' => 2100, 'required' => true],
            ['name' => 'phone', 'label' => 'Nomor telepon'],
            ['name' => 'address', 'label' => 'Alamat', 'type' => 'textarea'],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'user_id' => ['required', Rule::exists('users', 'id')->where('role', 'mahasiswa'), Rule::unique('students', 'user_id')->ignore($record?->id)],
            'study_program_id' => ['required', 'exists:study_programs,id'],
            'nim' => ['required', 'string', 'max:20', Rule::unique('students', 'nim')->ignore($record?->id)],
            'angkatan' => ['required', 'integer', 'between:2000,2100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ];
    }
}
