<x-layouts.app title="Publier une annonce" :back="route('announcements.index')">
    <x-demo-note route="announcements.store" />
    <form method="post" action="{{ route('announcements.store') }}" class="sheet max-w-xl space-y-4">@csrf
        <x-field name="title" label="Titre" maxlength="150" required />
        <x-field name="body" label="Message" type="textarea" required />
        <x-field name="audience" label="Destinataires" :options="$audiences" required />
        <x-field name="program_id" label="Seulement une filière" :options="$programs" :empty="$seesAll ? 'Toutes' : 'Choisir'" />
        <x-field name="student_group_id" label="Ou seulement un groupe" :options="$groups" empty="Aucun" />
        <x-field name="expires_on" label="Retirer après le" type="date" />
        <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_urgent" value="1" class="size-5" @checked(old('is_urgent'))> Urgent</label>
        @if ($seesAll)
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_public" value="1" class="size-5" @checked(old('is_public'))> Afficher aussi sur le site public</label>
        @endif
        <button class="btn btn-main">Publier</button>
    </form>
</x-layouts.app>
