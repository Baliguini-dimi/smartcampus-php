<x-layouts.app title="Formations">
    @can('curriculum.manage')
        <x-slot:actions><a href="{{ route('programs.create') }}" class="btn btn-main">Nouvelle filière</a></x-slot:actions>
    @endcan

    @if ($programs->isEmpty())
        <x-empty title="Aucune filière à afficher." />
    @else
        <table class="table table-stack">
            <caption>Filières</caption>
            <thead><tr><th>Filière</th><th>Cycle</th><th>Responsable</th><th class="num">Niveaux</th></tr></thead>
            <tbody>
                @foreach ($programs as $program)
                    <tr>
                        <td data-label="Filière"><a href="{{ route('programs.show', $program) }}" class="inline-flex min-h-11 items-center">{{ $program->name }} ({{ $program->code }})</a></td>
                        <td data-label="Cycle">{{ $program->cycle->label() }}</td>
                        <td data-label="Responsable">{{ $program->head?->name ?? 'Aucun' }}</td>
                        <td data-label="Niveaux" class="num">{{ $program->levels_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $programs->links() }}
    @endif
</x-layouts.app>
