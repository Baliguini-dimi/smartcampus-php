@include('record.pdf.open')
@include('record.pdf.header', ['school' => $data['school']])
<h1>Relevé de notes{{ $isInternal ? ', moyenne interne' : '' }}</h1>
<p><strong>{{ mb_strtoupper($data['student']['last_name']) }} {{ $data['student']['first_names'] }}</strong>, matricule {{ $data['student']['matricule'] }}<br>
    Né(e) le {{ $data['student']['birth_date'] }}@if ($data['student']['birth_place']) à {{ $data['student']['birth_place'] }}@endif<br>
    {{ $data['program']['name'] }}, {{ $data['level'] }}, année {{ $data['year'] }}, semestre {{ $data['semester'] }}, session {{ $data['session'] }}@if ($data['version'] > 1) (version {{ $data['version'] }})@endif</p>
<table class="grid">
    <thead><tr><th>Unités et matières</th><th class="right" style="text-align: right">Coef.</th><th class="right" style="text-align: right">Moyenne</th><th class="right" style="text-align: right">Crédits</th></tr></thead>
    <tbody>
        @foreach ($data['units'] as $unit)
            <tr class="unit"><td>{{ $unit['code'] }} {{ $unit['name'] }}</td><td></td><td class="right">{{ \App\Support\Score::format($unit['average']) }}</td>
                <td class="right">{{ $isInternal ? '' : ($unit['status'] === 'failed' ? 'Non acquis' : $unit['credits'].($unit['status'] === 'compensated' ? ' (comp.)' : '')) }}</td></tr>
            @foreach ($unit['subjects'] as $subject)
                <tr><td style="padding-left: 14pt">{{ $subject['name'] }}</td><td class="right">{{ $subject['coefficient'] }}</td><td class="right">{{ \App\Support\Score::format($subject['average']) }}</td><td></td></tr>
            @endforeach
        @endforeach
    </tbody>
</table>
<p><strong>{{ $isInternal ? 'Moyenne interne' : 'Moyenne du semestre' }} : {{ \App\Support\Score::format($data['average']) }} / 20</strong><br>
    @unless ($isInternal)Crédits acquis : {{ $data['credits'] }} sur {{ $data['credits_total'] }}<br>@endunless
    Décision : {{ \App\Enums\Decision::from($data['decision'])->label() }}@if ($data['mention']), mention {{ $data['mention'] }}@endif</p>
@if ($isInternal)<p class="small">Moyenne interne à l’établissement. Elle ne vaut pas résultat de l’examen national du BTS.</p>@endif
@include('record.pdf.footer')
</body></html>
