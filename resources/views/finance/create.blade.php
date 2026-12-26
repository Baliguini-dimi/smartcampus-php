<x-layouts.app title="Encaisser" :back="route('payments.index')">
    @include('finance.partials.summary')

    @if ($situation['balance'] > 0)
        <section class="sheet mb-5">
            <h2>Nouveau paiement</h2>
            @unless ($session)
                <p class="mb-4 border-l-4 border-warn bg-mist px-4 py-3">
                    Votre caisse est fermée : les espèces sont refusées. <a href="{{ route('cash.index') }}" class="font-bold">Ouvrir la caisse</a>
                </p>
            @endunless
            <form method="post" action="{{ route('payments.store') }}" class="space-y-4" data-confirm="Enregistrer ce paiement ? Un reçu ne peut pas être supprimé.">
                @csrf
                <input type="hidden" name="enrolment_id" value="{{ $enrolment->id }}">
                <input type="hidden" name="submission_token" value="{{ $token }}">
                <x-field name="amount" label="Montant en F CFA" :value="$situation['next']" inputmode="numeric" autocomplete="off" required
                         hint="Proposé : la prochaine échéance. Au plus {{ \App\Support\Money::format($situation['balance']) }}." />
                <x-field name="method" label="Moyen de paiement" :options="$methods" empty="Choisir" required />
                <x-field name="reference" label="Référence de la transaction" maxlength="80" autocomplete="off" note="obligatoire, sauf en espèces"
                         hint="Le numéro de la transaction ou du virement." />
                <button class="btn btn-main w-full md:w-auto">Enregistrer le paiement</button>
            </form>
        </section>
    @else
        <p class="mb-5 border-l-4 border-good bg-mist px-4 py-3">Il ne reste rien à payer pour cette inscription.</p>
    @endif

    @include('finance.partials.history')
</x-layouts.app>
