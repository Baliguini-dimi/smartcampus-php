<section class="mb-8">
    <h2 class="mb-3 text-xl">Résultats délibérés</h2>
    @forelse ($results as $result)
        @php($snapshot = $result->snapshot)
        <div class="sheet mb-3">
            <p class="font-bold">{{ $snapshot['year'] }}, semestre {{ $snapshot['semester'] }}, session {{ $snapshot['session'] }}</p>
            <p>Moyenne{{ $snapshot['program']['cycle'] === 'bts' ? ' interne' : '' }} : <strong class="num">{{ \App\Support\Score::format($result->average) }}</strong>.
                {{ $result->decision->label() }}@if ($result->mention), mention {{ $result->mention }}@endif.
                @if ($result->credits_total) Crédits : {{ $result->credits }} sur {{ $result->credits_total }}.@endif</p>
        </div>
    @empty
        <p>Aucun résultat délibéré pour le moment.</p>
    @endforelse
</section>
<section>
    <h2 class="mb-3 text-xl">Notes publiées</h2>
    @forelse ($grades as $period => $list)
        <h3 class="mb-2 mt-4">{{ $period }}</h3>
        <table class="table">
            <thead><tr><th>Matière</th><th class="max-md:hidden">Évaluation</th><th class="num">Note</th></tr></thead>
            <tbody>
                @foreach ($list as $grade)
                    <tr>
                        <td>{{ $grade->assessment->course->subject->name }}<span class="block text-sm md:hidden">{{ $grade->assessment->title }}</span></td>
                        <td class="max-md:hidden">{{ $grade->assessment->title }}</td>
                        <td class="num max-md:font-bold">{{ \App\Services\Grading\Mark::label($grade) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @empty
        <x-empty title="Aucune note publiée"><p>Les notes apparaissent ici après leur publication par l’école.</p></x-empty>
    @endforelse
</section>
