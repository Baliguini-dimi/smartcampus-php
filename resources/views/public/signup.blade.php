<x-layouts.guest title="Ouvrir une école">
    @if (session('signup-sent'))
        <div role="status">
            <p class="font-bold">Demande reçue.</p>
            <p class="mt-3">Si l’adresse est correcte, un message vient d’y être envoyé. Ouvrez son lien dans les {{ \App\Models\SchoolSignup::HOURS }} heures pour choisir votre mot de passe.</p>
            <p class="hint mt-3">Rien reçu ? Regardez dans les courriers indésirables, puis recommencez avec la bonne adresse.</p>
        </div>
        @if ($link = session('signup-link'))
            <div class="mt-6 border-2 border-navy p-4"><p class="font-bold">Essai sur cet ordinateur : aucun message n’est envoyé.</p><p class="mt-2"><a href="{{ $link }}" class="btn btn-line">Ouvrir le lien du message</a></p></div>
        @endif
        <p class="mt-6"><a href="{{ route('signup.create') }}" class="inline-flex min-h-11 items-center">Faire une autre demande</a></p>
    @elseif ($isOpen)
        <p class="mb-5">{{ config('billing.trial_days') }} jours d’essai gratuit, sans moyen de paiement.</p>
        <form method="post" action="{{ route('signup.store') }}" class="space-y-5">@csrf
            <x-field name="school_name" label="Nom de l’école" maxlength="255" autocomplete="organization" required />
            <x-field name="city" label="Ville" maxlength="255" autocomplete="address-level2" required />
            <x-field name="director_name" label="Votre nom" maxlength="255" autocomplete="name" required />
            <x-field name="email" label="Votre adresse e-mail" type="email" autocomplete="email" hint="Elle servira à vous connecter." required />
            <x-field name="phone" label="Votre téléphone" type="tel" autocomplete="tel" hint="Pour vérifier que l’école est bien la vôtre." required />
            <div hidden><label>Ne pas remplir <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <button class="btn btn-main w-full">Recevoir le lien</button>
        </form>
        <p class="hint mt-4">Ces informations servent à ouvrir et à vérifier l’école. Une demande non confirmée est effacée après son expiration.</p>
        <p class="mt-4"><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center">J’ai déjà un compte</a></p>
    @else
        <p>{{ config('app.demo') ? 'Cette démonstration est réservée à la visite : aucune vraie école ne peut y être ouverte.' : 'L’ouverture en ligne n’est pas disponible pour le moment.' }}</p>
        <p class="mt-6"><a href="{{ route('login') }}" class="btn btn-main">{{ config('app.demo') ? 'Visiter la démonstration' : 'Se connecter' }}</a></p>
    @endif
</x-layouts.guest>
