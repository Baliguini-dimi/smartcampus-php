<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\School;
use App\Models\StudentGroup;
use App\Support\CurrentSchool;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** The fictional school of the demo: two years, about 1,200 students this year. Always the same data, dated from today. */
class DemoSchoolSeeder extends Seeder
{
    private const HOURS = [['08:00', '10:00'], ['10:15', '12:15'], ['14:00', '16:00'], ['16:15', '18:15']];

    private School $school;

    private CarbonImmutable $now;

    private string $password;

    /** @var array<int, true> students whose assignment paper is in the file */
    private array $assigned = [];

    /** @var array<string, int> next id by table: rows are inserted in blocks */
    private array $ids = [];

    /** @var array<string, list<array>> */
    private array $rows = [];

    public function run(): void
    {
        mt_srand(2026);
        $this->now = CarbonImmutable::now()->startOfMinute();
        // Nobody signs in with a password in the demo: buttons open the accounts.
        $this->password = Hash::make(Str::random(40));
        $this->school = School::create([
            'name' => 'Institut Supérieur des Palétuviers', 'short_name' => 'Palétuviers', 'slug' => 'paletuviers',
            'city' => 'Abidjan', 'address' => 'Quartier fictif, rue des Palétuviers', 'phone' => '+225 27 00 00 00 00', 'whatsapp' => '+225 07 00 00 00 00',
            'email' => 'contact@example.test', 'subscription_expires_on' => $this->now->addDays(config('billing.trial_days')), 'trial_ends_on' => $this->now->addDays(config('billing.trial_days')),
            'description' => 'Un institut privé où l’on apprend l’informatique, la gestion, la logistique, l’agronomie et la communication, en petits groupes.',
        ]);

        app(CurrentSchool::class)->during($this->school, function () {
            DB::transaction(function () {
                $this->build();
                $this->flush();
            });
            $this->call(DemoLifeSeeder::class);
        });
    }

    private function build(): void
    {
        $team = $this->team();
        $this->director = $team['director'];
        $monday = $this->now->startOfWeek()->subWeeks(11);
        $past = $this->year($monday->subWeeks(52), false);
        $current = $this->year($monday, true);
        $rooms = [];

        foreach (['Amphi A' => 200, 'Amphi B' => 120, 'Labo info 1' => 30, 'Labo info 2' => 30, 'Atelier' => 40] + array_fill_keys(array_map(fn ($n) => "Salle $n", range(1, 14)), 50) as $name => $capacity) {
            $rooms[] = $this->add('rooms', ['name' => $name, 'capacity' => $capacity]);
        }

        $levels = $this->programs($team['heads']);
        $groups = ['past' => $this->groups($levels, $past, $team), 'current' => $this->groups($levels, $current, $team)];
        $this->timetable($groups['current'], $rooms);
        $students = $this->students($levels, $groups, $past, $current, $team);
        $this->sessions($groups, $students, $past, $current);
        $this->marks($groups, $students, $past, $current);
        $this->demoPeople($students['current']);
    }

    // People

    private function user(string $name, Role $role, ?string $email = null): int
    {
        return $this->add('users', [
            'name' => $name, 'email' => $email ?? Str::slug($name).'.'.($this->peek('users')).'@example.test', 'role' => $role->value,
            'password' => $this->password, 'is_active' => true, 'phone' => '+225 07 00 00 '.sprintf('%02d %02d', mt_rand(0, 99), mt_rand(0, 99)),
        ]);
    }

    private function team(): array
    {
        $team = [
            'director' => $this->user('Hélène Aka-Assi', Role::Director, 'director@example.test'),
            'registrar' => $this->user('Mariam Coulibaly', Role::Registrar, 'registrar@example.test'),
            'accountant' => $this->user('Serge Tanoh', Role::Accountant, 'accountant@example.test'),
            'heads' => [$this->user('Emmanuel Zadi', Role::ProgramHead, 'program_head@example.test')],
            'teachers' => [$this->user('Awa Diabaté', Role::Teacher, 'teacher@example.test')],
        ];
        $this->user('Rokia Fofana', Role::Registrar);
        $this->user('Didier Ehui', Role::Accountant);

        foreach (range(1, 7) as $i) {
            $team['heads'][] = $this->user($this->person()[0], Role::ProgramHead);
        }

        foreach (range(1, 52) as $i) {
            $team['teachers'][] = $this->user($this->person()[0], Role::Teacher);
        }

        return $team;
    }

