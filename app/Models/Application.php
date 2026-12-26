<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Application extends SchoolModel
{
    protected $casts = [
        'status' => ApplicationStatus::class,
    ];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }
}
