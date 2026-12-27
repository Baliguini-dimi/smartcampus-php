<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Someone asked to open a school and has not confirmed the address yet. Belongs to no school. */
class SchoolSignup extends Model
{
    public const HOURS = 24;

    protected $guarded = ['id'];

    protected $casts = ['expires_at' => 'datetime'];

    /** Only the fingerprint is stored: a stolen database opens nothing. */
    public static function fingerprint(string $token): string
    {
        return hash('sha256', $token);
    }

    public function scopeUsable(Builder $query, string $token): void
    {
        $query->where('token_hash', self::fingerprint($token))->where('expires_at', '>', now());
    }
}
