<x-layouts.app title="Notes à valider">
    <nav aria-label="État" class="mb-5 flex flex-wrap gap-2">
        @foreach (['submitted' => 'À valider', 'validated' => 'À publier', 'published' => 'Publiées'] as $value => $label)
            <a href="{{ route('validation.index', ['etat' => $value]) }}" class="btn btn-small {{ $filter->value === $value ? 'btn-main' : 'btn-line' }}" @if ($filter->value === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @if ($assessments->isEmpty())
        <x-empty title="Rien ici"><p>Aucune évaluation dans cet état.</p></x-empty>
    @else
        <table class="table table-stack">
            <thead><tr><th>Évaluation</th><th>Cours</th><th>Enseignant</th><th>Envoyée le</th></tr></thead>
            <tbody>
                @foreach ($assessments as $assessment)
                    <tr>
                        <td><a href="{{ route('validation.show', $assessment) }}" class="inline-flex min-h-11 items-center">{{ $assessment->title }}</a></td>
                        <td data-label="Cours">{{ $assessment->course->subject->name }}, {{ $assessment->course->group->name }}</td>
                        <td data-label="Enseignant">{{ $assessment->course->teacher?->name ?? 'Non attribué' }}</td>
                        <td data-label="Envoyée le">{{ $assessment->submitted_at?->format('d/m/Y') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $assessments->links() }}
    @endif
</x-layouts.app>
