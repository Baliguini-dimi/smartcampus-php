<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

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

    protected $attributes = ['is_verified' => true];

    protected $casts = [
        'settings' => 'array',
        'subscription_expires_on' => 'date',
        'trial_ends_on' => 'date',
        'is_pilot' => 'boolean',
        'is_active' => 'boolean',
        // False: opened online, the public page waits for the platform.
        'is_verified' => 'boolean',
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

    /** Read-only from here: the last day has passed, and the days of grace too. */
    public function isExpired(): bool
    {
        return $this->readOnlyFrom()?->lessThanOrEqualTo(today()) ?? false;
    }

    public function isInGrace(): bool
    {
        return ! $this->isExpired() && ($this->subscription_expires_on?->isBefore(today()) ?? false);
    }

    /** Still on the free days given at the opening, nothing paid yet. */
    public function isOnTrial(): bool
    {
        return ! $this->isExpired() && $this->trial_ends_on !== null && $this->trial_ends_on->equalTo($this->subscription_expires_on);
    }

    public function readOnlyFrom(): ?Carbon
    {
        return $this->subscription_expires_on?->copy()->addDays(config('billing.grace_days') + 1);
    }

    /** Without an end date there is nothing to renew. */
    public function canRenew(): bool
    {
        return $this->subscription_expires_on !== null
            && ($this->isOnTrial() || $this->subscription_expires_on->lessThanOrEqualTo(today()->addDays(config('billing.renewal_days'))));
    }

    /** No day is lost by paying early, none is billed while the school was read-only. */
    public function nextPeriodStart(): Carbon
    {
        return $this->subscription_expires_on === null || $this->isExpired() ? today() : $this->subscription_expires_on->copy()->addDay();
    }
}
