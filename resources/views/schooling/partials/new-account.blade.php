@if ($account = session('credentials'))
    <div role="alert" class="sheet mb-6">
        <h2>Identifiants à transmettre maintenant</h2>
        <p>{{ $account['name'] }}</p>
        <p>Adresse : <strong class="break-all">{{ $account['email'] }}</strong></p>
        <p>Mot de passe temporaire : <strong class="break-all">{{ $account['password'] }}</strong></p>
        <p class="hint">Il ne sera plus affiché. Demandez à la personne de le changer à sa première connexion.</p>
    </div>
@endif
