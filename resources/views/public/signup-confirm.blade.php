@if ($signup)
<x-layouts.guest title="Choisir votre mot de passe">
    <p class="mb-5">École : <strong>{{ $signup->school_name }}</strong>, {{ $signup->city }}</p>
    <form method="post" action="{{ route('signup.open', $token) }}" class="space-y-5">@csrf
        <x-field name="email" label="Adresse e-mail" type="email" :value="$signup->email" autocomplete="username" readonly required />
        <x-field name="password" label="Mot de passe" type="password" autocomplete="new-password" hint="Au moins 10 caractères, avec des lettres et des chiffres." required />
        <x-field name="password_confirmation" label="Répéter le mot de passe" type="password" autocomplete="new-password" required />
        <button class="btn btn-main w-full">Ouvrir mon école</button>
    </form>
    <p class="hint mt-4">Ensuite, une application de codes protégera votre compte de direction. Gardez votre téléphone près de vous.</p>
</x-layouts.guest>
@else
<x-layouts.guest title="Lien inutilisable">
    <p>Ce lien a déjà servi, ou il a expiré.</p>
    <p class="mt-6 flex flex-wrap gap-3"><a href="{{ route('login') }}" class="btn btn-main">Se connecter</a><a href="{{ route('signup.create') }}" class="btn btn-line">Refaire une demande</a></p>
</x-layouts.guest>
@endif
