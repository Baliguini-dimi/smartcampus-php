<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssuedDocument extends SchoolModel
{
    protected $casts = [
        'snapshot' => 'array',
        'revoked_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
