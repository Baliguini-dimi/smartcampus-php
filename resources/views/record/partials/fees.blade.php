@forelse ($enrolments as $enrolment)
    <section class="sheet mb-5">
        <h2>Année {{ $enrolment->academicYear->label }}</h2>
        <p class="mb-3">Total : <strong class="num">{{ \App\Support\Money::format($enrolment->due()) }}</strong><br>
            Payé : <strong class="num">{{ \App\Support\Money::format($enrolment->paid()) }}</strong><br>
            Reste : <strong class="num">{{ \App\Support\Money::format($enrolment->balance()) }}</strong></p>
        <table class="table table-stack">
            <thead><tr><th>Échéance</th><th>Date limite</th><th class="num">Montant</th></tr></thead>
            <tbody>
                @foreach ($enrolment->instalments->sortBy('due_on') as $instalment)
                    <tr><td>{{ $instalment->label }}</td><td data-label="Date limite">{{ $instalment->due_on->format('d/m/Y') }}</td>
                        <td class="num" data-label="Montant">{{ \App\Support\Money::format($instalment->amount) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @if ($enrolment->payments->whereNull('cancelled_at')->isNotEmpty())
            <h3 class="mt-4">Paiements reçus</h3>
            <ul>
                @foreach ($enrolment->payments->whereNull('cancelled_at')->sortBy('paid_at') as $payment)
                    <li class="border-b border-line py-2">{{ $payment->paid_at->format('d/m/Y') }}, reçu {{ $payment->receipt_number }} : <span class="num">{{ \App\Support\Money::format($payment->amount) }}</span></li>
                @endforeach
            </ul>
        @endif
    </section>
@empty
    <x-empty title="Aucune inscription" />
@endforelse
