<x-layouts.app title="Délibérations">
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
                                @if ($closed->has("{$group->id}-{$semester->id}-$session"))<x-status tone="good">Close</x-status>@else<x-status>Ouverte</x-status>@endif
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </section>
    @empty
        <x-empty title="Aucun groupe"><p>Aucun groupe pour l’année en cours.</p></x-empty>
    @endforelse
    {{ $groups->links() }}
</x-layouts.app>
