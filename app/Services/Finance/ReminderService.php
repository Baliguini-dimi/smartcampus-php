<?php

namespace App\Services\Finance;

use App\Models\ActivityLog;
use App\Models\Enrolment;
use App\Models\PaymentReminder;
use App\Models\Student;
use App\Models\User;
use App\Support\CurrentSchool;
use App\Support\Money;
use Illuminate\Validation\ValidationException;

/** Prepares a WhatsApp message. Nothing is sent by the application: a person presses "send". */
class ReminderService
{
    public function __construct(private CurrentSchool $school) {}

    public function record(Enrolment $enrolment, User $author): PaymentReminder
    {
        $enrolment->loadMissing(['student', 'instalments', 'payments']);
        $overdue = $enrolment->overdue();

        if ($overdue < 1) {
            $this->fail('Cet étudiant n’a pas de retard de paiement.');
        }

        if ($this->phoneOf($enrolment->student) === null) {
            $this->fail('Aucun numéro utilisable pour cet étudiant ni pour son contact.');
        }

        $reminder = (new PaymentReminder)->forceFill([
            'enrolment_id' => $enrolment->id, 'user_id' => $author->id, 'channel' => 'whatsapp', 'amount_due' => $overdue,
        ]);
        $reminder->save();

        ActivityLog::record('reminder.create', "Relance préparée pour le matricule {$enrolment->student->matricule}");

        return $reminder;
    }

    public function message(PaymentReminder $reminder): string
    {
        $student = $reminder->enrolment->student;

        return sprintf(
            "Bonjour,\n%s vous informe qu’un montant de %s reste à régler pour la scolarité de %s (matricule %s).\n"
            ."Merci de vous rapprocher de la comptabilité. Si le paiement est déjà fait, veuillez ne pas tenir compte de ce message.\nBien cordialement.",
            $this->school->get()->name, Money::format($reminder->amount_due), $student->fullName(), $student->matricule,
        );
    }

    /** Null when neither the student nor the contact has a usable number. */
    public function link(PaymentReminder $reminder): ?string
    {
        $phone = $this->phoneOf($reminder->enrolment->student);

        return $phone === null ? null : "https://wa.me/$phone?text=".rawurlencode($this->message($reminder));
    }

    /** International digits, as wa.me wants them. A local number has 10 digits and gets 225. */
    public function normalisePhone(?string $phone): ?string
    {
        $phone = trim((string) $phone);
        $digits = preg_replace('/\D/', '', $phone);

        if (str_starts_with($phone, '+')) {
            // Already international.
        } elseif (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 10 && $digits[0] === '0') {
            $digits = '225'.$digits;
        } elseif (! (strlen($digits) === 13 && str_starts_with($digits, '225'))) {
            return null;
        }

        return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : null;
    }

    /** The debt of an adult is told to the adult only. The contact is used for a minor. */
    public function phoneOf(Student $student): ?string
    {
        $isMinor = $student->birth_date !== null && ! $student->isAdult();

        return $this->normalisePhone($student->phone) ?? ($isMinor ? $this->normalisePhone($student->emergency_phone) : null);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['reminder' => $message]);
    }
}
