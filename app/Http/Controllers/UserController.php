<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Options;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends CrudController
{
    protected string $model = User::class;
    protected string $routeName = 'users';
    protected string $title = 'Akun Pengguna';
    protected string $singular = 'akun pengguna';
    protected array $searchable = ['name', 'email'];

    protected function columns(): array
    {
        return [
            ['label' => 'Nama', 'key' => 'name'],
            ['label' => 'Email', 'key' => 'email'],
            ['label' => 'Role', 'value' => fn ($row) => $row->role_label],
            ['label' => 'Aktif', 'value' => fn ($row) => $row->is_active],
        ];
    }

    protected function filters(): array
    {
        return [[
            'name' => 'role',
            'label' => 'Semua role',
            'options' => Options::ROLES,
            'apply' => fn ($query, $value) => $query->where('role', $value),
        ]];
    }

    protected function fields(?Model $record): array
    {
        return [
            ['name' => 'name', 'label' => 'Nama lengkap', 'required' => true],
            ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true],
            ['name' => 'password', 'label' => 'Kata sandi', 'type' => 'password', 'required' => ! $record,
                'help' => $record ? 'Kosongkan jika tidak ingin mengubah kata sandi.' : 'Minimal 8 karakter.'],
            ['name' => 'role', 'label' => 'Role', 'type' => 'select', 'options' => Options::ROLES, 'required' => true,
                'help' => 'Pengurus UKM adalah mahasiswa yang diberi jabatan pengurus di menu Keanggotaan.'],
            ['name' => 'is_active', 'label' => 'Akun aktif (dapat login)', 'type' => 'checkbox', 'value' => true],
        ];
    }

    protected function rules(?Model $record): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record?->id)],
            'password' => $record ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(array_keys(Options::ROLES))],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    protected function beforeSave(array $data, ?Model $record, Request $request): array
    {
        if ($record && empty($data['password'])) {
            unset($data['password']);
        }

        // Admin tidak boleh menonaktifkan atau menurunkan akunnya sendiri.
        if ($record && $record->id === $request->user()->id) {
            $data['is_active'] = true;
            $data['role'] = $record->role;
        }

        return $data;
    }

    protected function deleteBlockedReason(Model $record): ?string
    {
        return $record->id === auth()->id() ? 'Anda tidak dapat menghapus akun yang sedang dipakai.' : null;
    }
}
