<x-layouts.app :title="$member ? 'Modifier un compte' : 'Nouveau compte'" :back="route('team.index')">
    <x-demo-note route="team.store" />
    <form method="post" action="{{ $member ? route('team.update', $member->id) : route('team.store') }}" class="sheet max-w-xl space-y-4">
        @csrf
        @if ($member) @method('put') @endif
        <x-field name="name" label="Nom complet" :value="$member?->name" required />
        <x-field name="email" label="Adresse e-mail" type="email" :value="$member?->email" required />
        <x-field name="phone" label="Téléphone" type="tel" :value="$member?->phone" />
        <x-field name="role" label="Rôle" :options="$roles" :value="$member?->role->value" empty="Choisir" required />
        @unless ($member)<p class="hint">Un mot de passe temporaire sera affiché une seule fois.</p>@endunless
        <button class="btn btn-main">Enregistrer</button>
    </form>
</x-layouts.app>
