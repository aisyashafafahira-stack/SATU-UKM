<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UkmCategory extends Model
{
    protected $fillable = ['name', 'description'];

    public function ukms(): HasMany
    {
        return $this->hasMany(Ukm::class);
    }

    public function competitions(): BelongsToMany
    {
        return $this->belongsToMany(Competition::class, 'competition_ukm_category')->withTimestamps();
    }
}