    /** @return array{0:string, 1:string, 2:string, 3:string} full name, last name, first names, gender */
    private function person(): array
    {
        $gender = mt_rand(0, 99) < 48 ? 'F' : 'M';
        $last = $this->pick(DemoCatalogue::LAST_NAMES);
        $names = (array) array_rand(array_flip(DemoCatalogue::FIRST_NAMES[$gender]), mt_rand(1, 3));
        $first = implode(' ', $names);

        return ["{$names[0]} $last", $last, $first, $gender];
    }

    // Structure

    private function year(CarbonImmutable $start, bool $isCurrent): array
    {
        $year = ['start' => $start, 'label' => $start->year.'-'.($start->year + 1)];
        $year['id'] = $this->add('academic_years', [
            'label' => $year['label'], 'starts_on' => $start->toDateString(), 'ends_on' => $start->addWeeks(40)->toDateString(),
            'is_current' => $isCurrent, 'closed_at' => $isCurrent ? null : $start->addWeeks(44),
        ]);

        foreach ([1 => 0, 2 => 20] as $number => $week) {
            $year['semesters'][$number] = ['start' => $start->addWeeks($week), 'id' => $this->add('semesters', [
                'academic_year_id' => $year['id'], 'number' => $number, 'starts_on' => $start->addWeeks($week)->toDateString(),
                'ends_on' => $start->addWeeks($week + 18)->toDateString(), 'closed_at' => $isCurrent ? null : $start->addWeeks($week + 21),
            ])];
        }

        return $year;
    }

    private function programs(array $heads): array
    {
        $levels = [];

        foreach (DemoCatalogue::PROGRAMS as $code => [$cycle, $name, $description, $capacity, $fees, $subjects]) {
            $program = $this->add('programs', [
                'head_id' => $code === 'INFO' ? $heads[0] : $heads[count(array_unique(array_column($levels, 'program'))) % 7 + 1],
                'name' => $name, 'code' => $code, 'cycle' => $cycle, 'description' => $description, 'capacity' => $capacity, 'is_open' => true,
            ]);

            foreach ($fees as $index => $fee) {
                $position = $index + 1;
                $label = ['bts' => 'BTS', 'licence' => 'Licence', 'master' => 'Master'][$cycle]." $position";
                $level = $this->add('levels', [
                    'program_id' => $program, 'name' => $label, 'position' => $position, 'annual_fee' => $fee,
                    'assigned_fee' => intdiv($fee, 3), 'instalments' => $cycle === 'master' ? 4 : 3,
                ]);
                $courses = [];

                foreach ([1, 2] as $semester) {
                    foreach (array_chunk($subjects[$index], 2) as $u => $pair) {
                        $unit = $this->add('teaching_units', [
                            'level_id' => $level, 'semester_number' => $semester, 'code' => sprintf('%s%d%d%d', $code, $position, $semester, $u + 1),
                            'name' => $pair[0].($semester === 2 ? ' 2' : ''), 'credits' => $cycle === 'bts' ? 0 : [8, 8, 6, 4, 4][$u], 'category' => $u < 3 ? 'major' : 'minor',
                        ]);

                        foreach ($pair as $s => $subject) {
                            $courses[$semester][] = $this->add('subjects', [
                                'teaching_unit_id' => $unit, 'code' => sprintf('%s%d%d%d-%d', $code, $position, $semester, $u + 1, $s + 1),
                                'name' => $subject.($semester === 2 ? ' 2' : ''), 'coefficient' => $u < 3 ? 3 - $s : 1, 'hours' => 30,
                            ]);
                        }
                    }
                }

                $levels[] = compact('program', 'code', 'cycle', 'level', 'position', 'fee', 'label') + ['subjects' => $courses, 'last' => $index === count($fees) - 1, 'parts' => $cycle === 'master' ? 4 : 3];
            }
        }

        return $levels;
    }

