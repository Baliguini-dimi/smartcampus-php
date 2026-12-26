<x-layouts.app title="Nouveau message" :back="route('threads.index')">
    <x-demo-note route="threads.store" />
    @if ($recipients->isEmpty())
        <x-empty title="Aucun destinataire disponible pour le moment." />
    @else
        <form method="post" action="{{ route('threads.store') }}" class="sheet max-w-xl space-y-4">@csrf
            <x-field name="recipient_id" label="Destinataire" :options="$recipients" empty="Choisir" required />
            <x-field name="subject" label="Objet" maxlength="150" required />
            <x-field name="body" label="Message" type="textarea" required />
            <button class="btn btn-main">Envoyer</button>
        </form>
    @endif
</x-layouts.app>
