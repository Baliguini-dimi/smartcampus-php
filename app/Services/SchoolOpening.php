<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\School;
use App\Models\SchoolSignup;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Creates a school with its direction, for the platform and for the online signup. */
class SchoolOpening
{
    /**
     * @param  array<string, mixed>  $school
     * @param  array{name:string, email:string, password:string, phone?:string}  $director
     * @param  ?Carbon  $paidUntil  null: the free trial
     */
    public function open(array $school, array $director, ?Carbon $paidUntil = null): School
    {
        return DB::transaction(function () use ($school, $director, $paidUntil) {
            $trialEnd = $paidUntil ? null : today()->addDays(config('billing.trial_days'));
            $base = Str::slug($school['name']) ?: 'ecole';
            $created = School::create([
                ...$school,
                'subscription_expires_on' => $paidUntil ?? $trialEnd,
                'trial_ends_on' => $trialEnd,
                'slug' => School::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(5)) : $base,
            ]);
            (new User($director))->forceFill(['role' => Role::Director, 'school_id' => $created->id])->save();
            ActivityLog::record('platform.created', ($created->is_verified ? 'École créée : ' : 'École créée en ligne, à vérifier : ').$created->name, $created->id);

            return $created;
        });
    }

    /** Uses the link once. Null: used, expired, or the address got an account in the meantime. */
    public function confirm(string $token, string $password): ?User
    {
        return DB::transaction(function () use ($token, $password) {
            $signup = SchoolSignup::usable($token)->lockForUpdate()->first();

            if (! $signup || self::isKnown($signup->email)) {
                return null;
            }

            $school = $this->open(
                ['name' => $signup->school_name, 'short_name' => trim(mb_substr($signup->school_name, 0, 30)), 'city' => $signup->city, 'is_verified' => false],
                ['name' => $signup->director_name, 'email' => $signup->email, 'password' => $password, 'phone' => $signup->phone],
            );
            SchoolSignup::where('email', $signup->email)->delete();
            $director = $school->users()->sole();
            $director->forceFill(['email_verified_at' => now()])->save();

            return $director;
        });
    }

    public static function isKnown(string $email): bool
    {
        return User::whereRaw('lower(email) = ?', [Str::lower($email)])->exists();
    }
}
