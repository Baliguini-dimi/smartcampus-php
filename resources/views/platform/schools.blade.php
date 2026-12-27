<x-layouts.app title="Écoles">
    <div class="sheet">
        <table class="table table-stack"><caption>Écoles de la plateforme</caption>
            <thead><tr><th>École</th><th>Ville</th><th class="num">Comptes</th><th>Abonnement</th><th>État</th></tr></thead>
            <tbody>
                @forelse ($schools as $row)
                    <tr><td><a href="{{ route('platform.schools.show', $row) }}" class="font-bold">{{ $row->name }}</a></td><td data-label="Ville">{{ $row->city ?? 'Non renseignée' }}</td><td data-label="Comptes" class="num">{{ $row->users_count }}</td>
                        <td data-label="Abonnement">{{ $row->subscription_expires_on?->format('d/m/Y') ?? 'Sans fin' }}</td>
                        <td data-label="État">@if (! $row->is_active)<x-status tone="bad">Fermée</x-status>@elseif ($row->isOnTrial())<x-status tone="info">Essai</x-status>@elseif ($row->isInGrace())<x-status tone="warn">Délai en cours</x-status>@elseif ($row->isExpired())<x-status tone="warn">Abonnement terminé</x-status>@else<x-status tone="good">Ouverte</x-status>@endif @unless ($row->is_verified)<x-status tone="warn">À vérifier</x-status>@endunless</td></tr>
                @empty<tr><td>Aucune école.</td></tr>@endforelse
            </tbody>
        </table>
        {{ $schools->links() }}
    </div>
    @if ($canManage)
        <details class="sheet mt-6" @if ($errors->any()) open @endif><summary class="min-h-11 font-bold">Ouvrir une école</summary>
            <form method="post" action="{{ route('platform.schools.store') }}" class="mt-4 grid gap-4 md:grid-cols-2">@csrf
                <x-field name="name" label="Nom complet" required /><x-field name="short_name" label="Nom court" maxlength="30" required />
                <x-field name="city" label="Ville" /><x-field name="subscription_expires_on" label="Fin de l’abonnement" type="date" :hint="'Vide : essai gratuit de '.config('billing.trial_days').' jours.'" />
                <x-field name="director_name" label="Nom de la direction" required /><x-field name="director_email" label="E-mail de la direction" type="email" required />
                <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="is_pilot" value="1" class="size-5 accent-navy" @checked(old('is_pilot'))>École pilote, tarif réduit la première année</label>
                <div class="md:col-span-2"><button class="btn btn-main">Ouvrir l’école</button></div>
            </form>
        </details>
    @endif
</x-layouts.app>
