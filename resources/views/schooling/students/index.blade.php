<x-layouts.app title="Étudiants">
    @can('students.manage')
        <x-slot:actions>
            <a href="{{ route('students.create') }}" class="btn btn-main">Inscrire un étudiant</a>
            @can('school.manage')<a href="{{ route('students.import') }}" class="btn btn-line">Importer</a>@endcan
        </x-slot:actions>
    @endcan

    <form method="get" class="mb-6 grid gap-3 md:grid-cols-3">
        <x-field name="q" label="Nom ou matricule" type="search" :value="$filters['q'] ?? null" />
        <x-field name="year" label="Année" :options="$years" :value="$yearId" />
        <x-field name="program" label="Filière" :options="$programs" empty="Toutes" :value="$filters['program'] ?? null" />
        <x-field name="level" label="Niveau" :options="$levels" empty="Tous" :value="$filters['level'] ?? null" />
        <x-field name="group" label="Groupe" :options="$groups" empty="Tous" :value="$filters['group'] ?? null" />
        <x-field name="status" label="Statut" :options="$statuses" empty="Tous" :value="$filters['status'] ?? null" />
        <div><button class="btn btn-line">Filtrer</button></div>
    </form>

    @if ($students->isEmpty())
        <x-empty title="Aucun étudiant ne correspond." />
    @else
        <table class="table table-stack">
            <caption>Étudiants</caption>
            <thead><tr><th>Étudiant</th><th>Matricule</th><th>Formation</th><th>Statut</th></tr></thead>
            <tbody>
                @foreach ($students as $student)
                    @php($enrolment = $student->enrolments->first())
                    <tr>
                        <td data-label="Étudiant"><a href="{{ route('students.show', $student) }}" class="inline-flex min-h-11 items-center">{{ $student->fullName() }}</a></td>
                        <td data-label="Matricule">{{ $student->matricule }}</td>
                        <td data-label="Formation">{{ $enrolment ? $enrolment->level->program->code.', '.$enrolment->level->name.' '.$enrolment->group?->name : 'Pas inscrit cette année' }}</td>
                        <td data-label="Statut">{{ $enrolment?->status->label() ?? '–' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $students->links() }}
    @endif
</x-layouts.app>
