@php($status = $assessment->status->value)
<x-layouts.app :title="$assessment->title" :back="route('validation.index', ['etat' => $status])">
    <p class="mb-4">
        {{ $assessment->course->subject->name }}, {{ $assessment->course->group->name }}. {{ $assessment->type->label() }}, poids {{ $assessment->weight }}.<br>
        <span class="hint">Enseignant : {{ $assessment->course->teacher?->name ?? 'non attribué' }}. Envoyée par {{ $assessment->submitter?->name ?? 'inconnu' }}.
            @if ($assessment->validator) Validée par {{ $assessment->validator->name }}. @endif</span>
    </p>
    <p class="mb-4"><x-status :tone="['submitted' => 'warn', 'validated' => 'info', 'published' => 'good'][$status]">{{ $assessment->status->label() }}</x-status></p>
    @unless ($canAct)
        <p class="mb-4 border-l-4 border-warn bg-mist px-4 py-3">Lecture seule : le semestre est clos, ou vous avez saisi, envoyé ou enseigné ces notes. Une autre personne doit les traiter.</p>
    @endunless

    <dl class="mb-6 grid grid-cols-2 gap-x-6 gap-y-3 rounded-sm bg-mist p-4 sm:grid-cols-3 lg:grid-cols-5">
        @foreach ($summary as $label => $value)
            <div><dt class="text-sm">{{ $label }}</dt><dd class="num text-lg font-bold">{{ $value }}</dd></div>
        @endforeach
    </dl>

    <table class="table table-stack mb-6">
        <thead><tr><th>Étudiant</th><th class="num">Note</th>@if ($canAct && $status !== 'submitted')<th>Correction</th>@endif</tr></thead>
        <tbody>
            @foreach ($students as $student)
                <tr>
                    <td>{{ $student->fullName() }}</td>
                    <td class="num" data-label="Note">{{ \App\Services\Grading\Mark::label($grades->get($student->id)) }}</td>
                    @if ($canAct && $status !== 'submitted')
                        <td data-label="Correction">
                            <details class="text-left">
                                <summary class="min-h-11 py-2 underline">Corriger</summary>
                                <form method="post" action="{{ route('grades.correct', $assessment) }}" class="space-y-2">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $student->id }}">
                                    <label class="label">Nouvelle note<input name="value" class="input" inputmode="decimal" maxlength="5"></label>
                                    <label class="label">Ou absence<select name="status" class="input"><option value="">Présent</option><option value="absent">Absent</option><option value="excused">Absent justifié</option></select></label>
                                    <label class="label">Motif<input name="reason" class="input" maxlength="255" required></label>
                                    <button class="btn btn-line btn-small">Enregistrer la correction</button>
                                </form>
                            </details>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>

    @if ($canAct && $status === 'submitted')
        <form method="post" action="{{ route('assessments.validate', $assessment) }}" class="mb-6" data-confirm="Valider ces notes ?">@csrf
            <button class="btn btn-main">Valider les notes</button>
        </form>
        <form method="post" action="{{ route('assessments.return', $assessment) }}" class="sheet space-y-3">@csrf
            <h2>Renvoyer à l’enseignant</h2>
            <x-field name="reason" label="Motif" maxlength="255" required />
            <button class="btn btn-line">Renvoyer</button>
        </form>
    @elseif ($canAct && $status === 'validated')
        <form method="post" action="{{ route('assessments.publish', $assessment) }}" data-confirm="Publier ces notes aux étudiants ?">@csrf
            <button class="btn btn-main">Publier les notes</button>
        </form>
    @endif

    @if ($changes->isNotEmpty())
        <section class="sheet mt-6">
            <h2>Historique des corrections</h2>
            <ul>
                @foreach ($changes as $change)
                    <li class="border-b border-line py-2">{{ $change->grade->student->fullName() }} : {{ $change->old_value }} vers {{ $change->new_value }}<br>
                        <span class="hint">{{ $change->user?->name }}, le {{ $change->created_at->format('d/m/Y à H:i') }}. Motif : {{ $change->reason }}</span></li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layouts.app>