    private function groups(array $levels, array $year, array $team): array
    {
        $groups = [];
        $teachers = [...array_slice($team['teachers'], 1), ...$team['heads']];
        $turn = 0;

        foreach ($levels as $key => $level) {
            $count = $level['position'] === 1 && $level['cycle'] !== 'master' ? 2 : 1;

            foreach (range(1, $count) as $n) {
                $name = $level['code'].$level['position'].($count > 1 ? ' '.chr(64 + $n) : '');
                $group = ['level' => $key, 'name' => $name, 'courses' => [], 'id' => $this->add('student_groups', [
                    'level_id' => $level['level'], 'academic_year_id' => $year['id'], 'name' => $name, 'capacity' => $level['cycle'] === 'master' ? 40 : 55,
                ])];

                foreach ($level['subjects'] as $semester => $subjects) {
                    foreach ($subjects as $s => $subject) {
                        // The demo teacher and the demo head share the first year of computer science.
                        $teacher = $level['code'] === 'INFO' && $level['position'] < 3 && $s === 0 ? $team['teachers'][0] : $teachers[$turn++ % count($teachers)];
                        $group['courses'][$semester][] = ['teacher' => $teacher, 'subject' => $subject, 'id' => $this->add('courses', [
                            'subject_id' => $subject, 'student_group_id' => $group['id'], 'semester_id' => $year['semesters'][$semester]['id'], 'teacher_id' => $teacher,
                        ])];
                    }
                }

                $groups[] = $group;
            }
        }

        return $groups;
    }

    /** One lesson a week for each course, without any conflict. */
    private function timetable(array &$groups, array $rooms): void
    {
        $taken = [];

        foreach ($groups as $g => &$group) {
            foreach ($group['courses'] as $semester => &$courses) {
                foreach ($courses as $c => &$course) {
                    foreach (range(0, 23) as $try) {
                        $cell = ($g * 5 + $c * 7 + $try) % 24;
                        [$day, $hour] = [intdiv($cell, 4) + 1, $cell % 4];
                        $room = current(array_filter($rooms, fn ($room) => ! isset($taken["$semester-r$room-$cell"]) && ! in_array($room, array_slice($rooms, 2, 3), true)));

                        if (($day === 6 && $hour > 1) || ! $room || isset($taken["$semester-g$g-$cell"]) || isset($taken["$semester-t{$course['teacher']}-$cell"])) {
                            continue;
                        }

                        $taken["$semester-r$room-$cell"] = $taken["$semester-g$g-$cell"] = $taken["$semester-t{$course['teacher']}-$cell"] = true;
                        $course += ['day' => $day, 'hours' => self::HOURS[$hour], 'slot' => $this->add('timetable_slots', [
                            'course_id' => $course['id'], 'room_id' => $room, 'weekday' => $day, 'starts_at' => self::HOURS[$hour][0], 'ends_at' => self::HOURS[$hour][1],
                            'kind' => $c % 3 === 2 ? 'TD' : 'CM',
                        ])];
                        break;
                    }
                }
            }
        }
    }

    // Students, fees and payments

    private function students(array $levels, array $groups, array $past, array $current, array $team): array
    {
        $result = ['past' => [], 'current' => []];
        $receipt = 0;
        $payments = [];
        $byLevel = fn (string $when, int $level) => array_values(array_filter(array_keys($groups[$when]), fn ($g) => $groups[$when][$g]['level'] === $level));

        foreach ($groups['current'] as $g => $group) {
            $level = $levels[$group['level']];

            foreach (range(1, $level['cycle'] === 'master' ? 34 : mt_rand(46, 53)) as $n) {
                $student = $this->student($level, $current, $level['position'] > 1);
                $result['current'][$g][] = $student;
                $this->enrol($student, $level, $current, $group['id'], $payments, 'confirmed', $n);

                if ($level['position'] > 1) {
                    $choices = $byLevel('past', $group['level'] - 1);
                    $before = $choices[$n % count($choices)];
                    $result['past'][$before][] = $student;
                    $this->enrol($student, $levels[$group['level'] - 1], $past, $groups['past'][$before]['id'], $payments, 'confirmed', $n);
                }
            }
        }

        // Those who finished last year, and those who stopped.
        foreach ($groups['past'] as $g => $group) {
            $level = $levels[$group['level']];

            foreach (range(1, $level['last'] ? 32 : 5) as $n) {
                $student = $this->student($level, $past, true);
                $result['past'][$g][] = $student;
                $this->enrol($student, $level, $past, $group['id'], $payments, 'confirmed', $n);
            }
        }

        usort($payments, fn ($a, $b) => $a['paid_at'] <=> $b['paid_at']);

        foreach ($payments as $payment) {
            $receipt++;
            $this->add('payments', $payment + [
                'active_reference' => $payment['reference'], 'submission_token' => bin2hex(random_bytes(20)),
                'received_by' => $team['accountant'], 'receipt_sequence' => $receipt, 'receipt_number' => sprintf('R-%d-%06d', $payment['paid_at']->year, $receipt),
                'code' => bin2hex(random_bytes(20)),
            ]);
        }

        return $result;
    }

