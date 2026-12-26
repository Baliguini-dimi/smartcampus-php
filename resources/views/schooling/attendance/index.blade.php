<x-layouts.app title="Appel">
    <form method="get" class="mb-6 flex flex-wrap items-end gap-3">
        <x-field name="date" label="Jour" type="date" :value="$date->toDateString()" required />
        <button class="btn btn-line">Afficher</button>
    </form>

    @if ($date->isFuture())
        <x-empty title="L’appel ne se fait pas à l’avance." />
    @else
        <section class="sheet mb-6"><h2>Mes cours du {{ $date->format('d/m/Y') }}</h2>
            @forelse ($classes as $class)
                @php($done = $called->has($class->slot->course_id.'-'.$class->startsAt))
                <a href="{{ route('attendance.show', ['course' => $class->slot->course_id, 'date' => $date->toDateString(), 'starts_at' => $class->startsAt, 'ends_at' => $class->endsAt]) }}"
                   class="flex min-h-14 flex-wrap items-center justify-between gap-2 border-b border-line">
                    <span class="font-bold">{{ $class->startsAt }} : {{ $class->slot->course->subject->name }}, {{ $class->slot->course->group->name }}</span>
                    <x-status :tone="$done ? 'good' : 'warn'">{{ $done ? 'Appel fait, à corriger ici' : 'Appel à faire' }}</x-status>
                </a>
            @empty
                <x-empty title="Aucun cours prévu ce jour." />
            @endforelse
        </section>

        @if ($courses->isNotEmpty())
            <details class="sheet max-w-xl"><summary class="flex min-h-11 items-center underline">Faire l’appel d’une séance hors emploi du temps</summary>
                <form method="get" x-data="{ course: '' }" :action="course ? '{{ url('espace/appel') }}/' + course : '#'" class="mt-3 space-y-4">
                    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                    <label class="label">Cours<select x-model="course" required class="input"><option value="">Choisir</option>@foreach ($courses as $id => $label)<option value="{{ $id }}">{{ $label }}</option>@endforeach</select></label>
                    <x-field name="starts_at" label="Début" type="time" required />
                    <x-field name="ends_at" label="Fin" type="time" required />
                    <button class="btn btn-line">Ouvrir la liste</button>
                </form>
            </details>
        @endif
    @endif
</x-layouts.app>
