<?php

namespace App\Http\Controllers\Schooling;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Schooling\Contrast;
use App\Services\Schooling\Phone;
use App\Support\CurrentSchool;
use App\Support\Score;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SchoolController extends Controller
{
    /** The two text colours a school colour must stay readable with. */
    private const ON_PRIMARY = '#FFFFFF';

    private const ON_ACCENT = '#0B2B4F';

    public function __construct(private CurrentSchool $current) {}

    public function edit()
    {
        $school = $this->current->get();

        return view('schooling.school.edit', ['school' => $school, 'rules' => $school->rules()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'required|string|max:30',
            'city' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:255',
            'phone' => ['nullable', 'string', 'max:30', Phone::rule()],
            'whatsapp' => ['nullable', 'string', 'max:30', Phone::rule()],
            'email' => 'nullable|email|max:255',
            'description' => 'nullable|string|max:5000',
            'primary_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/', $this->readableWith(self::ON_PRIMARY, 'du texte blanc')],
            'accent_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/', $this->readableWith(self::ON_ACCENT, 'du texte marine')],
        ]);

        foreach (['phone', 'whatsapp'] as $field) {
            $data[$field] = ! empty($data[$field]) ? Phone::normalize($data[$field]) : null;
        }

        $school = $this->current->get();
        $school->fill($data);

        // The platform approved a name. Capitals and accents may be corrected, another name is checked again.
        $isRenamed = $school->is_verified && collect(['name', 'short_name'])
            ->contains(fn (string $field) => Str::slug($school->getOriginal($field)) !== Str::slug($school->$field));

        DB::transaction(function () use ($school, $isRenamed) {
            if ($isRenamed) {
                ActivityLog::record('platform.renamed', "Nom changé, à vérifier : {$school->getOriginal('name')} ({$school->getOriginal('short_name')}) devient {$school->name} ({$school->short_name})");
                $school->is_verified = false;
            }

            $school->save();
            ActivityLog::record('school.update', 'Coordonnées et couleurs de l’école modifiées.');
        });

        if ($isRenamed) {
            return back()->with('success', 'Réglages enregistrés. Le nom a changé : la page publique est fermée jusqu’à sa vérification par SmartCampus.');
        }

        return back()->with('success', 'Réglages enregistrés.');
    }

    public function rules(Request $request)
    {
        $mark = fn (string $attribute, mixed $value, \Closure $fail) => Score::parse((string) $value) === null ? $fail('Saisissez une note entre 0 et 20.') : null;
        $data = $request->validate([
            'pass_mark' => ['required', $mark],
            'floor_mark' => ['required', $mark],
            'compensation_floor' => ['required', $mark],
            'resit_keeps' => 'required|in:best,last',
            'continuous_weight' => 'required|integer|min:0|max:100',
            'exam_weight' => 'required|integer|min:0|max:100',
            'absence_alert_hours' => 'required|integer|min:1|max:500',
            'retention_years' => 'required|integer|min:1|max:100',
            'mentions' => 'required|array|min:1|max:6',
            'mentions.*.from' => ['required', $mark],
            'mentions.*.label' => 'required|string|max:30',
        ]);

        if ((int) $data['continuous_weight'] + (int) $data['exam_weight'] !== 100) {
            throw ValidationException::withMessages(['exam_weight' => 'Contrôle continu et examen doivent totaliser 100.']);
        }

        $pass = Score::parse($data['pass_mark']);

        if (Score::parse($data['floor_mark']) > $pass || Score::parse($data['compensation_floor']) > $pass) {
            throw ValidationException::withMessages(['floor_mark' => 'Les planchers ne peuvent pas dépasser la note de validation.']);
        }

        $mentions = collect($data['mentions'])->map(fn (array $mention) => [Score::parse($mention['from']), $mention['label']])
            ->sortByDesc(0)->values()->all();
        $school = $this->current->get();
        $school->update(['settings' => [
            ...($school->settings ?? []),
            'pass_mark' => $pass,
            'floor_mark' => Score::parse($data['floor_mark']),
            'compensation_floor' => Score::parse($data['compensation_floor']),
            'compensate_units' => $request->boolean('compensate_units'),
            'resit_keeps' => $data['resit_keeps'],
            'continuous_weight' => (int) $data['continuous_weight'],
            'exam_weight' => (int) $data['exam_weight'],
            'absence_alert_hours' => (int) $data['absence_alert_hours'],
            'retention_years' => (int) $data['retention_years'],
            'mentions' => $mentions,
        ]]);
        ActivityLog::record('school.rules', 'Règles de calcul modifiées.');

        return back()->with('success', 'Règles enregistrées. Les résultats déjà délibérés ne changent pas.');
    }

    private function readableWith(string $text, string $label): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($text, $label) {
            if (preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $value) && Contrast::ratio($value, $text) < 4.5) {
                $fail("Cette couleur ne contraste pas assez avec $label (4,5 au minimum).");
            }
        };
    }
}
