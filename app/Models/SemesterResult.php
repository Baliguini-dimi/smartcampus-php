<?php

namespace App\Models;

use App\Enums\Decision;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SemesterResult extends SchoolModel
{
    protected $casts = [
        'snapshot' => 'array',
        'decision' => Decision::class,
        'is_latest' => 'boolean',
    ];

    public function deliberation(): BelongsTo
    {
        return $this->belongsTo(Deliberation::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
