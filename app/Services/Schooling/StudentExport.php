<?php

namespace App\Services\Schooling;

use App\Models\Student;
use App\Support\Score;

/** All the data of one student, for the right of access (law 2013-450). */
class StudentExport
{
    /** @return list<list<string>> rows of section, field, value */
    public function rows(Student $student): array
    {
        $student->load([
            'user', 'guardians.user', 'files', 'enrolments.academicYear', 'enrolments.level.program', 'enrolments.group',
            'enrolments.instalments', 'enrolments.payments', 'absences.classSession.course.subject',
            'grades.assessment.course.subject', 'results.deliberation',
        ]);

        $rows = [['Rubrique', 'Donnée', 'Valeur']];
        $add = function (string $section, string $label, mixed $value) use (&$rows) {
            $rows[] = [$section, $label, $this->safe((string) $value)];
        };

        foreach ([
            'matricule' => 'Matricule', 'last_name' => 'Nom', 'first_names' => 'Prénoms', 'birth_place' => 'Lieu de naissance',
            'gender' => 'Sexe', 'nationality' => 'Nationalité', 'id_type' => 'Type de pièce', 'id_number' => 'Numéro de pièce',
            'phone' => 'Téléphone', 'email' => 'E-mail', 'address' => 'Adresse', 'emergency_name' => 'Personne à prévenir', 'emergency_phone' => 'Téléphone à prévenir',
        ] as $column => $label) {
            $add('Identité', $label, $student->$column);
        }

        $add('Identité', 'Date de naissance', $student->birthLabel());
        $add('Compte', 'Adresse de connexion', $student->user?->email);

        foreach ($student->guardians as $guardian) {
            $add('Parent', $guardian->user->name, $guardian->user->email.($guardian->granted_at ? ' (accès ouvert)' : ' (accès fermé)'));
        }

        foreach ($student->enrolments as $enrolment) {
            $section = "Inscription {$enrolment->academicYear->label}";
            $add($section, 'Formation', "{$enrolment->level->program->name}, {$enrolment->level->name} {$enrolment->group?->name}");
            $add($section, 'Statut', $enrolment->status->label().', '.$enrolment->kind->label().($enrolment->has_scholarship ? ', boursier' : ''));
            $add($section, 'Remise', $enrolment->discount.' '.$enrolment->discount_reason);

            foreach ($enrolment->instalments as $instalment) {
                $add($section, $instalment->label, $instalment->amount.' F CFA, pour le '.$instalment->due_on->format('d/m/Y'));
            }

            foreach ($enrolment->payments as $payment) {
                $add($section, "Reçu {$payment->receipt_number}", $payment->amount.' F CFA'.($payment->cancelled_at ? ' (annulé)' : ''));
            }
        }

        foreach ($student->files as $file) {
            $add('Pièce', $file->kind, $file->original_name ?? 'Reçue sans fichier');
        }

        foreach ($student->absences as $absence) {
            $add($absence->is_late ? 'Retard' : 'Absence', $absence->classSession->held_on->format('d/m/Y').' '.$absence->classSession->course->subject->name, $absence->justification ?? 'Non justifié');
        }

        // Only what was published or deliberated: a mark still being checked is not yet a result.
        foreach ($student->grades as $grade) {
            if ($grade->assessment->published_at !== null) {
                $add('Note', "{$grade->assessment->course->subject->name} : {$grade->assessment->title}", $grade->is_absent ? 'Absent' : Score::format($grade->score));
            }
        }

        foreach ($student->results->where('is_latest', true) as $result) {
            if ($result->deliberation->closed_at !== null) {
                $add('Résultat', 'Délibération du '.$result->deliberation->held_on->format('d/m/Y'), Score::format($result->average)." sur 20, {$result->credits} crédits, {$result->mention}");
            }
        }

        return $rows;
    }

    /** A cell starting with a formula sign would be executed by a spreadsheet. */
    private function safe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
