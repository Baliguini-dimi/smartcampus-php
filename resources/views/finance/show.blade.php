<x-layouts.app :title="'Reçu '.$payment->receipt_number" :back="route('payments.index')">
    <x-slot:actions>
        <a class="btn btn-main" href="{{ route('payments.receipt', $payment) }}">Ouvrir le reçu PDF</a>
        @can('finance.collect')
            <a class="btn btn-line" href="{{ route('payments.create', ['enrolment' => $payment->enrolment_id]) }}">Situation de l’étudiant</a>
        @else
            <a class="btn btn-line" href="{{ route('payments.account', $payment->enrolment_id) }}">Situation de l’étudiant</a>
        @endcan
    </x-slot:actions>

    <section class="sheet mb-5">
        <p class="mb-3">@include('finance.partials.state')</p>
        <p class="num mb-4 font-title text-3xl text-navy">{{ \App\Support\Money::format($payment->amount) }}</p>
        <dl class="grid gap-3 md:grid-cols-2">
            <div><dt class="text-sm">Étudiant</dt><dd class="font-bold">{{ $payment->enrolment->student->fullName() }} ({{ $payment->enrolment->student->matricule }})</dd></div>
            <div><dt class="text-sm">Formation</dt><dd class="font-bold">{{ $payment->enrolment->level->program->name }}, {{ $payment->enrolment->level->name }}</dd></div>
            <div><dt class="text-sm">Date</dt><dd class="font-bold">{{ $payment->paid_at->format('d/m/Y à H:i') }}</dd></div>
            <div><dt class="text-sm">Moyen</dt><dd class="font-bold">{{ $payment->method->label() }}</dd></div>
            @if ($payment->reference)<div><dt class="text-sm">Référence</dt><dd class="font-bold break-all">{{ $payment->reference }}</dd></div>@endif
            <div><dt class="text-sm">Encaissé par</dt><dd class="font-bold">{{ $payment->receiver->name }}</dd></div>
        </dl>
    </section>

    @if ($payment->cancelled_at)
        <section class="sheet">
            <h2>Annulation</h2>
            <p>Annulé le {{ $payment->cancelled_at->format('d/m/Y à H:i') }}@if ($canceller) par {{ $canceller->name }}@endif.</p>
            <p>Demandé par {{ $payment->requester?->name }}. Motif : {{ $payment->cancel_reason }}</p>
        </section>
    @elseif ($payment->cancel_requested_at)
        <section class="sheet">
            <h2>Annulation demandée</h2>
            <p>Par {{ $payment->requester->name }}, le {{ $payment->cancel_requested_at->format('d/m/Y à H:i') }}.</p>
            <p class="mb-4">Motif : {{ $payment->cancel_reason }}</p>
            @if (auth()->user()->can('finance.approve') && auth()->id() !== $payment->cancel_requested_by)
                <div class="flex flex-wrap gap-3">
                    <form method="post" action="{{ route('payments.confirm', $payment) }}" data-confirm="Annuler ce reçu ? Cette décision est définitive.">
                        @csrf<input type="hidden" name="decision" value="confirm"><button class="btn btn-main">Confirmer l’annulation</button>
                    </form>
                    <form method="post" action="{{ route('payments.confirm', $payment) }}">
                        @csrf<input type="hidden" name="decision" value="refuse"><button class="btn btn-line">Refuser</button>
                    </form>
                </div>
            @else
                <p>La direction doit confirmer ou refuser.</p>
            @endif
        </section>
    @elsecan('finance.collect')
        <section class="sheet">
            <h2>Demander l’annulation</h2>
            <form method="post" action="{{ route('payments.cancel', $payment) }}" class="space-y-4" data-confirm="Envoyer la demande d’annulation ?">
                @csrf
                <x-field name="reason" label="Motif" type="textarea" maxlength="200" required hint="La direction le lira avant de décider." />
                <button class="btn btn-line">Envoyer la demande</button>
            </form>
        </section>
    @endif
</x-layouts.app>
