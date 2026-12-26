<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Instalment extends SchoolModel
{
    protected $casts = [
        'due_on' => 'date',
    ];

    public function enrolment(): BelongsTo
    {
        return $this->belongsTo(Enrolment::class);
    }
}