    private function student(array $level, array $year, bool $isOlder): array
    {
        [, $last, $first, $gender] = $this->person();
        $id = $this->peek('students');
        // Some birth dates are only known as a year.
        $isVague = mt_rand(0, 99) < 2;
        $born = $this->now->subYears(18 + $level['position'] + ($level['cycle'] === 'master' ? 4 : 0) + mt_rand(0, 3))->subDays(mt_rand(0, 360));
        $nationality = $this->pick(['Ivoirienne', 'Ivoirienne', 'Ivoirienne', 'Ivoirienne', 'Ivoirienne', 'Ivoirienne', 'Ivoirienne', 'Burkinabè', 'Malienne', 'Togolaise', 'Béninoise', 'Guinéenne', 'Gabonaise']);
        $this->add('students', [
            'user_id' => null, 'matricule' => sprintf('%02d-%s-%04d', ($year['start']->year - ($isOlder ? 1 : 0)) % 100, $level['code'], $id), 'last_name' => $last, 'first_names' => $first, 'gender' => $gender,
            'birth_date' => $isVague ? null : $born->toDateString(), 'birth_note' => $isVague ? 'Né vers '.$born->year : null, 'birth_place' => $this->pick(DemoCatalogue::PLACES),
            'nationality' => $nationality, 'id_type' => $nationality === 'Ivoirienne' ? 'Carte nationale d’identité' : 'Carte consulaire',
            'phone' => '+225 05 00 00 '.sprintf('%02d %02d', mt_rand(0, 99), mt_rand(0, 99)), 'emergency_name' => $this->person()[0], 'emergency_phone' => '+225 01 00 00 '.sprintf('%02d %02d', mt_rand(0, 99), mt_rand(0, 99)),
        ]);

        foreach (['id_document', 'diploma', 'transcript'] as $kind) {
            // About one file in ten is incomplete.
            if (mt_rand(0, 99) < 96) {
                $this->add('student_files', ['student_id' => $id, 'kind' => $kind, 'received_at' => $year['start']]);
            }
        }

        foreach (['birth_certificate' => 17, 'photo' => 23] as $kind => $missingEvery) {
            if ($id % $missingEvery !== 0) {
                $this->add('student_files', ['student_id' => $id, 'kind' => $kind, 'received_at' => $year['start']]);
            }
        }

        // Ability and seriousness follow the student through both years.
        return ['id' => $id, 'level' => max(5.0, min(17.5, $this->bell(12.1, 2.3))), 'absent' => max(0.5, $this->bell(5, 4)), 'adult' => ! $isVague];
    }

    private function enrol(array $student, array $level, array $year, int $group, array &$payments, string $status, int $n): void
    {
        $isAssigned = $level['cycle'] === 'bts' && mt_rand(0, 99) < 35;
        $hasScholarship = mt_rand(0, 99) < 6;
        $fee = $isAssigned ? intdiv($level['fee'], 3) : $level['fee'];
        $discount = $hasScholarship ? intdiv($fee, 4) : 0;
        $start = $year['start'];
        $enrolment = $this->add('enrolments', [
            'student_id' => $student['id'], 'academic_year_id' => $year['id'], 'level_id' => $level['level'], 'student_group_id' => $group,
            'kind' => $isAssigned ? 'affecte' : 'non_affecte', 'has_scholarship' => $hasScholarship, 'status' => $status,
            'discount' => $discount, 'discount_reason' => $hasScholarship ? 'Bourse de l’école' : null, 'enrolled_on' => $start->subDays(mt_rand(1, 20))->toDateString(),
        ]);

        // Paper given by the State to the students it sends. One in nine is still expected.
        if ($isAssigned && $student['id'] % 9 !== 0 && ! isset($this->assigned[$student['id']])) {
            $this->assigned[$student['id']] = true;
            $this->add('student_files', ['student_id' => $student['id'], 'kind' => 'assignment', 'received_at' => $start]);
        }

        $isPast = $start->addWeeks(45)->isBefore($this->now);
        // Good payers, late payers, and people in real difficulty.
        $profile = mt_rand(0, 99);

        foreach (Money::split($fee - $discount, $level['parts']) as $i => $amount) {
            $due = $start->addWeeks([0, 9, 20, 28][$i]);
            $this->add('instalments', ['enrolment_id' => $enrolment, 'label' => $i === 0 ? 'Inscription et première tranche' : 'Tranche '.($i + 1), 'amount' => $amount, 'due_on' => $due->toDateString()]);
            $paidAt = $due->addDays($profile < 65 ? mt_rand(-10, 3) : mt_rand(5, 45))->setTime(mt_rand(8, 16), mt_rand(0, 59));
            $isMissing = $profile >= 90 && $i > 0 && ! ($isPast && $i === 1);

            if ($isMissing || $paidAt->isAfter($this->now->subHour())) {
                continue;
            }

            $method = $this->pick(['cash', 'wave', 'wave', 'wave', 'orange', 'orange', 'mtn', 'moov', 'transfer']);
            // Late payers often give half first.
            foreach ($profile >= 80 && $amount > 100000 && $paidAt->addDays(20)->isBefore($this->now) ? [intdiv($amount, 2), $amount - intdiv($amount, 2)] : [$amount] as $p => $part) {
                $payments[] = [
                    'enrolment_id' => $enrolment, 'amount' => $part, 'method' => $method, 'paid_at' => $paidAt->addDays($p * 18),
                    'reference' => $method === 'cash' ? null : 'DEMO-'.strtoupper(bin2hex(random_bytes(6))),
                ];
            }
        }
    }

