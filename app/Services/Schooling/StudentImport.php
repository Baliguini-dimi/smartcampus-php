<?php

namespace App\Services\Schooling;

use App\Enums\EnrolmentKind;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentMethod;
use App\Http\Requests\Schooling\StudentRequest;
use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Level;
use App\Models\Student;
use App\Models\StudentGroup;
use App\Models\User;
use App\Services\Finance\PaymentService;
use App\Services\Finance\SchoolLock;
use App\Support\Money;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Checks a whole sheet first, then registers everybody or nobody. */
class StudentImport
{
    /** Cells kept as they are, once checked. */
    private const TEXTS = ['last_name', 'first_names', 'birth_place', 'nationality', 'email', 'emergency_name'];

    private const PHONES = ['phone', 'emergency_phone'];

    private const MAX_AMOUNT = 100000000;

    private array $errors = [];

    private array $warnings = [];

    public function __construct(private EnrolmentService $enrolments, private PaymentService $payments) {}

    /**
     * Reads the database, writes nothing. The fingerprint changes when the result would.
     *
     * @param  list<array{line:int, cells:array<string, string>}>  $rows
     * @return array{rows:list<array>, errors:list<array>, warnings:list<array>, levels:array<string, int>, due:int, paid:int, fingerprint:string}
     */
    public function check(AcademicYear $year, array $rows): array
    {
        $this->errors = $this->warnings = [];
        $levels = Level::with('program')->get();
        $groups = StudentGroup::where('academic_year_id', $year->id)
            ->withCount(['enrolments as taken' => fn ($query) => $query->where('status', '!=', EnrolmentStatus::Withdrawn)])->get();
        $prepared = array_map(fn (array $row) => $this->prepare($row['line'], $row['cells'], $levels, $groups), $rows);

        $this->checkPlaces($prepared, $groups);
        $this->checkDuplicates($prepared);
        usort($this->errors, fn ($one, $two) => $one['line'] <=> $two['line']);

        $names = $levels->mapWithKeys(fn (Level $level) => [$level->id => StudentImportFile::levelLabel($level)]);
        $report = [
            'rows' => $prepared,
            'errors' => $this->errors,
            'warnings' => $this->warnings,
            'levels' => collect($prepared)->filter(fn ($row) => $row['level_id'])->countBy(fn ($row) => $names[$row['level_id']])->sortKeys()->all(),
            'due' => array_sum(array_column($prepared, 'due')),
            'paid' => array_sum(array_column($prepared, 'paid')),
        ];

        return [...$report, 'fingerprint' => hash('sha256', json_encode([$year->id, $report], JSON_THROW_ON_ERROR))];
    }

    /** Everything is checked again under the lock of the school: someone may have worked in between. */
    public function run(AcademicYear $year, array $rows, User $user, string $fingerprint): int
    {
        return DB::transaction(function () use ($year, $rows, $user, $fingerprint) {
            SchoolLock::acquire();
            $report = $this->check($year, $rows);

            if ($report['errors'] !== [] || ! hash_equals($report['fingerprint'], $fingerprint)) {
                throw ValidationException::withMessages(['import' => 'L’école a changé depuis le contrôle. Relisez le résultat ci-dessous. Rien n’a été enregistré.']);
            }

            // Given matricules first, so that an automatic one never takes their place.
            foreach (collect($report['rows'])->sortBy(fn ($row) => $row['identity']['matricule'] === null) as $row) {
                $student = $this->enrolments->register($row['identity'], [
                    'academic_year_id' => $year->id, 'status' => EnrolmentStatus::Confirmed->value,
                    ...Arr::only($row, ['level_id', 'student_group_id', 'kind', 'has_scholarship', 'discount', 'discount_reason']),
                ]);

                if ($row['paid'] > 0) {
                    $enrolment = $student->enrolments()->where('academic_year_id', $year->id)->firstOrFail();
                    $this->payments->record($enrolment, $user, $row['paid'], PaymentMethod::Opening, null, Str::random(40));
                }
            }

            $count = count($report['rows']);
            ActivityLog::record('student.import', "Import de $count étudiants en {$year->label}, ".Money::format($report['paid']).' repris.');

            return $count;
        });
    }

