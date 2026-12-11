<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Membership extends Model
{
    public const STATUS_LABELS = [
        'menunggu' => 'Menunggu',
        'aktif' => 'Aktif',
        'ditolak' => 'Ditolak',
        'nonaktif' => 'Nonaktif',
    ];

    protected $fillable = [
        'student_id',
        'ukm_id',
        'position_id',
        'management_period_id',
        'status',
        'joined_at',
        'rejection_reason',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'joined_at' => 'date',
        'processed_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function ukm(): BelongsTo
    {
        return $this->belongsTo(Ukm::class);
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class);
    }

    public function managementPeriod(): BelongsTo
    {
        return $this->belongsTo(ManagementPeriod::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function getStatusClassAttribute(): string
    {
        return match ($this->status) {
            'aktif' => 'badge-success',
            'menunggu' => 'badge-warning',
            'ditolak' => 'badge-danger',
            default => 'badge-muted',
        };
    }
}
