<x-layouts.guest title="Protéger votre compte">
    <p>Votre rôle demande un code en plus du mot de passe. Installez une application de codes, puis scannez cette image.</p>
    <img src="{{ $qrCode }}" alt="Code QR à scanner avec l’application de codes" width="220" height="220" class="my-5">
    <p class="hint">Sans appareil photo, saisissez ce code : <strong class="break-all">{{ trim(chunk_split($secret, 4, ' ')) }}</strong></p>
    <form method="post" action="{{ route('two-factor.confirm') }}" class="mt-5 space-y-5">@csrf
        <x-field name="code" label="Code à 6 chiffres" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required />
        <button class="btn btn-main w-full">Activer</button>
    </form>
</x-layouts.guest>
