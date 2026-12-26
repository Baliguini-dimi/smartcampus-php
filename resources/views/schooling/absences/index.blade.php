<x-layouts.app title="Absences">
    @if (! $year)
        <x-empty title="Aucune année courante." />
    @else
        <section class="sheet mb-6"><h2>Au-dessus du seuil ({{ $threshold }} h non justifiées)</h2>
            @forelse ($alerts as $student)
                <p class="flex min-h-11 flex-wrap items-center justify-between gap-3 border-b border-line">
                    <a href="{{ route('absences.index', ['student' => $student->id]) }}">{{ $student->fullName() }} ({{ $student->matricule }})</a>
                    <x-status tone="bad">{{ number_format($student->missed / 60, 1, ',', ' ') }} h</x-status>
                </p>
            @empty
                <p>Aucun étudiant n’atteint le seuil.</p>
            @endforelse
        </section>

        <p class="mb-4 flex flex-wrap gap-3">
            <a href="{{ route('absences.index') }}" class="btn btn-line">Toutes</a>
            <a href="{{ route('absences.index', ['status' => 'open']) }}" class="btn btn-line">Non justifiées</a>
        </p>

        @if ($absences->isEmpty())
            <x-empty title="Aucune absence enregistrée." />
        @else
            <table class="table table-stack">
                <caption>Absences de l’année</caption>
                <thead><tr><th>Étudiant</th><th>Séance</th><th>Durée</th><th>Justification</th></tr></thead>
                <tbody>
                    @foreach ($absences as $absence)
                        <tr>
                            <td data-label="Étudiant">{{ $absence->student->fullName() }}</td>
                            <td data-label="Séance">{{ $absence->classSession->held_on->format('d/m/Y') }}, {{ $absence->classSession->course->subject->name }} ({{ $absence->classSession->course->group->name }})</td>
                            <td data-label="Durée">{{ $absence->is_late ? 'Retard' : 'Absence' }}, {{ $absence->minutes }} min</td>
                            <td data-label="Justification">
                                @if ($absence->justified_at)
                                    <x-status tone="good">Justifiée</x-status> {{ $absence->justification }}
                                @else
                                    <x-status tone="warn">Non justifiée</x-status>
                                    @can('attendance.justify')
                                        <form method="post" action="{{ route('absences.justify', $absence) }}" class="mt-2 flex flex-wrap justify-end gap-2">@csrf
                                            <input name="justification" required maxlength="255" aria-label="Motif de la justification" placeholder="Motif" class="input max-w-60">
                                            <button class="btn btn-line">Justifier</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $absences->links() }}
        @endif
    @endif
</x-layouts.app>
