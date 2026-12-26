@include('record.pdf.open')
@include('record.pdf.header', ['school' => $data['school']])
<h1>Certificat de scolarité</h1>
<p style="line-height: 1.8">L’établissement certifie que <strong>{{ mb_strtoupper($data['student']['last_name']) }} {{ $data['student']['first_names'] }}</strong>,
    né(e) le {{ $data['student']['birth_date'] }}@if ($data['student']['birth_place']) à {{ $data['student']['birth_place'] }}@endif, matricule {{ $data['student']['matricule'] }},
    est régulièrement inscrit(e) pour l’année universitaire {{ $data['year'] }} en {{ $data['program']['name'] }}, {{ $data['level'] }}.<br>
    Statut : {{ $data['kind'] }}.</p>
<p>Ce certificat est délivré pour servir et valoir ce que de droit.</p>
@include('record.pdf.footer')
</body></html>
