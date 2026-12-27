<?php

namespace App\Support;

use App\Enums\Permission;
use App\Models\User;
use Illuminate\Support\Facades\Route;

/** Menu of the workspace. The first four entries of a person become the bottom bar on a phone. */
class Navigation
{
    private const ITEMS = [
        ['Accueil', 'dashboard', null, 'home'],
        ['Notes', 'assessments.index', Permission::EnterGrades, 'pen'],
        ['Appel', 'attendance.index', Permission::TakeAttendance, 'check'],
        ['Encaisser', 'payments.index', Permission::ViewFinance, 'cash'],
        ['Mes notes', 'record.grades', Permission::ViewOwnRecord, 'pen'],
        ['Suivi', 'children.index', Permission::ViewChildRecord, 'people'],
        ['Notes à valider', 'validation.index', Permission::ValidateGrades, 'stamp'],
        ['Étudiants', 'students.index', Permission::ViewStudents, 'people'],
        ['Emploi du temps', 'timetable.index', null, 'calendar'],
        ['Mes frais', 'record.fees', Permission::ViewOwnRecord, 'cash'],
        ['Absences', 'absences.index', Permission::ViewAttendance, 'check'],
        ['Mes absences', 'record.absences', Permission::ViewOwnRecord, 'check'],
        ['Délibérations', 'deliberations.index', Permission::Deliberate, 'scale'],
        ['Préinscriptions', 'applications.index', Permission::ManageStudents, 'inbox'],
        ['Formations', 'programs.index', Permission::ViewCurriculum, 'book'],
        ['Années et groupes', 'years.index', Permission::ManageCurriculum, 'calendar'],
        ['Impayés', 'arrears.index', Permission::ViewFinance, 'alert'],
        ['Caisse', 'cash.index', Permission::ViewFinance, 'drawer'],
        ['Mes documents', 'record.documents', Permission::ViewOwnRecord, 'file'],
        ['Accès des parents', 'guardians.index', Permission::ViewOwnRecord, 'people'],
        ['Annonces', 'announcements.index', null, 'megaphone'],
        ['Messages', 'threads.index', null, 'message'],
        ['Équipe', 'team.index', Permission::ManageTeam, 'people'],
        ['Réglages', 'school.edit', Permission::ManageSchool, 'gear'],
        ['Abonnement', 'billing.index', Permission::ManageBilling, 'file'],
        ['Journal', 'activity.index', Permission::ViewActivity, 'list'],
        ['Écoles', 'platform.schools.index', Permission::ViewPlatform, 'school'],
    ];

    /** @return list<array{label:string, route:string, icon:string, active:bool}> */
    public static function for(User $user): array
    {
        $items = [];

        foreach (self::ITEMS as [$label, $route, $permission, $icon]) {
            $isAllowed = $permission === null ? (! $user->role->isPlatform() || $route === 'dashboard') : $user->hasPermission($permission);

            if ($isAllowed && Route::has($route)) {
                $label = $route === 'payments.index' && ! $user->hasPermission(Permission::CollectPayments) ? 'Paiements' : $label;
                $group = str_contains($route, '.') ? strstr($route, '.', true).'.*' : $route;
                $items[] = [
                    'label' => $label, 'route' => $route, 'icon' => $icon,
                    'active' => request()->routeIs(str_starts_with($route, 'record.') ? $route : $group),
                ];
            }
        }

        return $items;
    }
}
