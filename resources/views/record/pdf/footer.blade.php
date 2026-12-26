@if ($document->revoked_at)<p class="revoked">DOCUMENT ANNULÉ LE {{ $document->revoked_at->format('d/m/Y') }}</p>@endif
<table style="margin-top: 24pt">
    <tr>
        <td style="width: 90pt"><img src="{{ $qr }}" alt="" style="width: 80pt; height: 80pt"></td>
        <td class="small" style="vertical-align: middle">Pour vérifier ce document, scannez le code ou ouvrez :<br>{{ $url }}</td>
        <td class="right" style="vertical-align: top; width: 140pt">Signature et cachet</td>
    </tr>
</table>
