<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationNote extends Model
{
    protected $fillable = ['verification_id', 'created_by', 'note'];

    public function verification(): BelongsTo
    {
        return $this->belongsTo(Verification::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
