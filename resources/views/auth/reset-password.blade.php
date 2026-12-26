<x-layouts.guest title="Nouveau mot de passe">
    <form method="post" action="{{ route('password.store') }}" class="space-y-5">@csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-field name="email" label="Adresse e-mail" type="email" :value="$request->email" autocomplete="username" required />
        <x-field name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" hint="Au moins 10 caractères, avec des lettres et des chiffres." required />
        <x-field name="password_confirmation" label="Répéter le mot de passe" type="password" autocomplete="new-password" required />
        <button class="btn btn-main w-full">Changer le mot de passe</button>
    </form>
</x-layouts.guest>
