<x-layouts.app title="Accès de mes parents" :back="route('dashboard')">
    <p class="mb-6">{{ $student->isAdult() ? 'Vous décidez qui peut suivre vos résultats, vos absences et vos frais.' : 'La scolarité gère cet accès tant que vous n’êtes pas majeur.' }}</p>
    @forelse ($student->guardians as $guardian)
        <div class="sheet mb-4">
            <p class="font-bold">{{ $guardian->user->name }}</p>
            <p><x-status :tone="$guardian->granted_at ? 'good' : 'warn'">{{ $guardian->granted_at ? 'Accès ouvert' : 'Accès fermé' }}</x-status></p>
            @if ($student->isAdult())
                <form method="post" action="{{ route('guardians.toggle', $guardian) }}">@csrf @method('put')
                    <input type="hidden" name="granted" value="{{ $guardian->granted_at ? 0 : 1 }}">
                    <button class="btn btn-line">{{ $guardian->granted_at ? 'Fermer l’accès' : 'Ouvrir l’accès' }}</button>
                </form>
            @endif
        </div>
    @empty
        <x-empty title="Aucun parent n’est rattaché à votre dossier." />
    @endforelse
</x-layouts.app>
