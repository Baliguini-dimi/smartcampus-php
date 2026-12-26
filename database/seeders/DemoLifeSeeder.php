<?php

namespace Database\Seeders;

use App\Enums\Decision;
use App\Enums\PaymentMethod;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Application;
use App\Models\CashSession;
use App\Models\Deliberation;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Program;
use App\Models\Thread;
use App\Models\TimetableSlot;
use App\Models\User;
use App\Services\Grading\ResultService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/** Juries, notices, messages and requests of the demo school. The juries use the real calculation. */
class DemoLifeSeeder extends Seeder
{
    public function run(ResultService $results): void
    {
        $people = User::where('email', 'like', '%@example.test')->get()->keyBy('email');
        $by = fn (string $role) => $people["$role@example.test"];
        $this->juries($results, $by('director'));
        $this->notices($by('director'), $by('registrar'), $by('program_head'));
        $this->requests();
        $this->messages($by('teacher'), $by('student'), $by('guardian'), $by('registrar'));

        $this->cash($by('accountant'));

        // One cancellation waits for a second person.
        Payment::orderByDesc('paid_at')->skip(12)->firstOrFail()->forceFill([
            'cancel_requested_by' => $by('accountant')->id, 'cancel_requested_at' => now()->subHours(3), 'cancel_reason' => 'Montant saisi sur le mauvais dossier',
        ])->save();

        $slots = TimetableSlot::whereHas('course.semester', fn ($query) => $query->where('number', 1))
            ->whereHas('course.group', fn ($query) => $query->where('name', 'INFO2'))->orderBy('weekday')->get();
        $day = fn (TimetableSlot $slot) => today()->startOfWeek()->addWeek()->addDays($slot->weekday - 1);
        $slots[0]->changes()->create(['original_date' => $day($slots[0]), 'is_cancelled' => true, 'reason' => 'Enseignant en mission']);
    }

    private function juries(ResultService $results, User $director): void
    {
        $year = AcademicYear::where('is_current', false)->with('semesters')->firstOrFail();
        $closed = [$year->closed_at, $year->semesters->pluck('closed_at', 'id')];
        $year->update(['closed_at' => null]);

        foreach ($year->semesters as $semester) {
            $semester->update(['closed_at' => null]);

            foreach ($year->groups()->get() as $group) {
                $heldOn = CarbonImmutable::parse($semester->starts_on)->addWeeks(20);
                $jury = $results->close($group, $semester->fresh(), 1, [
                    'held_on' => $heldOn->toDateString(), 'jury' => 'Hélène Aka-Assi, présidente', 'notes' => null,
                ], true, $director);
                // The jury signed that day, not the day this data is built.
                $jury->forceFill(['closed_at' => $heldOn->setTime(17, 0)])->save();
                ActivityLog::where('action', 'deliberation.close')->latest('id')->limit(1)->toBase()->update(['created_at' => $heldOn->setTime(17, 0)]);
            }

            $semester->update(['closed_at' => $closed[1][$semester->id]]);
        }

        $year->update(['closed_at' => $closed[0]]);

        // Those who validated both semesters of the last level have finished.
        $last = Program::with('levels')->get()->map(fn (Program $program) => $program->levels->sortBy('position')->last()->id);
        $failed = Deliberation::with('results')->get()->flatMap->results->where('decision', '!=', Decision::Validated)->pluck('student_id')->unique();
        Enrolment::where('academic_year_id', $year->id)->whereIn('level_id', $last)->whereNotIn('student_id', $failed)->update(['status' => 'graduated']);
    }

