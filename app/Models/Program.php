<?php

namespace App\Models;

use App\Enums\Cycle;
use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends SchoolModel
{
    protected $casts = [
        'cycle' => Cycle::class,
        'is_open' => 'boolean',
    ];

    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_id');
    }

    public function levels(): HasMany
    {
        return $this->hasMany(Level::class);
    }

    /** A program head sees only the programs he leads. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->role === Role::ProgramHead) {
            $query->where('head_id', $user->id);
        }
    }
}
