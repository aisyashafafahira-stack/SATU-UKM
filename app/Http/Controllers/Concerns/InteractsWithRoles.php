<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Student;

/**
 * Helper untuk menanyakan "siapa yang sedang login dan UKM mana yang boleh dia akses".
 * Istilah peran di sini: admin, dosen, pengurus, anggota.
 * (Pengurus dan anggota sama-sama mahasiswa; pengurus = mahasiswa yang punya jabatan pengurus.)
 */
trait InteractsWithRoles
{
    /** Cache per ID pengguna (satu objek controller bisa melayani beberapa pengguna, mis. saat pengujian). */
    private array $managedIdsCache = [];

    protected function hasRole(string $role): bool
    {
        $user = auth()->user();

        return match ($role) {
            'admin' => $user->isAdminProdi(),
            'dosen' => $user->isDosen(),
            'pengurus' => count($this->managedUkmIds()) > 0,
            'anggota' => $user->isMahasiswa(),
            default => false,
        };
    }

    protected function hasAnyRole(array $roles): bool
    {
        foreach ($roles as $role) {
            if ($this->hasRole($role)) {
                return true;
            }
        }

        return false;
    }

    protected function currentStudent(): ?Student
    {
        return auth()->user()->student;
    }

    /** ID UKM yang dikelola user sebagai pengurus. */
    protected function managedUkmIds(): array
    {
        $userId = auth()->id();

        if (! isset($this->managedIdsCache[$userId])) {
            $this->managedIdsCache[$userId] = array_map('intval', auth()->user()->managedUkmIds());
        }

        return $this->managedIdsCache[$userId];
    }

    /** ID UKM binaan dosen yang sedang login. */
    protected function binaanUkmIds(): array
    {
        $lecturer = auth()->user()->lecturer;

        if (! $lecturer) {
            return [];
        }

        return $lecturer->ukms()->wherePivot('is_active', true)->pluck('ukms.id')->map(fn ($id) => (int) $id)->all();
    }

    /** UKM yang bisa dipantau sebagai staf: UKM binaan (dosen) digabung UKM yang dikelola (pengurus). */
    protected function staffUkmIds(): array
    {
        $ids = $this->managedUkmIds();

        if (auth()->user()->isDosen()) {
            $ids = array_merge($ids, $this->binaanUkmIds());
        }

        return array_values(array_unique($ids));
    }

    /** UKM yang diikuti user sebagai anggota aktif (termasuk yang dia kelola). */
    protected function memberUkmIds(): array
    {
        $student = $this->currentStudent();

        if (! $student) {
            return [];
        }

        return $student->memberships()->where('status', 'aktif')->pluck('ukm_id')->map(fn ($id) => (int) $id)->all();
    }
}