    /** One cash session for each recent day with cash receipts. One of them has a gap, explained. */
    private function cash(User $accountant): void
    {
        $days = Payment::where('method', PaymentMethod::Cash)->where('paid_at', '<', today())->orderByDesc('paid_at')->get()
            ->groupBy(fn (Payment $payment) => $payment->paid_at->toDateString())->take(12)->reverse()->values();

        foreach ($days as $i => $payments) {
            $day = CarbonImmutable::parse($payments[0]->paid_at)->startOfDay();
            $expected = 20000 + (int) $payments->sum('amount');
            $gap = $i === $days->count() - 4 ? 2000 : 0;
            $session = (new CashSession)->forceFill([
                'user_id' => $accountant->id, 'opened_at' => $day->setTime(7, 45), 'closed_at' => $day->setTime(17, 15), 'opening_amount' => 20000,
                'expected_amount' => $expected, 'counted_amount' => $expected - $gap, 'note' => $gap ? 'Erreur de monnaie rendue, signalée à la direction' : null,
            ]);
            $session->save();
            Payment::whereKey($payments->modelKeys())->update(['cash_session_id' => $session->id]);
        }
    }

    private function notices(User $director, User $registrar, User $head): void
    {
        $computing = Program::where('code', 'INFO')->value('id');

        foreach ([
            [$registrar, 'Examens du premier semestre', 'Les examens commencent dans six semaines. Le calendrier par groupe sera affiché dans l’emploi du temps.', 'everyone', false, true, null, 3],
            [$director, 'Deuxième tranche de scolarité', 'La date de la deuxième tranche est passée. En cas de difficulté, venez en parler à la comptabilité avant les examens.', 'students', true, false, null, 6],
            [$head, 'Projet tutoré : choix des sujets', 'Les binômes choisissent leur sujet avant vendredi, auprès de leur enseignant.', 'students', false, false, $computing, 2],
            [$director, 'Conseil pédagogique', 'Le conseil se réunit jeudi à 16 h, salle 3. Chaque responsable présente les résultats de ses groupes.', 'team', false, false, null, 1],
            [$registrar, 'Journée portes ouvertes', 'Les futurs étudiants visitent les laboratoires et la parcelle d’agronomie samedi matin.', 'everyone', false, true, null, 9],
        ] as [$author, $title, $body, $audience, $urgent, $public, $program, $days]) {
            Announcement::create(['author_id' => $author->id, 'program_id' => $program, 'title' => $title, 'body' => $body, 'audience' => $audience,
                'is_urgent' => $urgent, 'is_public' => $public, 'published_at' => now()->subDays($days), 'expires_on' => today()->addDays(30)]);
        }
    }

    private function requests(): void
    {
        $programs = Program::orderBy('id')->pluck('id');

        foreach (range(1, 24) as $i) {
            Application::create([
                'program_id' => $programs[$i % $programs->count()], 'reference' => sprintf('PRE-DEMO%02d', $i),
                'last_name' => DemoCatalogue::LAST_NAMES[$i * 2], 'first_names' => DemoCatalogue::FIRST_NAMES[$i % 2 ? 'F' : 'M'][$i % 25],
                'phone' => sprintf('+225 07 00 00 00 %02d', $i), 'last_diploma' => $i % 3 ? 'Baccalauréat' : 'BTS',
                'status' => ['received', 'received', 'in_review', 'accepted', 'refused'][$i % 5],
            ]);
        }
    }

    private function messages(User $teacher, User $student, User $guardian, User $registrar): void
    {
        foreach ([
            [$student, $teacher, 'Rattrapage de l’interrogation', ['Bonjour, j’étais absent à la première interrogation, avec un certificat médical. Comment la rattraper ?', 'Bonjour. Déposez le certificat à la scolarité, nous fixerons une date la semaine prochaine.']],
            [$guardian, $registrar, 'Certificat de scolarité', ['Bonjour, pouvez-vous préparer un certificat de scolarité pour mon enfant ?']],
        ] as [$from, $to, $subject, $texts]) {
            $thread = Thread::create(['created_by' => $from->id, 'subject' => $subject, 'last_message_at' => now()->subHours(5)]);
            $last = null;

            foreach ($texts as $i => $text) {
                $last = $i % 2 ? $to : $from;
                $thread->messages()->create(['user_id' => $last->id, 'body' => $text]);
            }

            foreach ([$from, $to] as $member) {
                $thread->members()->create(['user_id' => $member->id, 'read_at' => $member->is($last) ? now() : null]);
            }
        }
    }
}
