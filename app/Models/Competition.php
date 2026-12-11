<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Competition extends Model
{
    protected $fillable = [
        'competition_category_id',
        'created_by',
        'name',
        'organizer',
        'description',
        'level',
        'event_date',
        'event_end_date',
        'registration_deadline',
        'registration_url',
        'requirements',
        'is_public',
    ];

    protected $casts = [
        'event_date' => 'date',
        'event_end_date' => 'date',
        'registration_deadline' => 'date',
        'is_public' => 'boolean',
    ];

    // ---------- Relasi ----------

    public function category(): BelongsTo
    {
        return $this->belongsTo(CompetitionCategory::class, 'competition_category_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Kategori UKM yang cocok dengan lomba ini (dasar rekomendasi). */
    public function ukmCategories(): BelongsToMany
    {
        return $this->belongsToMany(UkmCategory::class, 'competition_ukm_category')->withTimestamps();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CompetitionRegistration::class);
    }

    // ---------- Scope (filter yang bisa dipakai ulang) ----------

    /** Lomba yang pendaftarannya belum ditutup. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereDate('registration_deadline', '>=', today());
    }

    /** Lomba yang boleh tampil di halaman Guest. */
    public function scopePublicOnly(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    /** Lomba yang cocok dengan salah satu kategori UKM yang diberikan. */
    public function scopeForUkmCategories(Builder $query, array $categoryIds): Builder
    {
        return $query->whereHas('ukmCategories', function ($q) use ($categoryIds) {
            $q->whereIn('ukm_categories.id', $categoryIds);
        });
    }
}
