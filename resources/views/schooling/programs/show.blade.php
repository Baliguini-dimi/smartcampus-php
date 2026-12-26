<x-layouts.app :title="$program->name" :back="route('programs.index')">
    @can('curriculum.manage')
        <x-demo-note route="levels.store" />
        <x-slot:actions><a href="{{ route('programs.edit', $program) }}" class="btn btn-line">Modifier la filière</a></x-slot:actions>
    @endcan

    <p class="mb-6">{{ $program->cycle->label() }}, code {{ $program->code }}. Responsable : {{ $program->head?->name ?? 'aucun' }}.</p>

    @forelse ($program->levels as $level)
        <section class="sheet mb-4">
            <h2><a href="{{ route('levels.show', $level) }}">{{ $level->name }}</a></h2>
            <p>Frais annuels : {{ \App\Support\Money::format($level->annual_fee) }}. Affecté : {{ \App\Support\Money::format($level->assigned_fee) }}. {{ $level->instalments }} tranche(s).</p>
            <a href="{{ route('levels.show', $level) }}" class="btn btn-line mt-3">UE, matières et enseignants</a>
            @can('curriculum.manage')
                <details class="mt-2"><summary class="flex min-h-11 items-center underline">Modifier le niveau</summary>
                    <form method="post" action="{{ route('levels.update', $level) }}" class="max-w-xl space-y-3">@csrf @method('put')
                        @include('schooling.programs.level-fields', ['level' => $level])
                        <button class="btn btn-line">Enregistrer</button>
                    </form>
                </details>
            @endcan
        </section>
    @empty
        <x-empty title="Aucun niveau pour cette filière." class="mb-4" />
    @endforelse

    @can('curriculum.manage')
        <section class="sheet max-w-xl"><h2>Nouveau niveau</h2>
            <form method="post" action="{{ route('levels.store', $program) }}" class="space-y-3">@csrf
                @include('schooling.programs.level-fields', ['level' => null])
                <button class="btn btn-main">Ajouter le niveau</button>
            </form>
        </section>
    @endcan
</x-layouts.app>