    // Lessons and absences

    private function sessions(array $groups, array $students, array $past, array $current): void
    {
        foreach (['past' => $past, 'current' => $current] as $when => $year) {
            foreach ($groups[$when] as $g => $group) {
                foreach ($group['courses'] as $semester => $courses) {
                    if ($when === 'current' && $semester === 2) {
                        continue;
                    }

                    foreach ($courses as $c => $course) {
                        $day = $course['day'] ?? $c % 5 + 1;
                        [$from, $to] = $course['hours'] ?? self::HOURS[$c % 4];

                        foreach ($when === 'past' ? [2, 5, 8, 11, 14, 16] : range(0, 11) as $week) {
                            $date = $year['semesters'][$semester]['start']->addWeeks($week)->addDays($day - 1);

                            // The last days stay open, so that a visitor has a roll to call.
                            if ($date->isAfter($this->now->subDays(2)) || mt_rand(0, 99) < 4) {
                                continue;
                            }

                            $session = $this->add('class_sessions', ['course_id' => $course['id'], 'taken_by' => $course['teacher'], 'held_on' => $date->toDateString(), 'starts_at' => $from, 'ends_at' => $to]);

                            foreach ($students[$when][$g] as $student) {
                                // Mondays and Saturdays are emptier.
                                if (mt_rand(0, 9999) < $student['absent'] * 100 * (in_array($day, [1, 6], true) ? 1.6 : 0.85)) {
                                    $isLate = mt_rand(0, 99) < 25;
                                    $isJustified = ! $isLate && mt_rand(0, 99) < 30;
                                    $this->add('absences', [
                                        'class_session_id' => $session, 'student_id' => $student['id'], 'is_late' => $isLate, 'minutes' => $isLate ? mt_rand(1, 4) * 10 : 120,
                                        'justification' => $isJustified ? $this->pick(['Certificat médical', 'Raison familiale', 'Convocation administrative']) : null,
                                        'justified_at' => $isJustified ? $date->addDays(2) : null,
                                    ]);
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    // Marks

    private function marks(array $groups, array $students, array $past, array $current): void
    {
        foreach (['past' => $past, 'current' => $current] as $when => $year) {
            foreach ($groups[$when] as $g => $group) {
                foreach ($group['courses'] as $semester => $courses) {
                    if ($when === 'current' && $semester === 2) {
                        continue;
                    }

                    $start = $year['semesters'][$semester]['start'];

                    foreach ($courses as $c => $course) {
                        $difficulty = [0, -1.6, 0.4, -2.1, 0.8, 0.3, 1.1, 0.9, 0.2, 1.4][$c % 10];

                        if ($when === 'past') {
                            $this->assessment($course, 'continuous', 'Devoir 1', 40, $start->addWeeks(7), 'published', $students[$when][$g], $difficulty);
                            $this->assessment($course, 'exam', 'Examen de fin de semestre', 60, $start->addWeeks(18), 'published', $students[$when][$g], $difficulty - 0.4);

                            continue;
                        }

                        $this->assessment($course, 'continuous', 'Interrogation 1', 15, $start->addWeeks(4), 'published', $students[$when][$g], $difficulty);
                        // The second test is at every stage of its journey.
                        $status = ['published', 'published', 'validated', 'submitted', 'draft'][($g + $c) % 5];
                        $this->assessment($course, 'continuous', 'Devoir 1', 25, $start->addWeeks(9), $status, $students[$when][$g], $difficulty, $status === 'draft' ? 0.6 : 1);
                    }
                }
            }
        }
    }

    private function assessment(array $course, string $type, string $title, int $weight, CarbonImmutable $date, string $status, array $students, float $difficulty, float $share = 1): void
    {
        $step = array_search($status, ['draft', 'submitted', 'validated', 'published'], true);
        $id = $this->add('assessments', [
            'course_id' => $course['id'], 'type' => $type, 'title' => $title, 'weight' => $weight, 'held_on' => $date->toDateString(), 'status' => $status,
            'submitted_by' => $step > 0 ? $course['teacher'] : null, 'submitted_at' => $step > 0 ? $date->addDays(5) : null,
            'validated_by' => $step > 1 ? $this->director : null, 'validated_at' => $step > 1 ? $date->addDays(7) : null,
            'published_at' => $step > 2 ? $date->addDays(8) : null,
        ]);

        foreach (array_slice($students, 0, (int) ceil(count($students) * $share)) as $student) {
            $isAbsent = mt_rand(0, 999) < 12;
            // Quarter points, as teachers really mark.
            $score = (int) (round(max(0.5, min(19.5, $this->bell($student['level'] + $difficulty, 2.1))) * 4) * 25);
            $this->add('grades', [
                'assessment_id' => $id, 'student_id' => $student['id'], 'entered_by' => $course['teacher'],
                'score' => $isAbsent ? null : $score, 'is_absent' => $isAbsent, 'is_excused' => false,
            ]);
        }
    }

    /** Validated by the direction, who never teaches. */
    private int $director;

    /** The demo student is in first year of computer science, and the demo parent follows them. */
    private function demoPeople(array $students): void
    {
        $this->flush();
        $group = StudentGroup::where('name', 'INFO2')->whereHas('academicYear', fn ($query) => $query->where('is_current', true))->firstOrFail();
        $student = $group->enrolments()->with('student')->orderBy('id')->skip(4)->firstOrFail()->student;
        $account = $this->user(explode(' ', $student->first_names)[0].' '.$student->last_name, Role::Student, 'student@example.test');
        $parent = $this->user($student->emergency_name, Role::Guardian, 'guardian@example.test');
        $this->flush();
        $student->update(['user_id' => $account, 'email' => 'student@example.test']);
        $this->add('student_guardians', ['student_id' => $student->id, 'user_id' => $parent, 'relation' => 'Parent', 'granted_at' => $this->now->subMonths(2)]);
    }

    // Tools

    private function add(string $table, array $row): int
    {
        $id = $this->peek($table);
        $this->ids[$table]++;
        // Same columns in every row of a block, whatever the case.
        $this->rows[$table][] = ['id' => $id, 'school_id' => $this->school->id, 'created_at' => $row['paid_at'] ?? $this->now, 'updated_at' => $this->now] + $row;

        return $id;
    }

    private function peek(string $table): int
    {
        return $this->ids[$table] ??= (int) DB::table($table)->max('id') + 1;
    }

    /** Writes the waiting rows. Parents come first because tables were first used in that order. */
    private function flush(): void
    {
        foreach (['users', 'academic_years', 'semesters', 'rooms', 'programs', 'levels', 'teaching_units', 'subjects', 'student_groups', 'courses', 'timetable_slots',
            'students', 'student_files', 'enrolments', 'instalments', 'payments', 'class_sessions', 'absences', 'assessments', 'grades', 'student_guardians'] as $table) {
            foreach (array_chunk($this->rows[$table] ?? [], 400) as $block) {
                DB::table($table)->insert($block);
            }
            unset($this->rows[$table]);
        }
    }

    private function pick(array $values): mixed
    {
        return $values[mt_rand(0, count($values) - 1)];
    }

    private function bell(float $mean, float $deviation): float
    {
        $u = (mt_rand(1, 999999)) / 1000000;
        $v = (mt_rand(1, 999999)) / 1000000;

        return $mean + $deviation * sqrt(-2 * log($u)) * cos(2 * M_PI * $v);
    }
}
