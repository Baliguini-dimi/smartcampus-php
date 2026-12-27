@php($money = \App\Support\Money::format(...))
@php($issuer = config('billing.issuer'))
@php($paid = $invoice->paidPositions())
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Facture {{ $invoice->number }}</title>
    <style>
        @page { margin: 48px 50px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1E293B; }
        h1 { font-size: 18px; margin: 0 0 4px; color: #0B2B4F; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0; text-align: left; }
        .head { border-bottom: 2px solid #0B2B4F; padding-bottom: 10px; }
        .right { text-align: right; }
        .lines { margin-top: 24px; }
        .lines td, .lines th { border-bottom: 1px solid #CBD5E1; padding: 8px 0; }
        .total td { font-size: 15px; font-weight: bold; color: #0B2B4F; }
        .notice { border: 1px solid #1E293B; padding: 8px 10px; margin-top: 24px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td><h1>{{ $issuer['name'] ?? 'SmartCampus' }}</h1>@foreach (['address', 'registration', 'contact'] as $line)@if ($issuer[$line])<div>{{ $issuer[$line] }}</div>@endif @endforeach</td>
            <td class="right"><h1>FACTURE</h1><div><strong>{{ $invoice->number }}</strong></div><div>{{ $invoice->issued_on->format('d/m/Y') }}</div></td>
        </tr>
    </table>
    <p style="margin-top: 18px">Pour : <strong>{{ $school->name }}</strong>@if ($school->address || $school->city), {{ collect([$school->address, $school->city])->filter()->implode(', ') }}@endif</p>
    @if ($invoice->cancelled_at)<p class="notice"><strong>ANNULÉE</strong> le {{ $invoice->cancelled_at->format('d/m/Y') }}</p>@endif

    <table class="lines">
        <tr><th>Désignation</th><th class="right">Quantité</th><th class="right">Prix</th><th class="right">Montant</th></tr>
        <tr><td>SmartCampus, 12 mois, par étudiant inscrit</td><td class="right">{{ $invoice->billed_students }}</td><td class="right">{{ $money($invoice->unit_price) }}</td><td class="right">{{ $money($invoice->subscription_amount) }}</td></tr>
        @if ($invoice->setup_amount)<tr><td>Mise en service</td><td class="right">1</td><td class="right">{{ $money($invoice->setup_amount) }}</td><td class="right">{{ $money($invoice->setup_amount) }}</td></tr>@endif
        <tr class="total"><td colspan="3">Total</td><td class="right">{{ $money($invoice->total) }}</td></tr>
    </table>
    <p>{{ \Illuminate\Support\Str::ucfirst($words) }}.</p>
    @if ($invoice->billed_students > $invoice->students_count)<p>{{ $invoice->students_count }} étudiants inscrits à cette date : le minimum de {{ $invoice->billed_students }} s’applique.</p>@endif

    <table class="lines">
        <tr><th>Paiement</th><th class="right">Montant</th><th class="right">État</th></tr>
        @foreach ($invoice->amounts() as $position => $amount)
            @php($payment = $invoice->payments->firstWhere('settled_position', $position))
            <tr><td>{{ $invoice->instalments === 1 ? 'En une fois' : "Tranche $position" }}, {{ $invoice->months() }} mois</td><td class="right">{{ $money($amount) }}</td>
                <td class="right">{{ $payment ? 'Payée le '.$payment->paid_at->format('d/m/Y').', du '.$payment->covers_from->format('d/m/Y').' au '.$payment->covers_until->format('d/m/Y') : 'À payer' }}</td></tr>
        @endforeach
    </table>
    @unless ($issuer['name'])<p class="notice">Document de préparation, sans valeur comptable ni fiscale : l’émetteur n’est pas encore renseigné.</p>@endunless
</body>
</html>
