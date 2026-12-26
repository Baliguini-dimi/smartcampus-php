@include('record.pdf.open')
@include('record.pdf.header', ['school' => $deliberation->group->school->only(['name', 'address', 'city', 'phone', 'email'])])
<h1>Procès-verbal de délibération</h1>
<p>{{ $deliberation->group->level->program->name }}, {{ $deliberation->group->name }}, année {{ $deliberation->semester->academicYear->label }},
    semestre {{ $deliberation->semester->number }}, session {{ $deliberation->session }}. Délibération du {{ $deliberation->held_on->format('d/m/Y') }}.
    @if ($deliberation->group->level->program->cycle === \App\Enums\Cycle::Bts)<br>Moyennes internes : elles ne valent pas résultat du BTS.@endif</p>
<table class="grid">
    <thead><tr><th>Matricule</th><th>Nom et prénoms</th>
        @foreach ($results->first()?->snapshot['units'] ?? [] as $unit)<th class="right">{{ $unit['code'] }}</th>@endforeach
        <th class="right">Moyenne</th><th class="right">Crédits</th><th>Décision</th></tr></thead>
    <tbody>
        @foreach ($results as $result)
            <tr><td>{{ $result->snapshot['student']['matricule'] }}</td><td>{{ mb_strtoupper($result->snapshot['student']['last_name']) }} {{ $result->snapshot['student']['first_names'] }}@if ($result->version > 1) (corrigé, v{{ $result->version }})@endif</td>
                @foreach ($result->snapshot['units'] as $unit)<td class="right">{{ \App\Support\Score::format($unit['average']) }}</td>@endforeach
                <td class="right">{{ \App\Support\Score::format($result->average) }}</td><td class="right">{{ $result->credits_total ? $result->credits.'/'.$result->credits_total : '–' }}</td>
                <td>{{ $result->decision->label() }}@if ($result->mention), {{ $result->mention }}@endif</td></tr>
        @endforeach
    </tbody>
</table>
@if ($deliberation->jury)<p><strong>Jury</strong><br>{!! nl2br(e($deliberation->jury)) !!}</p>@endif
@if ($deliberation->notes)<p><strong>Observations</strong><br>{!! nl2br(e($deliberation->notes)) !!}</p>@endif
<p style="margin-top: 30pt" class="right">Signatures du jury</p>
</body></html>
