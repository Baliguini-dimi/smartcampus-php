@php($money = \App\Support\Money::format(...))
<x-layouts.app title="Abonnement">
    <x-demo-note route="billing.issue" />
    @if ($isOnline && $isTest)<p class="mb-5 border-l-4 border-amber bg-mist px-4 py-3"><strong>Paiement en mode test.</strong> Aucun argent réel n’est débité.</p>@endif

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sheet">
            <h2>Votre accès</h2>
            <p class="mb-3">
                @if ($school->isExpired())<x-status tone="bad">Lecture seule</x-status>
                @elseif ($school->isInGrace())<x-status tone="warn">Terminé, délai en cours</x-status>
                @elseif ($school->isOnTrial())<x-status tone="info">Essai gratuit</x-status>
                @else<x-status tone="good">Actif</x-status>@endif
            </p>
            @if ($school->subscription_expires_on)
                <p>Dernier jour : <strong>{{ $school->subscription_expires_on->format('d/m/Y') }}</strong>.</p>
                <p class="hint">Après cette date, l’école garde {{ config('billing.grace_days') }} jours pour payer, puis passe en lecture seule. Aucune donnée n’est effacée.</p>
            @else<p>Aucune date de fin n’est fixée.</p>@endif
        </section>

        @if ($open)
            @php($next = $open->nextPosition())
            @php($due = $open->amounts()[$next])
            <section class="sheet">
                <h2>Facture {{ $open->number }}</h2>
                <ol class="mb-4 space-y-2">
                    @foreach ($open->amounts() as $position => $amount)
                        <li class="flex flex-wrap items-center justify-between gap-2 border-b border-line pb-2">
                            <span>{{ $open->instalments === 1 ? 'Paiement unique' : "Tranche $position" }}, {{ $open->months() }} mois</span>
                            <span class="num font-bold">{{ $money($amount) }}</span>
                            <x-status :tone="$position < $next ? 'good' : ($position === $next ? 'warn' : null)">{{ $position < $next ? 'Payée' : ($position === $next ? ($school->isExpired() || ! $school->subscription_expires_on ? 'À payer' : 'À payer avant le '.$school->readOnlyFrom()->format('d/m/Y')) : 'Plus tard') }}</x-status>
                        </li>
                    @endforeach
                </ol>
                @if ($isOnline && $maximum !== null && $due > $maximum)
                    <p>Le paiement en ligne est limité à {{ $money($maximum) }} par opération. {{ $open->instalments === 1 ? 'Annulez cette facture pour choisir 3 tranches, ou contactez' : 'Contactez' }} SmartCampus pour payer par virement.</p>
                @elseif ($isOnline)
                    <form method="post" action="{{ route('billing.pay', $open) }}" class="space-y-4">@csrf
                        @if ($methods)<x-field name="method" label="Moyen de paiement" :options="$methods" empty="Choisir" required />@endif
                        <button class="btn btn-main">Payer {{ $money($due) }}</button>
                    </form>
                    <p class="hint">{{ $isTest ? 'Rien ne sera débité : la page suivante est un essai.' : "Vous payez sur la page sécurisée de $provider. SmartCampus ne voit pas votre code secret." }}</p>
                @else<p>Le paiement en ligne n’est pas encore ouvert. Contactez SmartCampus pour payer par virement ou en espèces.</p>@endif
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('billing.document', $open) }}" class="btn btn-line btn-small">Facture PDF</a>
                    @if ($isOnline && $open->payments->contains('status', \App\Enums\SubscriptionPaymentStatus::Pending))
                        <form method="post" action="{{ route('billing.check', $open) }}">@csrf<button class="btn btn-line btn-small">Vérifier mon paiement</button></form>
                    @endif
                    @if (! $open->paidPositions())
                        <form method="post" action="{{ route('billing.cancel', $open) }}" data-confirm="Annuler cette facture ?">@csrf<button class="btn btn-plain btn-small">Annuler la facture</button></form>
                    @endif
                </div>
            </section>
        @else
            <section class="sheet">
                <h2>Un an de SmartCampus</h2>
                <dl class="mb-4 space-y-2">
                    <div class="flex justify-between gap-4"><dt>Étudiants inscrits cette année</dt><dd class="num font-bold">{{ $quote['students_count'] }}</dd></div>
                    <div class="flex justify-between gap-4"><dt>{{ $quote['billed_students'] }} étudiants à {{ $money($quote['unit_price']) }}@if ($quote['billed_students'] > $quote['students_count']) (minimum)@endif</dt><dd class="num font-bold whitespace-nowrap">{{ $money($quote['subscription_amount']) }}</dd></div>
                    @if ($quote['setup_amount'])<div class="flex justify-between gap-4"><dt>Mise en service, une seule fois</dt><dd class="num font-bold whitespace-nowrap">{{ $money($quote['setup_amount']) }}</dd></div>@endif
                    <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="font-bold">Total</dt><dd class="num text-xl font-bold whitespace-nowrap">{{ $money($quote['total']) }}</dd></div>
                </dl>
                @if ($school->canRenew())
                    <form method="post" action="{{ route('billing.issue') }}" class="space-y-4">@csrf
                        <x-field name="instalments" label="Paiement" :options="[1 => 'En une fois, pour 12 mois', 3 => 'En 3 tranches, 4 mois chacune']" :value="1" required hint="Toutes les fonctions sont comprises. Le montant ne change plus une fois la facture créée." />
                        @if ($isOnline && $maximum !== null && $quote['total'] > $maximum)<p class="hint">En une fois, ce montant dépasse la limite du paiement en ligne ({{ $money($maximum) }}). Choisissez 3 tranches, ou payez par virement.</p>@endif
                        <button class="btn btn-main">Créer la facture</button>
                    </form>
                    @if ($school->isOnTrial())<p class="hint">Payer maintenant ne raccourcit pas l’essai : l’année commence après son dernier jour.</p>@endif
                @elseif ($school->subscription_expires_on)<p>Le renouvellement ouvrira le {{ $school->subscription_expires_on->copy()->subDays(config('billing.renewal_days'))->format('d/m/Y') }}.</p>@endif
            </section>
        @endif
    </div>

    <section class="sheet mt-6">
        <h2>Factures</h2>
        @if ($invoices->isEmpty())<x-empty title="Aucune facture">La première apparaîtra ici.</x-empty>
        @else
            <table class="table table-stack"><caption>Factures de l’abonnement</caption>
                <thead><tr><th>Facture</th><th>Date</th><th class="num">Total</th><th>État</th></tr></thead>
                <tbody>@foreach ($invoices as $invoice)
                    <tr><td><a href="{{ route('billing.document', $invoice) }}" class="inline-flex min-h-11 items-center font-bold">{{ $invoice->number }}</a></td><td data-label="Date">{{ $invoice->issued_on->format('d/m/Y') }}</td><td data-label="Total" class="num">{{ $money($invoice->total) }}</td>
                        <td data-label="État">@include('billing.state')</td></tr>
                @endforeach</tbody>
            </table>
            {{ $invoices->links() }}
        @endif
    </section>
</x-layouts.app>
