@if ($document->revoked_at)<p class="revoked">DOCUMENT ANNULÉ LE {{ $document->revoked_at->format('d/m/Y') }}</p>@endif
<p class="right" style="margin-top: 24pt; margin-bottom: 60pt">Signature et cachet</p>
<table>
    <tr>
        <td style="width: 90pt"><img src="{{ $qr }}" alt="" style="width: 80pt; height: 80pt"></td>
        <td class="small" style="vertical-align: middle">Pour vérifier ce document, scannez le code ou ouvrez :<br>{{ $url }}</td>
    </tr>
</table>
