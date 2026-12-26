<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class School extends Model
{
    /** Default rules, sourced in docs/REGLES-METIER.md. A school may change them; past results keep the rules of their day. */
    public const RULES = [
        'pass_mark' => 1000,
        // Under this mark, a subject blocks its unit. 0: no eliminatory mark.
        'floor_mark' => 0,
        'compensate_units' => true,
        // Under this average, a unit cannot be compensated by the others.
        'compensation_floor' => 500,
        'resit_keeps' => 'best',
        'continuous_weight' => 40,
        'exam_weight' => 60,
        'absence_alert_hours' => 10,
        'mentions' => [[1600, 'Très bien'], [1400, 'Bien'], [1200, 'Assez bien'], [1000, 'Passable']],
        'retention_years' => 10,
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'settings' => 'array',
        'subscription_expires_on' => 'date',
        'is_active' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_replace(self::RULES, $this->settings ?? []);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isExpired(): bool
    {
        return $this->subscription_expires_on?->isBefore(today()) ?? false;
    }
}
