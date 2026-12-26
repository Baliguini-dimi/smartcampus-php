<x-layouts.app :title="auth()->user()->can('finance.collect') ? 'Encaisser' : 'Paiements'">
    <form method="get" action="{{ route('payments.index') }}" role="search" class="mb-5 flex items-end gap-2">
        <div class="min-w-0 flex-1">
            <label for="q" class="label">Nom, prénoms ou matricule</label>
            <input id="q" type="search" name="q" value="{{ $term }}" maxlength="100" class="input">
        </div>
        <button class="btn btn-main">Chercher</button>
    </form>

    @if ($term !== '')
        <section class="sheet mb-5">
            <h2>Étudiants trouvés</h2>
            @forelse ($results as $enrolment)
                <a class="flex min-h-11 flex-wrap items-center justify-between gap-x-4 border-b border-line py-2 no-underline"
                   href="{{ auth()->user()->can('finance.collect') ? route('payments.create', ['enrolment' => $enrolment->id]) : route('payments.account', $enrolment) }}">
                    <span><span class="font-bold">{{ $enrolment->student->fullName() }}</span><br>
                        <span class="text-sm text-ink">{{ $enrolment->student->matricule }} · {{ $enrolment->level->program->code }}, {{ $enrolment->level->name }} · {{ $enrolment->academicYear->label }}</span></span>
                    <span class="num text-ink">Reste {{ \App\Support\Money::format(max(0, (int) $enrolment->remaining_amount)) }}</span>
                </a>
            @empty
                <x-empty title="Aucun étudiant trouvé">Vérifiez l’orthographe ou essayez le matricule.</x-empty>
            @endforelse
            @if ($results->count() === \App\Services\Finance\StudentAccount::SEARCH_LIMIT)
                <p class="hint">Seuls les premiers résultats sont affichés. Précisez la recherche.</p>
            @endif
        </section>
    @endif

    @if ($pending->isNotEmpty())
        <section class="sheet mb-5">
            <h2>Annulations en attente ({{ $pending->count() }})</h2>
            @foreach ($pending as $payment)
                <a class="flex min-h-11 flex-wrap items-center justify-between gap-x-4 border-b border-line py-2" href="{{ route('payments.show', $payment) }}">
                    <span>{{ $payment->receipt_number }} · {{ $payment->enrolment->student->fullName() }}</span>
                    <span class="num">{{ \App\Support\Money::format($payment->amount) }}</span>
                </a>
            @endforeach
        </section>
    @endif

    <section class="sheet mb-5">
        <h2>Derniers encaissements</h2>
        @if ($payments->isEmpty())
            <x-empty title="Aucun encaissement">Cherchez un étudiant pour enregistrer un premier paiement.</x-empty>
        @else
            <table class="table table-stack">
                <caption>Derniers encaissements</caption>
                <thead><tr><th>Reçu</th><th>Étudiant</th><th>Date</th><th>Moyen</th><th class="num">Montant</th><th>État</th></tr></thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td><a class="inline-flex min-h-11 items-center" href="{{ route('payments.show', $payment) }}">{{ $payment->receipt_number }}</a></td>
                            <td data-label="Étudiant">{{ $payment->enrolment->student->fullName() }}</td>
                            <td data-label="Date">{{ $payment->paid_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Moyen">{{ $payment->method->label() }}</td>
                            <td data-label="Montant" class="num">{{ \App\Support\Money::format($payment->amount) }}</td>
                            <td data-label="État">@include('finance.partials.state')</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('finance.partials.pager', ['rows' => $payments])
        @endif
    </section>

    <section class="sheet">
        <h2>Export pour le tableur</h2>
        <form method="get" action="{{ route('payments.export') }}" class="grid items-end gap-3 md:grid-cols-[1fr_1fr_auto]">
            <x-field name="from" label="Du" type="date" :value="today()->startOfMonth()->toDateString()" required />
            <x-field name="to" label="Au" type="date" :value="today()->toDateString()" required />
            <button class="btn btn-line">Télécharger le CSV</button>
        </form>
    </section>
</x-layouts.app>
