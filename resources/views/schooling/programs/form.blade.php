<x-layouts.app :title="$program->exists ? 'Modifier la filière' : 'Nouvelle filière'" :back="$program->exists ? route('programs.show', $program) : route('programs.index')">
    <x-demo-note route="programs.store" />
    <form method="post" action="{{ $program->exists ? route('programs.update', $program) : route('programs.store') }}" class="sheet max-w-xl space-y-4">
        @csrf
        @if ($program->exists) @method('put') @endif
        <x-field name="name" label="Nom" :value="$program->name" required />
        <x-field name="code" label="Code" :value="$program->code" hint="Court, par exemple INFO." required />
        <x-field name="cycle" label="Cycle" :value="$program->cycle?->value" :options="collect(\App\Enums\Cycle::cases())->mapWithKeys(fn ($cycle) => [$cycle->value => $cycle->label()])" required />
        <x-field name="head_id" label="Responsable de filière" :value="$program->head_id" :options="$heads" empty="Aucun" />
        <x-field name="capacity" label="Capacité" type="number" :value="$program->capacity" min="1" />
        <x-field name="description" label="Présentation" type="textarea" :value="$program->description" />
        <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_open" value="1" @checked($program->is_open) class="size-5"> Ouverte aux préinscriptions</label>
        <button class="btn btn-main">Enregistrer</button>
    </form>
</x-layouts.app>
