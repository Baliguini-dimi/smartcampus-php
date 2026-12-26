<x-layouts.app :title="'Année '.$year->label" :back="route('years.index')">
    <x-demo-note route="groups.store" />
    @unless ($year->closed_at)
        <x-slot:actions>
            @unless ($year->is_current)
                <form method="post" action="{{ route('years.current', $year) }}" data-confirm="Faire de {{ $year->label }} l’année courante ?">@csrf<button class="btn btn-line">Définir comme courante</button></form>
            @endunless
            <form method="post" action="{{ route('years.close', $year) }}" data-confirm="Clôturer {{ $year->label }} ? Plus rien ne pourra y être modifié, et la clôture ne s’annule pas.">@csrf<button class="btn btn-line">Clôturer l’année</button></form>
        </x-slot:actions>
    @endunless

    @if ($year->closed_at)
        <p class="mb-6"><x-status>Clôturée le {{ $year->closed_at->format('d/m/Y') }}</x-status></p>
    @endif

    <section class="sheet mb-6"><h2>Semestres</h2>
        @foreach ($year->semesters as $semester)
            @if ($semester->closed_at)
                <p>Semestre {{ $semester->number }} : {{ $semester->starts_on->format('d/m/Y') }} au {{ $semester->ends_on->format('d/m/Y') }} (clôturé)</p>
            @else
                <form method="post" action="{{ route('semesters.update', $semester) }}" class="mb-4 flex flex-wrap items-end gap-3">@csrf @method('put')
                    <p class="w-full font-bold">Semestre {{ $semester->number }}</p>
                    <label class="label">Début<input type="date" name="starts_on" value="{{ $semester->starts_on->toDateString() }}" required class="input"></label>
                    <label class="label">Fin<input type="date" name="ends_on" value="{{ $semester->ends_on->toDateString() }}" required class="input"></label>
                    <button class="btn btn-line">Enregistrer</button>
                </form>
            @endif
        @endforeach
    </section>

    <section class="sheet"><h2>Groupes</h2>
        @forelse ($year->groups->sortBy('name') as $group)
            <div class="border-b border-line py-3">
                <p class="font-bold">{{ $group->name }} : {{ $group->level->program->name }}, {{ $group->level->name }} ({{ $group->capacity }} places)</p>
                @unless ($year->closed_at)
                    <details><summary class="flex min-h-11 items-center underline">Modifier</summary>
                        <form method="post" action="{{ route('groups.update', $group) }}" class="flex flex-wrap items-end gap-3">@csrf @method('put')
                            <label class="label">Nom<input name="name" value="{{ $group->name }}" required maxlength="60" class="input"></label>
                            <label class="label">Places<input type="number" name="capacity" value="{{ $group->capacity }}" min="1" required class="input"></label>
                            <button class="btn btn-line">Enregistrer</button>
                        </form>
                    </details>
                @endunless
            </div>
        @empty
            <x-empty title="Aucun groupe dans cette année." />
        @endforelse

        @if (! $year->closed_at && $levels->isNotEmpty())
            <form method="post" action="{{ route('groups.store', $year) }}" class="mt-6 max-w-xl space-y-4">@csrf
                <h3 class="text-lg">Nouveau groupe</h3>
                <x-field name="level_id" label="Niveau" :options="$levels" empty="Choisir" required />
                <x-field name="name" label="Nom du groupe" hint="Par exemple L1 A." required />
                <x-field name="capacity" label="Places" type="number" :value="50" min="1" required />
                <button class="btn btn-main">Créer le groupe</button>
            </form>
        @endif
    </section>
</x-layouts.app>
