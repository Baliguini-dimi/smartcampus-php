<?php

namespace App\Services;

use App\Enums\Cycle;
use App\Enums\EnrolmentStatus;
use App\Models\ActivityLog;
use App\Models\Enrolment;
use App\Models\IssuedDocument;
use App\Models\School;
use App\Models\SemesterResult;
use App\Models\Student;
use App\Services\Grading\ResultService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Numbered documents. What is printed comes from the snapshot, so a reprint never changes. */
class DocumentService
{
    public const KINDS = ['transcript' => 'Relevé de notes', 'certificate' => 'Certificat de scolarité', 'card' => 'Carte étudiant'];

    private const PREFIXES = ['transcript' => 'REL', 'certificate' => 'CER', 'card' => 'CAR'];

    public function __construct(private PdfService $pdf, private QrCodeService $qr, private ResultService $results) {}

    public function issue(Student $student, string $kind, array $snapshot): IssuedDocument
    {
        return DB::transaction(function () use ($student, $kind, $snapshot) {
            // Numbers follow each other: one issue at a time for a school.
            School::whereKey($student->school_id)->lockForUpdate()->first();
            $prefix = self::PREFIXES[$kind].'-'.now()->year.'-';
            $last = IssuedDocument::where('number', 'like', "$prefix%")->orderByDesc('number')->value('number');
            $next = $last === null ? 1 : (int) substr($last, strlen($prefix)) + 1;

            $document = IssuedDocument::create([
                'student_id' => $student->id, 'issued_by' => auth()->id(), 'kind' => $kind,
                'number' => $prefix.str_pad((string) $next, 5, '0', STR_PAD_LEFT),
                'code' => Str::random(40), 'snapshot' => $snapshot,
            ]);
            ActivityLog::record('documents.issue', self::KINDS[$kind]." {$document->number} émis ({$student->matricule})");

            return $document;
        });
    }

    public function transcript(SemesterResult $result): IssuedDocument
    {
        $result->loadMissing('student');

        if (! $result->is_latest || $this->results->released(collect([$result]))->isEmpty()) {
            $this->refuse($result->is_latest ? 'Publiez d’abord les notes de ce semestre.' : 'Ce résultat a été remplacé par une version plus récente.');
        }

        return $this->issue($result->student, 'transcript', $result->snapshot + ['version' => $result->version]);
    }

    /** Asking again gives the same certificate while the enrolment does not change. */
    public function certificate(Student $student): IssuedDocument
    {
        $snapshot = $this->enrolmentSnapshot($student);
        $existing = $student->documents()->where('kind', 'certificate')->whereNull('revoked_at')->latest('id')->first();

        // Loose comparison: a database may return the keys of a JSON column in another order.
        return $existing && $existing->snapshot == $snapshot ? $existing : $this->issue($student, 'certificate', $snapshot);
    }

    public function card(Student $student): IssuedDocument
    {
        return $this->issue($student, 'card', $this->enrolmentSnapshot($student));
    }

    public function revoke(IssuedDocument $document): void
    {
        if ($document->revoked_at !== null) {
            return;
        }

        $document->update(['revoked_at' => now()]);
        ActivityLog::record('documents.revoke', self::KINDS[$document->kind]." {$document->number} annulé");
    }

    public function pdf(IssuedDocument $document): string
    {
        $url = url('/verifier/'.$document->code);
        $data = $document->snapshot;

        return $this->pdf->render("pdf.{$document->kind}", [
            'document' => $document,
            'data' => $data,
            'url' => $url,
            'qr' => $this->qr->dataUri($url),
            'isInternal' => ($data['program']['cycle'] ?? null) === Cycle::Bts->value,
        ]);
    }

    private function enrolmentSnapshot(Student $student): array
    {
        $enrolment = Enrolment::where('student_id', $student->id)
            ->where('status', EnrolmentStatus::Confirmed)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true))
            ->with('academicYear', 'level.program', 'group', 'school')
            ->first() ?? $this->refuse('Cet étudiant n’a pas d’inscription confirmée pour l’année en cours.');

        return [
            'format' => 1,
            'student' => [
                'id' => $student->id, 'matricule' => $student->matricule, 'last_name' => $student->last_name,
                'first_names' => $student->first_names, 'birth_date' => $student->birthLabel(), 'birth_place' => $student->birth_place,
                'initials' => mb_strtoupper(mb_substr($student->first_names, 0, 1).mb_substr($student->last_name, 0, 1)),
            ],
            'school' => $enrolment->school->only(['name', 'short_name', 'city', 'address', 'phone', 'email']),
            'program' => ['name' => $enrolment->level->program->name, 'code' => $enrolment->level->program->code, 'cycle' => $enrolment->level->program->cycle->value],
            'level' => $enrolment->level->name,
            'group' => $enrolment->group?->name,
            'year' => $enrolment->academicYear->label,
            'year_ends_on' => $enrolment->academicYear->ends_on->format('d/m/Y'),
            'kind' => $enrolment->kind->label(),
        ];
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['document' => $message]);
    }
}
