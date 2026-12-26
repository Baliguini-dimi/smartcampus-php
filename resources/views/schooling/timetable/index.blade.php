<x-layouts.app title="Emploi du temps">
    @if ($canManage)
        <x-slot:actions><a href="{{ route('timetable.create') }}" class="btn btn-main">Ajouter un créneau ou une salle</a></x-slot:actions>
    @endif

    <form method="get" class="mb-4 flex flex-wrap items-end gap-3 no-print">
        @if ($choices)
            <x-field name="view" label="Voir" :options="$choices" :empty="$canManage ? null : 'Mon emploi du temps'" :value="$view" />
        @endif
        <x-field name="week" label="Semaine du" type="date" :value="$monday->toDateString()" />
        <button class="btn btn-line">Afficher</button>
    </form>
    <p class="mb-6 flex flex-wrap gap-3 no-print">
        <a href="{{ route('timetable.index', ['view' => $view, 'week' => $monday->subWeek()->toDateString()]) }}" class="btn btn-plain">Semaine précédente</a>
        <a href="{{ route('timetable.index', ['view' => $view, 'week' => $monday->addWeek()->toDateString()]) }}" class="btn btn-plain">Semaine suivante</a>
    </p>

    @if ($days->isEmpty())
        <x-empty title="Aucun cours cette semaine." />
    @endif

    @foreach ($days as $date => $classes)
        <section class="sheet mb-4">
            <h2 class="first-letter:uppercase">{{ \Carbon\CarbonImmutable::parse($date)->translatedFormat('l j F') }}</h2>
            <ul>
                @foreach ($classes as $class)
                    <li class="border-b border-line py-3">
                        <p class="font-bold">{{ $class->startsAt }} à {{ $class->endsAt }} : {{ $class->slot->course->subject->name }} ({{ $class->slot->kind }})</p>
                        <p>{{ $class->slot->course->group->name }}, {{ $class->room?->name ?? 'salle à préciser' }}, {{ $class->slot->course->teacher?->name ?? 'enseignant à préciser' }}</p>
                        @if ($class->status !== 'normal')
                            <p><x-status :tone="$class->isCancelled() ? 'bad' : 'warn'">{{ $class->isCancelled() ? 'Cours annulé' : 'Cours déplacé, prévu le '.$class->originalDate->format('d/m/Y') }}</x-status> {{ $class->reason }}</p>
                        @endif
                        @if ($canManage)
                            <details class="no-print"><summary class="flex min-h-11 items-center underline">Signaler un changement</summary>
                                <form method="post" action="{{ route('timetable.change') }}" class="max-w-xl space-y-3">@csrf
                                    <input type="hidden" name="slot_id" value="{{ $class->slot->id }}">
                                    <input type="hidden" name="original_date" value="{{ $class->originalDate->toDateString() }}">
                                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_cancelled" value="1" class="size-5"> Annuler ce cours</label>
                                    <p class="hint">Pour un déplacement, remplissez seulement ce qui change.</p>
                                    <label class="label">Nouveau jour<input type="date" name="new_date" class="input"></label>
                                    <label class="label">Début<input type="time" name="starts_at" class="input"></label>
                                    <label class="label">Fin<input type="time" name="ends_at" class="input"></label>
                                    <label class="label">Salle<select name="room_id" class="input"><option value="">Inchangée</option>@foreach ($rooms as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
                                    <label class="label">Motif<input name="reason" maxlength="255" class="input"></label>
                                    <button class="btn btn-main">Enregistrer le changement</button>
                                </form>
                                <form method="post" action="{{ route('timetable.destroy', $class->slot) }}" data-confirm="Supprimer ce créneau pour toutes les semaines ?">@csrf @method('delete')
                                    <button class="btn btn-plain">Supprimer le créneau</button>
                                </form>
                            </details>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-layouts.app>
