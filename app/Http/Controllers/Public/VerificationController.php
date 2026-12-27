<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\IssuedDocument;
use App\Models\Payment;
use App\Models\Student;
use App\Support\CurrentSchool;
use App\Support\Money;

/** Opened by scanning a paper. Tells whether it is genuine, and shows as little as possible: never a grade nor a balance. */
class VerificationController extends Controller
{
    private const KINDS = ['transcript' => 'Relevé de notes', 'certificate' => 'Certificat de scolarité', 'card' => 'Carte d’étudiant'];

    public function __invoke(string $code, CurrentSchool $current)
    {
        // The code itself is the key, so this search crosses schools on purpose.
        $document = IssuedDocument::withoutGlobalScope('school')->with('school')->where('code', $code)->first();
        $payment = $document ? null : Payment::withoutGlobalScope('school')->with('school')->where('code', $code)->first();
        $found = $document ?? $payment;

        if (! $found) {
            return response()->view('public.verification', ['found' => false], 404);
        }

        $student = $current->during($found->school, fn () => Student::findOrFail($document ? $document->student_id : $payment->enrolment()->first()->student_id));

        return view('public.verification', [
            'found' => true,
            'issuer' => $found->school->name,
            // Anybody can open a school online: its papers prove nothing until the platform has checked it.
            'isKnownSchool' => $found->school->is_verified,
            'isValid' => $document ? ! $document->revoked_at : ! $payment->cancelled_at,
            'kind' => $document ? (self::KINDS[$document->kind] ?? 'Document') : 'Reçu de paiement',
            'number' => $document ? $document->number : $payment->receipt_number,
            'date' => ($document ? $document->created_at : $payment->paid_at)->translatedFormat('j F Y'),
            'amount' => $payment ? Money::format($payment->amount) : null,
            'person' => mb_strtoupper($student->last_name).' '.collect(explode(' ', $student->first_names))->map(fn ($name) => mb_substr($name, 0, 1).'.')->implode(' '),
        ]);
    }
}
