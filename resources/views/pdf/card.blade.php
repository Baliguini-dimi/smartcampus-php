@include('record.pdf.open')
<div style="width: 243pt; border: 1.5pt solid #0B2B4F;">
    <div style="border-bottom: 1.5pt solid #0B2B4F; padding: 5pt 8pt; font-weight: bold; color: #0B2B4F;">{{ $data['school']['short_name'] }} <span class="small">Carte étudiant {{ $data['year'] }}</span></div>
    <table>
        <tr>
            <td style="width: 52pt; padding: 8pt; vertical-align: top">
                <div style="width: 44pt; height: 31pt; padding-top: 13pt; border: 1.5pt solid #0B2B4F; text-align: center; line-height: 1; font-size: 16pt; color: #0B2B4F">{{ $data['student']['initials'] }}</div>
            </td>
            <td style="padding: 6pt 0; vertical-align: top; font-size: 8pt">
                <strong style="font-size: 9pt">{{ mb_strtoupper($data['student']['last_name']) }}</strong><br>{{ $data['student']['first_names'] }}<br>
                {{ $data['student']['matricule'] }}<br>{{ $data['program']['code'] }}, {{ $data['level'] }}<br>Valable jusqu’au {{ $data['year_ends_on'] }}<br>{{ $document->number }}
            </td>
            <td style="width: 56pt; padding: 6pt; vertical-align: top"><img src="{{ $qr }}" alt="" style="width: 50pt; height: 50pt"></td>
        </tr>
    </table>
    @if ($document->revoked_at)<p class="revoked">CARTE ANNULÉE</p>@endif
</div>
<p class="small">À découper. Vérification : {{ $url }}</p>
</body></html>
