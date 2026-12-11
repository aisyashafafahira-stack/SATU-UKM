<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Achievement extends Model
{
    public const STATUS_MENUNGGU_PENGURUS = 'menunggu_pengurus';
    public const STATUS_MENUNGGU_DOSEN = 'menunggu_dosen';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_PERLU_REVISI = 'perlu_revisi';
    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LABELS = [
        self::STATUS_MENUNGGU_PENGURUS => 'Menunggu pemeriksaan pengurus',
        self::STATUS_MENUNGGU_DOSEN => 'Menunggu validasi dosen',
        self::STATUS_DISETUJUI => 'Disetujui',
        self::STATUS_PERLU_REVISI => 'Perlu revisi',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $fillable = [
        'student_id',
        'ukm_id',
        'competition_id',
        'title',
        'organizer',
        'participation_type',
        'level',
        'result',
        'achievement_date',
        'description',
        'status',
        'is_published',
    ];

    protected $casts = [
        'achievement_date' => 'date',
        'is_published' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function ukm(): BelongsTo
    {
        return $this->belongsTo(Ukm::class);
    }

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AchievementDocument::class);
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(Verification::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_DISETUJUI => 'badge-success',
            self::STATUS_MENUNGGU_PENGURUS => 'badge-warning',
            self::STATUS_MENUNGGU_DOSEN => 'badge-info',
            self::STATUS_PERLU_REVISI => 'badge-orange',
            self::STATUS_DITOLAK => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
