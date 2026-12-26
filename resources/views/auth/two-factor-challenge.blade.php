<x-layouts.guest title="Entrez votre code">
    <p class="mb-5">Ouvrez votre application de codes. Sans téléphone, utilisez un code de secours.</p>
    <form method="post" action="{{ route('two-factor.verify') }}" class="space-y-5">@csrf
        <x-field name="code" label="Code" autocomplete="one-time-code" maxlength="20" required autofocus />
        <button class="btn btn-main w-full">Continuer</button>
    </form>
    <form method="post" action="{{ route('logout') }}" class="mt-3" data-logout>@csrf<button class="btn btn-plain">Changer de compte</button></form>
</x-layouts.guest>
