<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableChange extends SchoolModel
{
    protected $casts = [
        'original_date' => 'date',
        'new_date' => 'date',
        'is_cancelled' => 'boolean',
    ];

    public function slot(): BelongsTo
    {
        return $this->belongsTo(TimetableSlot::class, 'timetable_slot_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
