<section class="sheet mb-5">
    <h2>Échéances</h2>
    @if ($situation['instalments'] === [])
        <x-empty title="Aucune échéance">Le calendrier de paiement de cette inscription n’est pas encore établi.</x-empty>
    @else
        <table class="table table-stack">
            <caption>Échéances</caption>
            <thead><tr><th>Échéance</th><th>Date</th><th class="num">Montant</th><th class="num">Reste</th><th>État</th></tr></thead>
            <tbody>
                @foreach ($situation['instalments'] as $line)
                    <tr>
                        <td>{{ $line['label'] }}</td>
                        <td data-label="Date">{{ $line['due_on']->format('d/m/Y') }}</td>
                        <td data-label="Montant" class="num">{{ \App\Support\Money::format($line['amount']) }}</td>
                        <td data-label="Reste" class="num">{{ \App\Support\Money::format($line['remaining']) }}</td>
                        <td data-label="État">
                            @if ($line['remaining'] === 0)<x-status tone="good">Payée</x-status>
                            @elseif ($line['late'])<x-status tone="bad">En retard</x-status>
                            @else<x-status tone="info">À payer</x-status>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>

<section class="sheet">
    <h2>Reçus</h2>
    @if ($enrolment->payments->isEmpty())
        <p>Aucun paiement pour cette inscription.</p>
    @else
        <table class="table table-stack">
            <caption>Reçus</caption>
            <thead><tr><th>Reçu</th><th>Date</th><th class="num">Montant</th><th>État</th></tr></thead>
            <tbody>
                @foreach ($enrolment->payments->sortByDesc('receipt_sequence') as $payment)
                    <tr>
                        <td><a class="inline-flex min-h-11 items-center" href="{{ route('payments.show', $payment) }}">{{ $payment->receipt_number }}</a></td>
                        <td data-label="Date">{{ $payment->paid_at->format('d/m/Y') }}</td>
                        <td data-label="Montant" class="num">{{ \App\Support\Money::format($payment->amount) }}</td>
                        <td data-label="État">@include('finance.partials.state')</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</section>
