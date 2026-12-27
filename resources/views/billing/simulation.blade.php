<x-layouts.app title="Simulation de paiement" :back="route('billing.index')">
    <section class="sheet max-w-xl">
        <p class="mb-5 border-l-4 border-amber bg-mist px-4 py-3"><strong>Aucun argent réel.</strong> Cette page remplace celle du prestataire de paiement. Elle ne demande ni numéro ni code.</p>
        <dl class="mb-6 space-y-2">
            <div class="flex justify-between gap-4"><dt>Facture</dt><dd class="font-bold">{{ $payment->invoice->number }}</dd></div>
            <div class="flex justify-between gap-4 border-t border-line pt-2"><dt class="font-bold">À payer</dt><dd class="num text-xl font-bold whitespace-nowrap">{{ \App\Support\Money::format($payment->amount) }}</dd></div>
        </dl>
        <h2 class="mb-4">Que se passe-t-il ?</h2>
        <form method="post" action="{{ route('billing.simulate', $payment) }}" class="flex flex-col items-start gap-3">@csrf
            <button class="btn btn-main" name="outcome" value="paid">Paiement réussi</button>
            <button class="btn btn-line" name="outcome" value="refused">Paiement refusé</button>
            <button class="btn btn-line" name="outcome" value="wrong_amount">Mauvais montant reçu</button>
        </form>
    </section>
</x-layouts.app>
