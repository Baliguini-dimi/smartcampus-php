<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>Reçu {{ $payment->receipt_number }}</title>
    <style>
        @page { margin: 28px 30px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #1E293B; }
        h1 { font-size: 15px; margin: 0; color: #0B2B4F; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 0; }
        .head { border-bottom: 2px solid #0B2B4F; padding-bottom: 8px; }
        .right { text-align: right; }
        .lines td { border-bottom: 1px solid #CBD5E1; padding: 5px 0; }
        .lines td.name { width: 32%; }
        .amount { font-size: 18px; font-weight: bold; color: #0B2B4F; }
        .cancelled { border: 3px solid #1E293B; text-align: center; font-size: 26px; font-weight: bold; padding: 4px; margin-top: 10px; }
        .foot { margin-top: 16px; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td>
                <h1>{{ $school->name }}</h1>
                @if ($school->address || $school->city)<div>{{ collect([$school->address, $school->city])->filter()->implode(', ') }}</div>@endif
                @if ($school->phone)<div>Tél. {{ $school->phone }}</div>@endif
                @if ($school->email)<div>{{ $school->email }}</div>@endif
            </td>
            <td class="right">
                <h1>REÇU</h1>
                <div><strong>{{ $payment->receipt_number }}</strong></div>
                <div>{{ $payment->paid_at->format('d/m/Y à H:i') }}</div>
            </td>
        </tr>
    </table>

    @if ($payment->cancelled_at)
        <div class="cancelled">ANNULÉ</div>
        <div class="right">Annulé le {{ $payment->cancelled_at->format('d/m/Y') }}</div>
    @endif

    <table class="lines" style="margin-top: 10px">
        <tr><td class="name">Étudiant</td><td><strong>{{ $payment->enrolment->student->fullName() }}</strong></td></tr>
        <tr><td class="name">Matricule</td><td>{{ $payment->enrolment->student->matricule }}</td></tr>
        <tr><td class="name">Formation</td><td>{{ $payment->enrolment->level->program->name }}, {{ $payment->enrolment->level->name }} ({{ $payment->enrolment->academicYear->label }})</td></tr>
        <tr><td class="name">Montant reçu</td><td><span class="amount">{{ \App\Support\Money::format($payment->amount) }}</span></td></tr>
        <tr><td class="name">En lettres</td><td>{{ \Illuminate\Support\Str::ucfirst($words) }}</td></tr>
        <tr><td class="name">Moyen de paiement</td><td>{{ $payment->method->label() }}</td></tr>
        @if ($payment->reference)<tr><td class="name">Référence</td><td>{{ $payment->reference }}</td></tr>@endif
        <tr><td class="name">Reste à payer</td><td><strong>{{ \App\Support\Money::format($balance) }}</strong> au {{ today()->format('d/m/Y') }}</td></tr>
        <tr><td class="name">Encaissé par</td><td>{{ $payment->receiver->name }}</td></tr>
    </table>

    <table class="foot">
        <tr>
            <td style="width: 100px"><img src="{{ $qr }}" alt="Code de vérification" style="width: 90px; height: 90px"></td>
            <td>
                <p>Pour vérifier ce reçu, scannez le code ou ouvrez cette adresse :</p>
                <p style="font-size: 8px">{{ $url }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
