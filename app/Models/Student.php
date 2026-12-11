<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'study_program_id',
        'nim',
        'angkatan',
        'phone',
        'address',
        'photo',
    ];

    // ---------- Relasi ----------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function activityParticipations(): HasMany
    {
        return $this->hasMany(ActivityParticipant::class);
    }

    public function competitionRegistrations(): HasMany
    {
        return $this->hasMany(CompetitionRegistration::class);
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class);
    }

    // ---------- Helper ----------

    /** ID UKM tempat mahasiswa ini menjadi pengurus (keanggotaan aktif + jabatan pengurus). */
    public function managedUkmIds(): array
    {
        return $this->memberships()
            ->where('status', 'aktif')
            ->whereHas('position', fn ($query) => $query->where('is_management', true))
            ->pluck('ukm_id')
            ->unique()
            ->values()
            ->all();
    }

    /** ID kategori UKM dari semua UKM yang sedang diikuti (dipakai untuk rekomendasi lomba). */
    public function activeUkmCategoryIds(): array
    {
        $ukmIds = $this->memberships()->where('status', 'aktif')->pluck('ukm_id');

        return Ukm::whereIn('id', $ukmIds)
            ->pluck('ukm_category_id')
            ->unique()
            ->values()
            ->all();
    }
}
