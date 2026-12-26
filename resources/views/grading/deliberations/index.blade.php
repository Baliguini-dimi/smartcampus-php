<x-layouts.app title="Délibérations">
    <form method="get" class="mb-6 grid items-end gap-3 md:grid-cols-[1fr_1fr_1fr_auto]">
        <x-field name="year" label="Année" :options="$years" :value="$yearId" />
        <x-field name="program" label="Filière" :options="$programs" empty="Toutes" :value="$filters['program'] ?? null" />
        <x-field name="state" label="État" :options="['open' => 'À délibérer', 'closed' => 'Première session close']" empty="Tous" :value="$filters['state'] ?? null" />
        <button class="btn btn-line">Filtrer</button>
    </form>

    @forelse ($groups as $group)
        <section class="sheet mb-5">
            <h2>{{ $group->level->program->name }}, {{ $group->name }}</h2>
            <ul>
                @foreach ($group->academicYear->semesters->sortBy('number') as $semester)
                    @foreach ($group->level->program->cycle === \App\Enums\Cycle::Bts ? [1] : [1, 2] as $session)
                        @continue($session === 2 && ! $closed->has("{$group->id}-{$semester->id}-1"))
                        <li class="border-b border-line">
                            <a href="{{ route('deliberations.show', [$group, $semester, 'session' => $session]) }}" class="flex min-h-12 flex-wrap items-center justify-between gap-2 py-2">
                                <span>Semestre {{ $semester->number }}, session {{ $session }}</span>
                                @if ($closed->has("{$group->id}-{$semester->id}-$session"))<x-status tone="good">Close</x-status>@elseif ($semester->closed_at || $group->academicYear->closed_at)<x-status>Non tenue</x-status>@else<x-status>Ouverte</x-status>@endif
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </section>
    @empty
        <x-empty title="Aucun groupe"><p>Aucun groupe ne correspond à ces filtres.</p></x-empty>
    @endforelse
    {{ $groups->links() }}
</x-layouts.app>
