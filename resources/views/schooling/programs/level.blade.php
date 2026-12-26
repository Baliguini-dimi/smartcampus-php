<x-layouts.app :title="$level->program->name.', '.$level->name" :back="route('programs.show', $level->program_id)">
    @can('curriculum.manage')<x-demo-note route="units.store" />@endcan
    @foreach ($warnings as $semester => $credits)
        <p class="mb-4 border-l-4 border-warn bg-mist px-4 py-3">Semestre {{ $semester }} : {{ $credits }} crédits au lieu de 30. La saisie reste possible.</p>
    @endforeach

    @forelse ($level->units as $unit)
        <section class="sheet mb-4">
            <h2>{{ $unit->code }} : {{ $unit->name }}</h2>
            <p>Semestre {{ $unit->semester_number }}, {{ $categories[$unit->category] ?? $unit->category }}, {{ $unit->credits }} crédit(s).</p>
            @can('curriculum.manage')
                <details><summary class="flex min-h-11 items-center underline">Modifier l’UE</summary>
                    <form method="post" action="{{ route('units.update', $unit) }}" class="max-w-xl space-y-3">@csrf @method('put')
                        @include('schooling.programs.unit-fields', ['unit' => $unit])
                        <button class="btn btn-line">Enregistrer</button>
                    </form>
                </details>
            @endcan

            @foreach ($unit->subjects as $subject)
                <div class="border-t border-line py-3">
                    <p class="font-bold">{{ $subject->code }} : {{ $subject->name }}</p>
                    <p class="hint">Coefficient {{ $subject->coefficient }}, {{ $subject->hours }} h.</p>
                    @foreach ($groups as $group)
                        @php($course = $courses->get($subject->id.'-'.$group->id))
                        @can('curriculum.manage')
                            <form method="post" action="{{ route('courses.store') }}" class="mt-2 flex flex-wrap items-end gap-3">@csrf
                                <input type="hidden" name="subject_id" value="{{ $subject->id }}">
                                <input type="hidden" name="student_group_id" value="{{ $group->id }}">
                                <label class="label">Enseignant du groupe {{ $group->name }}
                                    <select name="teacher_id" class="input"><option value="">Aucun</option>@foreach ($teachers as $id => $name)<option value="{{ $id }}" @selected($course?->teacher_id === $id)>{{ $name }}</option>@endforeach</select>
                                </label>
                                <button class="btn btn-line">Affecter</button>
                            </form>
                        @else
                            <p>{{ $group->name }} : {{ $course?->teacher?->name ?? 'sans enseignant' }}</p>
                        @endcan
                    @endforeach
                    @can('curriculum.manage')
                        <details><summary class="flex min-h-11 items-center underline">Modifier la matière</summary>
                            <form method="post" action="{{ route('subjects.update', $subject) }}" class="max-w-xl space-y-3">@csrf @method('put')
                                @include('schooling.programs.subject-fields', ['subject' => $subject])
                                <button class="btn btn-line">Enregistrer</button>
                            </form>
                        </details>
                    @endcan
                </div>
            @endforeach

            @can('curriculum.manage')
                <details class="border-t border-line"><summary class="flex min-h-11 items-center underline">Ajouter une matière</summary>
                    <form method="post" action="{{ route('subjects.store', $unit) }}" class="max-w-xl space-y-3">@csrf
                        @include('schooling.programs.subject-fields', ['subject' => null])
                        <button class="btn btn-main">Ajouter</button>
                    </form>
                </details>
            @endcan
        </section>
    @empty
        <x-empty title="Aucune UE pour ce niveau." class="mb-4" />
    @endforelse

    @if ($groups->isEmpty())
        <p class="hint mb-4">Créez un groupe dans l’année courante pour affecter les enseignants.</p>
    @endif

    @can('curriculum.manage')
        <section class="sheet max-w-xl"><h2>Nouvelle UE</h2>
            <form method="post" action="{{ route('units.store', $level) }}" class="space-y-3">@csrf
                @include('schooling.programs.unit-fields', ['unit' => null])
                <button class="btn btn-main">Ajouter l’UE</button>
            </form>
        </section>
    @endcan
</x-layouts.app>