    private function prepare(int $line, array $cells, Collection $levels, Collection $groups): array
    {
        $cell = fn (string $key) => $cells[$key] ?? '';
        $identity = $this->identity($line, $cells);
        $level = $this->level($line, $cell('level'), $levels);
        $group = $level && $cell('group') !== '' ? $this->group($line, $cell('group'), $level, $groups) : null;
        $kind = match (StudentImportFile::plain($cell('kind'))) {
            'affecte', 'affecteparletat' => EnrolmentKind::Assigned,
            'nonaffecte' => EnrolmentKind::Unassigned,
            default => $this->error($line, 'kind', 'Écrivez « Affecté » ou « Non affecté ».'),
        };
        $discount = $this->amount($line, 'discount', $cell('discount'));
        $paid = $this->amount($line, 'paid', $cell('paid'));
        $due = 0;

        if ($discount > 0 && $cell('discount_reason') === '') {
            $this->error($line, 'discount_reason', 'Indiquez le motif de la remise.');
        }

        if (mb_strlen($cell('discount_reason')) > 255) {
            $this->error($line, 'discount_reason', 'Texte trop long : 255 caractères au plus.');
        }

        if ($level && $kind) {
            $due = $this->enrolments->fee($level, $kind) - $discount;

            if ($due < 0) {
                $this->error($line, 'discount', 'La remise dépasse les frais du niveau.');
            } elseif ($paid > $due) {
                $this->error($line, 'paid', 'Le montant dépasse les frais de l’année : '.Money::format($due).'.');
            }
        }

        return [
            'line' => $line, 'identity' => $identity, 'level_id' => $level?->id, 'student_group_id' => $group?->id, 'kind' => $kind?->value,
            'has_scholarship' => match (StudentImportFile::plain($cell('has_scholarship'))) {
                '', 'non', 'n' => false,
                'oui', 'o' => true,
                default => (bool) $this->error($line, 'has_scholarship', 'Écrivez « Oui » ou « Non ».'),
            },
            'discount' => $discount, 'discount_reason' => $discount > 0 ? $cell('discount_reason') : null, 'paid' => $paid, 'due' => max(0, $due),
        ];
    }

    /** Same rules as the form used for one student. */
    private function identity(int $line, array $cells): array
    {
        $data = array_map(fn ($text) => $text === '' ? null : $text, Arr::only($cells, self::TEXTS));
        $matricule = $cells['matricule'] ?? '';
        $birth = $cells['birth_date'] ?? '';
        $known = true;

        // The matricule also names files, so a slash or a space would break them.
        if ($matricule !== '' && ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,29}$/', $matricule)) {
            $this->error($line, 'matricule', 'Lettres sans accent, chiffres, tirets et points seulement, 30 caractères au plus.');
        }

        $data['matricule'] = $matricule === '' ? null : $matricule;
        $data['gender'] = match (StudentImportFile::plain($cells['gender'] ?? '')) {
            '' => null,
            'f', 'femme', 'feminin' => 'F',
            'm', 'h', 'homme', 'masculin' => 'M',
            default => $this->error($line, 'gender', 'Écrivez « F » ou « M ».'),
        };

        if (preg_match('/^(?:n[ée]e?(?:\(e\))? )?vers (\d{4})$/iu', $birth, $parts)) {
            $data['birth_note'] = 'vers '.$parts[1];
        } elseif ($birth !== '') {
            $data['birth_date'] = $this->date($birth) ?? '';
            $known = $data['birth_date'] !== '';
        }

        if (! $known) {
            unset($data['birth_date']);
            $this->error($line, 'birth_date', 'Date non reconnue. Écrivez JJ/MM/AAAA.');
        }

        foreach (self::PHONES as $field) {
            // Excel drops the first zero of a number.
            $data[$field] = preg_replace('/^(?=[1-7]\d{8}$)/', '0', str_replace(' ', '', $cells[$field] ?? '')) ?: null;
        }

        $rules = Arr::except((new StudentRequest)->rules(), 'application_id');
        $titles = array_map(fn ($column) => $column[0], StudentImportFile::COLUMNS);

        foreach (Validator::make($data, $rules, [], $titles)->errors()->toArray() as $field => $messages) {
            $this->error($line, $field, $messages[0]);
        }

        foreach (self::PHONES as $field) {
            $data[$field] = $data[$field] === null ? null : Phone::normalize($data[$field]);
        }

