<?php

namespace App\Services\Schooling;

use App\Enums\EnrolmentKind;
use App\Enums\EnrolmentStatus;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Enrolment;
use App\Models\Level;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Support\CurrentSchool;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrolmentService
{
    public function __construct(private CurrentSchool $current) {}

    /** A new student with his first enrolment, matricule and instalments. A matricule given in the identity is kept. */
    public function register(array $identity, array $enrolment, int|string|null $applicationId = null): Student
    {
        return DB::transaction(function () use ($identity, $enrolment, $applicationId) {
            // One registration at a time inside a school, so two people never get the same matricule.
            School::whereKey($this->current->id())->lockForUpdate()->first();

            $application = $applicationId ? Application::lockForUpdate()->findOrFail($applicationId) : null;

            if ($application && ! $application->canBeEnrolled()) {
                $this->fail('application_id', 'Cette préinscription n’est pas acceptée, ou la personne est déjà inscrite.');
            }

            $year = AcademicYear::findOrFail($enrolment['academic_year_id']);
            $student = Student::create([...$identity, 'matricule' => $identity['matricule'] ?? $this->nextMatricule($year)]);
            $this->enrol($student, $enrolment);
            $application?->update(['student_id' => $student->id]);
            ActivityLog::record('student.create', "Étudiant {$student->matricule} inscrit".($application ? " depuis la préinscription {$application->reference}." : '.'));

            return $student;
        });
    }

    /** @param  array{academic_year_id:int, level_id:int, student_group_id?:?int, kind:string, status:string, has_scholarship?:bool, discount?:int, discount_reason?:?string}  $data */
    public function enrol(Student $student, array $data): Enrolment
    {
        return DB::transaction(function () use ($student, $data) {
            $year = AcademicYear::findOrFail($data['academic_year_id']);
            $year->assertOpen();

            if ($student->enrolments()->where('academic_year_id', $year->id)->exists()) {
                $this->fail('academic_year_id', "Cet étudiant est déjà inscrit en {$year->label}.");
            }

            $level = Level::findOrFail($data['level_id']);
            $this->checkGroup($data['student_group_id'] ?? null, $level, $year);
            $this->checkDiscount($data, $level);

            $enrolment = $student->enrolments()->create([...$data, 'enrolled_on' => today()]);
            $this->buildInstalments($enrolment, $level, $year);

            return $enrolment;
        });
    }

    /** Changes of level, kind or discount rebuild the instalments. Payments stay on the enrolment. */
    public function update(Enrolment $enrolment, array $data): Enrolment
    {
        return DB::transaction(function () use ($enrolment, $data) {
            $year = AcademicYear::findOrFail($enrolment->academic_year_id);
            $year->assertOpen();
            unset($data['academic_year_id']);

            $level = Level::findOrFail($data['level_id']);
            $groupId = $data['student_group_id'] ?? null;

            if ((int) $groupId !== (int) $enrolment->student_group_id || $level->id !== $enrolment->level_id) {
                $this->checkGroup($groupId, $level, $year);
            }

            $this->checkDiscount($data, $level);
            $enrolment->fill($data);
            $feeChanged = $enrolment->isDirty(['level_id', 'kind', 'discount']);
            $enrolment->save();

            if ($feeChanged) {
                $enrolment->instalments()->delete();
                $this->buildInstalments($enrolment, $level, $year);
            }

            ActivityLog::record('enrolment.update', "Inscription {$year->label} modifiée (dossier {$enrolment->student_id}).");

            return $enrolment;
        });
    }

    /** Start year of the academic year, then a sequence: 26-0001. */
    private function nextMatricule(AcademicYear $year): string
    {
        $prefix = $year->starts_on->format('y').'-';
        $last = Student::where('matricule', 'like', "$prefix%")
            ->orderByRaw('length(matricule) desc')->orderByDesc('matricule')->value('matricule');
        $suffix = $last === null ? '0' : substr($last, strlen($prefix));

        // Matricules brought by a school may look like 26-INF-7: only plain numbers belong to the sequence.
        if (! preg_match('/^(0|\d{4}|[1-9]\d{4,8})$/', $suffix)) {
            $suffix = (string) Student::where('matricule', 'like', "$prefix%")->pluck('matricule')
                ->map(fn (string $matricule) => substr($matricule, strlen($prefix)))
                ->filter(fn (string $end) => preg_match('/^\d{1,9}$/', $end))
                ->map(fn (string $end) => (int) $end)->max();
        }

        return $prefix.str_pad((string) ((int) $suffix + 1), 4, '0', STR_PAD_LEFT);
    }

    private function checkGroup(int|string|null $groupId, Level $level, AcademicYear $year): void
    {
        if ($groupId === null || $groupId === '') {
            return;
        }

        $group = StudentGroup::lockForUpdate()->findOrFail($groupId);

        if ($group->level_id !== $level->id || $group->academic_year_id !== $year->id) {
            $this->fail('student_group_id', 'Ce groupe n’appartient pas à ce niveau pour cette année.');
        }

        if ($group->enrolments()->where('status', '!=', EnrolmentStatus::Withdrawn)->count() >= $group->capacity) {
            $this->fail('student_group_id', "Le groupe {$group->name} est complet ({$group->capacity} places).");
        }
    }

    private function checkDiscount(array $data, Level $level): void
    {
        $discount = (int) ($data['discount'] ?? 0);

        if ($discount > $this->fee($level, $data['kind'])) {
            $this->fail('discount', 'La remise dépasse les frais du niveau.');
        }

        if ($discount > 0 && blank($data['discount_reason'] ?? null)) {
            $this->fail('discount_reason', 'Indiquez le motif de la remise.');
        }
    }

    public function fee(Level $level, EnrolmentKind|string $kind): int
    {
        $kind = $kind instanceof EnrolmentKind ? $kind : EnrolmentKind::from($kind);

        return (int) ($kind === EnrolmentKind::Assigned ? $level->assigned_fee : $level->annual_fee);
    }

    /** Due dates are spread over the year, never before the day of the enrolment. */
    private function buildInstalments(Enrolment $enrolment, Level $level, AcademicYear $year): void
    {
        $total = $this->fee($level, $enrolment->kind) - (int) $enrolment->discount;

        if ($total <= 0) {
            return;
        }

        $parts = max(1, (int) $level->instalments);
        $days = (int) $year->starts_on->diffInDays($year->ends_on);
        $earliest = $enrolment->enrolled_on ?? today();

        foreach (Money::split($total, $parts) as $index => $amount) {
            $due = $year->starts_on->addDays(intdiv($days * $index, $parts));

            $enrolment->instalments()->create([
                'label' => 'Tranche '.($index + 1).' sur '.$parts,
                'amount' => $amount,
                'due_on' => $due->lessThan($earliest) ? $earliest : $due,
            ]);
        }
    }

    private function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
