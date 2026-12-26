<?php

namespace App\Services\Schooling;

use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\StudentGuardian;
use App\Models\User;
use App\Support\CurrentSchool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Sign-in accounts of students and parents. Each gets its own random password, shown once. */
class StudentAccountService
{
    public function __construct(private CurrentSchool $current) {}

    /** @return array{name:string, email:string, password:string} */
    public function openStudentAccount(Student $student, string $email): array
    {
        return DB::transaction(function () use ($student, $email) {
            if ($student->user_id !== null) {
                $this->fail('email', 'Cet étudiant a déjà un compte.');
            }

            [$user, $password] = $this->createUser(Role::Student, "{$student->first_names} {$student->last_name}", $email, $student->phone);
            $student->update(['user_id' => $user->id]);
            ActivityLog::record('account.create', "Compte étudiant créé pour {$student->matricule}.");

            return ['name' => $user->name, 'email' => $user->email, 'password' => $password];
        });
    }

    /**
     * A parent already known in this school is linked again without a new password (brothers and sisters).
     * A minor's parent gets access at once. For an adult, or an unknown birth date, the student's consent is needed.
     *
     * @param  array{name:string, email:string, phone?:?string, relation?:?string, consent?:bool}  $data
     * @return array{name:string, email:string, password:?string}
     */
    public function addGuardian(Student $student, array $data): array
    {
        return DB::transaction(function () use ($student, $data) {
            $email = Str::lower($data['email']);
            $user = $this->current->get()->users()->where('email', $email)->where('role', Role::Guardian)->first();
            $password = null;

            if ($user === null) {
                [$user, $password] = $this->createUser(Role::Guardian, $data['name'], $email, $data['phone'] ?? null);
            }

            if ($student->guardians()->where('user_id', $user->id)->exists()) {
                $this->fail('email', 'Ce parent est déjà rattaché à cet étudiant.');
            }

            $isMinor = $student->birth_date !== null && ! $student->isAdult();

            $student->guardians()->create([
                'user_id' => $user->id,
                'relation' => $data['relation'] ?? null,
                'granted_at' => $isMinor || ($data['consent'] ?? false) ? now() : null,
            ]);
            ActivityLog::record('guardian.add', "Parent rattaché au dossier {$student->matricule}.");

            return ['name' => $user->name, 'email' => $user->email, 'password' => $password];
        });
    }

    public function setAccess(StudentGuardian $guardian, bool $granted): void
    {
        $guardian->update(['granted_at' => $granted ? now() : null]);
        ActivityLog::record('guardian.access', ($granted ? 'Accès parent ouvert' : 'Accès parent fermé')." (dossier {$guardian->student_id}).");
    }

    /** @return array{0:User, 1:string} */
    private function createUser(Role $role, string $name, string $email, ?string $phone): array
    {
        $email = Str::lower($email);

        // Addresses are unique on the whole platform; the message never says where it is used.
        if (User::where('email', $email)->exists()) {
            $this->fail('email', 'Cette adresse ne peut pas être utilisée.');
        }

        $password = Str::password(12, symbols: false);
        $user = new User(['name' => $name, 'email' => $email, 'password' => $password, 'phone' => $phone]);
        $user->forceFill(['role' => $role, 'school_id' => $this->current->id()])->save();

        return [$user, $password];
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