        return $data;
    }

    private function date(string $text): ?string
    {
        // A date in a cell without date format is a number of days since 1900.
        if (preg_match('/^\d{5}$/', $text)) {
            return Carbon::create(1899, 12, 30)->addDays((int) $text)->toDateString();
        }

        $parts = match (true) {
            (bool) preg_match('~^(\d{1,2})[/.-](\d{1,2})[/.-](\d{4})$~', $text, $found) => [$found[3], $found[2], $found[1]],
            (bool) preg_match('~^(\d{4})-(\d{2})-(\d{2})$~', $text, $found) => [$found[1], $found[2], $found[3]],
            default => null,
        };

        return $parts && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]) ? vsprintf('%04d-%02d-%02d', $parts) : null;
    }

    private function level(int $line, string $text, Collection $levels): ?Level
    {
        $wanted = StudentImportFile::plain($text);
        $found = $levels->filter(fn (Level $level) => in_array($wanted, [
            StudentImportFile::plain(StudentImportFile::levelLabel($level)), StudentImportFile::plain($level->program->name.$level->name),
        ], true));

        return match (true) {
            $text === '' => $this->error($line, 'level', 'À remplir.'),
            $found->isEmpty() => $this->error($line, 'level', 'Niveau inconnu : « '.Str::limit($text, 60).' ». Copiez-le depuis la feuille « Niveaux et groupes ».'),
            $found->count() > 1 => $this->error($line, 'level', 'Deux niveaux portent ce nom. Renommez l’un d’eux dans les filières.'),
            default => $found->first(),
        };
    }

    private function group(int $line, string $text, Level $level, Collection $groups): ?StudentGroup
    {
        $wanted = StudentImportFile::plain($text);

        return $groups->first(fn (StudentGroup $group) => $group->level_id === $level->id && StudentImportFile::plain($group->name) === $wanted)
            ?? $this->error($line, 'group', 'Aucun groupe « '.Str::limit($text, 60).' » dans ce niveau pour cette année.');
    }

    /** Accepts "150 000", "150.000" and "150000 F CFA". */
    private function amount(int $line, string $column, string $text): int
    {
        $digits = preg_replace('/(f\s*cfa|cfa|f)$/i', '', str_replace(' ', '', $text));
        $digits = preg_match('/^\d{1,3}([.,]\d{3})+$/', $digits) ? str_replace(['.', ','], '', $digits) : $digits;

        if ($digits === '' && $text === '') {
            return 0;
        }

        if (! preg_match('/^\d{1,9}$/', $digits) || (int) $digits > self::MAX_AMOUNT) {
            $this->error($line, $column, 'Montant non reconnu. Écrivez seulement des chiffres, sans centimes.');

            return 0;
        }

        return (int) $digits;
    }

    private function checkPlaces(array $rows, Collection $groups): void
    {
        $free = $groups->mapWithKeys(fn (StudentGroup $group) => [$group->id => $group->capacity - $group->taken])->all();

        foreach ($rows as $row) {
            if ($row['student_group_id'] && --$free[$row['student_group_id']] < 0) {
                $group = $groups->find($row['student_group_id']);
                $this->error($row['line'], 'group', "Plus de place dans {$group->name} : {$group->capacity} au total, {$group->taken} déjà prises.");
            }
        }
    }

    private function checkDuplicates(array $rows): void
    {
        $existing = Student::toBase()->get(['matricule', 'last_name', 'first_names', 'birth_date']);
        $matricules = $existing->mapWithKeys(fn ($student) => [mb_strtolower($student->matricule) => 'déjà utilisé dans l’école'])->all();
        $people = $existing->groupBy(fn ($student) => StudentImportFile::plain($student->last_name.$student->first_names));
        $seen = [];

        foreach ($rows as $row) {
            ['line' => $line, 'identity' => $identity] = $row;

            if ($matricule = mb_strtolower((string) $identity['matricule'])) {
                if (isset($matricules[$matricule])) {
                    $this->error($line, 'matricule', "Matricule {$identity['matricule']} {$matricules[$matricule]}.");
                }

                $matricules[$matricule] ??= "déjà utilisé à la ligne $line";
            }

            $name = StudentImportFile::plain(($identity['last_name'] ?? '').($identity['first_names'] ?? ''));

            if ($name === '') {
                continue;
            }

            $birth = $identity['birth_date'] ?? null;

            foreach ($seen[$name] ?? [] as [$other, $otherBirth]) {
                if ($birth !== null && $birth === $otherBirth) {
                    $this->error($line, 'last_name', "Même nom et même date de naissance qu’à la ligne $other.");
                } elseif ($birth === null || $otherBirth === null) {
                    $this->warnings[] = ['line' => $line, 'message' => "Même nom qu’à la ligne $other, et une date de naissance manque."];
                }
            }

            foreach ($people[$name] ?? [] as $student) {
                $known = $student->birth_date === null ? null : substr($student->birth_date, 0, 10);

                if ($birth === null || $known === null || $birth === $known) {
                    $this->warnings[] = ['line' => $line, 'message' => "Un étudiant du même nom existe déjà, matricule {$student->matricule}."];
                }
            }

            $seen[$name][] = [$line, $birth];
        }
    }

    /** Null, so that it can stand for the missing value. */
    private function error(int $line, string $column, string $message): null
    {
        $title = StudentImportFile::COLUMNS[$column === 'birth_note' ? 'birth_date' : $column][0];
        $this->errors[] = ['line' => $line, 'column' => $title, 'message' => $message];

        return null;
    }
}
