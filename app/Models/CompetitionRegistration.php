<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompetitionRegistration extends Model
{
    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu pemeriksaan',
        'terverifikasi' => 'Terverifikasi',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
    ];

    protected $fillable = [
        'competition_id',
        'student_id',
        'ukm_id',
        'status',
        'registered_at',
        'note',
        'checked_by',
        'checked_at',
    ];

    protected $casts = [
        'registered_at' => 'datetime',
        'checked_at' => 'datetime',
    ];

    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function ukm(): BelongsTo
    {
        return $this->belongsTo(Ukm::class);
    }

    public function checker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'terverifikasi' => 'badge-success',
            'menunggu' => 'badge-warning',
            'ditolak' => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
