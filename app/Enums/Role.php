<?php

namespace App\Enums;

enum Role: string
{
    case PlatformAdmin = 'platform_admin';
    case Support = 'support';
    case Director = 'director';
    case Registrar = 'registrar';
    case ProgramHead = 'program_head';
    case Accountant = 'accountant';
    case Teacher = 'teacher';
    case Student = 'student';
    case Guardian = 'guardian';

    public function label(): string
    {
        return match ($this) {
            self::PlatformAdmin => 'Administrateur plateforme',
            self::Support => 'Support plateforme',
            self::Director => 'Direction',
            self::Registrar => 'Scolarité',
            self::ProgramHead => 'Responsable de filière',
            self::Accountant => 'Comptabilité',
            self::Teacher => 'Enseignant',
            self::Student => 'Étudiant',
            self::Guardian => 'Parent ou tuteur',
        };
    }

    public function isPlatform(): bool
    {
        return in_array($this, [self::PlatformAdmin, self::Support], true);
    }

    public function requiresTwoFactor(): bool
    {
        return $this->isPlatform() || $this === self::Director;
    }

    /** @return list<Permission> */
    public function permissions(): array
    {
        return match ($this) {
            self::PlatformAdmin => [Permission::ViewPlatform, Permission::ManagePlatform],
            self::Support => [Permission::ViewPlatform],
            self::Director => [
                Permission::ManageSchool, Permission::ManageTeam, Permission::ViewActivity, Permission::ManageBilling,
                Permission::ManageCurriculum, Permission::ViewCurriculum,
                Permission::ViewStudents, Permission::ManageStudents, Permission::ManageTimetable,
                Permission::ViewAttendance, Permission::JustifyAbsences, Permission::IssueDocuments,
                Permission::ViewGrades, Permission::ValidateGrades, Permission::Deliberate,
                Permission::ViewFinance, Permission::ApproveCancellations, Permission::Announce,
            ],
            self::Registrar => [
                Permission::ManageCurriculum, Permission::ViewCurriculum,
                Permission::ViewStudents, Permission::ManageStudents, Permission::ManageTimetable,
                Permission::ViewAttendance, Permission::JustifyAbsences, Permission::IssueDocuments,
                Permission::ViewGrades, Permission::Announce,
            ],
            self::ProgramHead => [
                Permission::ViewCurriculum, Permission::ViewStudents, Permission::ViewAttendance,
                Permission::TakeAttendance, Permission::EnterGrades, Permission::ViewGrades,
                Permission::ValidateGrades, Permission::Announce,
            ],
            self::Accountant => [Permission::ViewFinance, Permission::CollectPayments],
            self::Teacher => [Permission::TakeAttendance, Permission::EnterGrades],
            self::Student => [Permission::ViewOwnRecord],
            self::Guardian => [Permission::ViewChildRecord],
        };
    }

    public function can(Permission $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** @return list<self> roles the direction may give inside its school */
    public static function team(): array
    {
        return [self::Director, self::Registrar, self::ProgramHead, self::Accountant, self::Teacher];
    }
}
