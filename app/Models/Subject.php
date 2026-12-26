<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends SchoolModel
{
    public function unit(): BelongsTo
    {
        return $this->belongsTo(TeachingUnit::class, 'teaching_unit_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
