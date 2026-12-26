<x-layouts.app title="Créneaux et salles" :back="route('timetable.index')">
    <x-demo-note route="timetable.store" />
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sheet"><h2>Nouveau créneau</h2>
            @if ($courses->isEmpty())
                <x-empty title="Aucun cours dans l’année courante.">Affectez d’abord les matières aux groupes dans les formations.</x-empty>
            @else
                <form method="post" action="{{ route('timetable.store') }}" class="space-y-4">@csrf
                    <x-field name="course_id" label="Cours" :options="$courses" empty="Choisir" required />
                    <x-field name="room_id" label="Salle" :options="$rooms->pluck('name', 'id')" empty="Sans salle" />
                    <x-field name="weekday" label="Jour" :options="[1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche']" required />
                    <x-field name="starts_at" label="Début" type="time" required />
                    <x-field name="ends_at" label="Fin" type="time" required />
                    <x-field name="kind" label="Type" :options="['CM' => 'Cours magistral', 'TD' => 'Travaux dirigés', 'TP' => 'Travaux pratiques']" required />
                    <button class="btn btn-main">Ajouter le créneau</button>
                </form>
            @endif
        </section>
        <section class="sheet"><h2>Salles</h2>
            <ul class="mb-4">
                @foreach ($rooms as $room)
                    <li class="border-b border-line py-2">{{ $room->name }} : {{ $room->capacity }} places</li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('rooms.store') }}" class="space-y-4">@csrf
                <x-field name="name" label="Nom de la salle" required />
                <x-field name="capacity" label="Places" type="number" :value="40" min="1" required />
                <button class="btn btn-line">Ajouter la salle</button>
            </form>
        </section>
    </div>
</x-layouts.app>
