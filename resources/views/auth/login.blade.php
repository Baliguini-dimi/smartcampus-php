<x-layouts.guest title="Se connecter">
    @if ($demoRoles)
        <p>L’école, les personnes et les notes sont fictives. Choisissez un métier pour visiter, sans mot de passe.</p>
        <div class="mt-5 grid gap-2">
            @foreach ($demoRoles as $role)
                <form method="post" action="{{ route('demo.login', $role->value) }}">@csrf<button class="btn btn-line w-full">{{ $role->label() }}</button></form>
            @endforeach
        </div>
        <p class="hint mt-5">Une démonstration ne convient pas à une vraie école : tout y est effacé régulièrement.</p>
    @else
        <form method="post" action="{{ route('login') }}" class="space-y-5">@csrf
            <x-field name="email" label="Adresse e-mail" type="email" autocomplete="username" required autofocus />
            <x-field name="password" label="Mot de passe" type="password" autocomplete="current-password" required />
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="remember" class="size-5 accent-navy">Rester connecté sur cet appareil</label>
            <button class="btn btn-main w-full">Se connecter</button>
        </form>
        <a href="{{ route('password.request') }}" class="mt-4 inline-flex min-h-11 items-center">Mot de passe oublié</a>
        <p class="hint">Pas de compte ? La scolarité de votre école le crée pour vous.</p>
    @endif
</x-layouts.guest>
