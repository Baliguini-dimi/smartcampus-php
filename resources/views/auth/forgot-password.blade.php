<x-layouts.guest title="Mot de passe oublié">
    <p class="mb-5">Indiquez l’adresse de votre compte pour recevoir un lien de changement.</p>
    <form method="post" action="{{ route('password.email') }}" class="space-y-5">@csrf
        <x-field name="email" label="Adresse e-mail" type="email" autocomplete="username" required />
        <button class="btn btn-main w-full">Recevoir le lien</button>
    </form>
    <a href="{{ route('login') }}" class="mt-4 inline-flex min-h-11 items-center">Retour à la connexion</a>
</x-layouts.guest>
