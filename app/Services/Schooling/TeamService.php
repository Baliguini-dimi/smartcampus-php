<?php

namespace App\Services\Schooling;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class TeamService
{
    public function __construct(private CurrentSchool $current) {}

    /** @return array{0:User, 1:string} the account and its temporary password */
    public function create(array $data): array
    {
        $password = Str::password(12, symbols: false);
        $user = new User(['name' => $data['name'], 'email' => Str::lower($data['email']), 'phone' => $data['phone'] ?? null, 'password' => $password]);
        $user->forceFill(['role' => Role::from($data['role']), 'school_id' => $this->current->id()])->save();
        ActivityLog::record('team.create', "Compte {$user->role->label()} créé pour {$user->name}.");

        return [$user, $password];
    }

    public function update(User $member, array $data): void
    {
        DB::transaction(function () use ($member, $data) {
            $role = Role::from($data['role']);

            if ($role !== Role::Director) {
                $this->keepOneDirector($member);
            }

            $member->fill(['name' => $data['name'], 'email' => Str::lower($data['email']), 'phone' => $data['phone'] ?? null]);
            $member->forceFill(['role' => $role])->save();
            ActivityLog::record('team.update', "Compte de {$member->name} modifié ({$role->label()}).");
        });
    }

    public function setActive(User $actor, User $member, bool $active): void
    {
        DB::transaction(function () use ($actor, $member, $active) {
            if (! $active) {
                if ($actor->is($member)) {
                    throw ValidationException::withMessages(['member' => 'Vous ne pouvez pas bloquer votre propre compte.']);
                }

                $this->keepOneDirector($member);
            }

            $member->forceFill(['is_active' => $active, 'remember_token' => Str::random(60)])->save();
            ActivityLog::record($active ? 'team.unblock' : 'team.block', "Compte de {$member->name} ".($active ? 'débloqué.' : 'bloqué.'));
        });
    }

    public function resetPassword(User $member): string
    {
        $password = Str::password(12, symbols: false);
        $member->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        ActivityLog::record('team.password', "Nouveau mot de passe temporaire pour {$member->name}.");

        return $password;
    }

    /** Refuses to block or demote the last active director. */
    private function keepOneDirector(User $member): void
    {
        if ($member->role !== Role::Director || ! $member->is_active) {
            return;
        }

        $others = $this->current->get()->users()->where('role', Role::Director)->where('is_active', true)
            ->whereKeyNot($member->id)->lockForUpdate()->get();

        if ($others->isEmpty()) {
            throw ValidationException::withMessages(['member' => 'L’école doit garder au moins un compte de direction actif.']);
        }
    }
}
