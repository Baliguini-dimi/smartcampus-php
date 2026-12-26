@if ($absences->isEmpty())
    <x-empty title="Aucune absence" />
@else
    <table class="table table-stack">
        <thead><tr><th>Cours</th><th>Date</th><th>Durée</th><th>État</th></tr></thead>
        <tbody>
            @foreach ($absences as $absence)
                <tr>
                    <td>{{ $absence->classSession->course->subject->name }}</td>
                    <td data-label="Date">{{ $absence->classSession->held_on->format('d/m/Y') }} à {{ $absence->classSession->starts_at }}</td>
                    <td data-label="Durée">{{ $absence->is_late ? 'Retard de ' : '' }}{{ $absence->minutes }} min</td>
                    <td data-label="État">@if ($absence->justified_at)<x-status tone="good">Justifiée</x-status>@else<x-status tone="warn">Non justifiée</x-status>@endif</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    {{ $absences->links() }}
@endif
