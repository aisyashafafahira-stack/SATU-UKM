<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin_prodi';
    public const ROLE_DOSEN = 'dosen';
    public const ROLE_MAHASISWA = 'mahasiswa';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
    ];

    // ---------- Relasi ----------

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function lecturer(): HasOne
    {
        return $this->hasOne(Lecturer::class);
    }

    // ---------- Helper role ----------

    public function isAdminProdi(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDosen(): bool
    {
        return $this->role === self::ROLE_DOSEN;
    }

    public function isMahasiswa(): bool
    {
        return $this->role === self::ROLE_MAHASISWA;
    }

    /**
     * ID UKM yang dikelola user ini sebagai pengurus.
     * Pengurus = mahasiswa dengan keanggotaan aktif dan jabatan is_management = true.
     */
    public function managedUkmIds(): array
    {
        if (! $this->isMahasiswa() || ! $this->student) {
            return [];
        }

        return $this->student->managedUkmIds();
    }

    public function isPengurus(): bool
    {
        return count($this->managedUkmIds()) > 0;
    }

    public function getRoleLabelAttribute(): string
    {
        return match ($this->role) {
            self::ROLE_ADMIN => 'Admin Prodi',
            self::ROLE_DOSEN => 'Dosen Pembimbing',
            default => 'Mahasiswa',
        };
    }
}
