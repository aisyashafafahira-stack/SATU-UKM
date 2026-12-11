<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lecturer extends Model
{
    protected $fillable = [
        'user_id',
        'study_program_id',
        'nidn',
        'academic_title',
        'phone',
        'photo',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LecturerUkmAssignment::class);
    }

    /** UKM binaan lewat tabel penghubung lecturer_ukm_assignments. */
    public function ukms(): BelongsToMany
    {
        return $this->belongsToMany(Ukm::class, 'lecturer_ukm_assignments')
            ->withPivot('start_date', 'end_date', 'is_active')
            ->withTimestamps();
    }
}
