<x-layouts.app title="Mon profil">
    <x-demo-note route="password.update" />
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sheet"><h2>Identité</h2>
            <form method="post" action="{{ route('profile.update') }}" class="space-y-4">@csrf @method('put')
                <x-field name="name" label="Nom complet" :value="$user->name" autocomplete="name" required />
                <x-field name="phone" label="Téléphone" type="tel" :value="$user->phone" autocomplete="tel" />
                <p><strong>Adresse e-mail :</strong> {{ $user->email }}<br><span class="hint">Pour la changer, demandez à votre école.</span></p>
                <button class="btn btn-main">Enregistrer</button>
            </form>
        </section>
        <section class="sheet"><h2>Mot de passe</h2>
            <form method="post" action="{{ route('password.update') }}" class="space-y-4">@csrf @method('put')
                <x-field bag="updatePassword" name="current_password" label="Mot de passe actuel" type="password" autocomplete="current-password" required />
                <x-field bag="updatePassword" name="password" label="Nouveau mot de passe" type="password" autocomplete="new-password" hint="Au moins 10 caractères, avec des lettres et des chiffres." required />
                <x-field bag="updatePassword" name="password_confirmation" label="Répéter le nouveau mot de passe" type="password" autocomplete="new-password" required />
                <button class="btn btn-main">Changer le mot de passe</button>
            </form>
        </section>
        <section class="sheet"><h2>Double authentification</h2>
            @if ($user->two_factor_confirmed_at)
                <p><x-status tone="good">Activée</x-status></p>
                @unless ($user->role->requiresTwoFactor())
                    <form method="post" action="{{ route('two-factor.destroy') }}" class="mt-4 space-y-4">@csrf @method('delete')
                        <x-field bag="twoFactor" name="current_password" label="Mot de passe actuel" type="password" autocomplete="current-password" required />
                        <button class="btn btn-line">Retirer</button>
                    </form>
                @endunless
            @else
                <p class="mb-4">Un code sur votre téléphone, en plus du mot de passe. Conseillé pour la comptabilité et les enseignants.</p>
                <a href="{{ route('two-factor.setup') }}" class="btn btn-line">Activer</a>
            @endif
        </section>
    </div>
</x-layouts.app>
