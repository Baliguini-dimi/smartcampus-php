@php($isBts = $group->level->program->cycle === \App\Enums\Cycle::Bts)
<x-layouts.app :title="'Délibération '.$group->name" :back="route('deliberations.index', ['year' => $group->academic_year_id])">
    <p class="mb-4">{{ $group->level->program->name }}, semestre {{ $semester->number }}, session {{ $session }}.@if ($isBts) Moyennes internes : le BTS est un examen national.@endif</p>

    @if ($deliberation)
        <p class="mb-4 flex flex-wrap items-center gap-4">
            <x-status tone="good">Close le {{ $deliberation->closed_at->format('d/m/Y') }}</x-status>
            <a href="{{ route('deliberations.minutes', $deliberation) }}" class="btn btn-line">Procès-verbal (PDF)</a>
        </p>
        <table class="table table-stack">
            <thead><tr><th>Étudiant</th><th class="num">Moyenne</th>@unless ($isBts)<th class="num">Crédits</th>@endunless<th>Décision</th><th>Correction</th></tr></thead>
            <tbody>
                @foreach ($results as $result)
                    <tr>
                        <td>{{ $result->student->fullName() }}</td>
                        <td class="num" data-label="Moyenne">{{ \App\Support\Score::format($result->average) }}</td>
                        @unless ($isBts)<td class="num" data-label="Crédits">{{ $result->credits }} / {{ $result->credits_total }}</td>@endunless
                        <td data-label="Décision">{{ $result->decision->label() }}@if ($result->mention), {{ $result->mention }}@endif @if ($result->version > 1)<br><span class="hint">Version {{ $result->version }} : {{ $result->reason }}</span>@endif</td>
                        <td data-label="Correction">
                            @if ($isOpen)
                                <details class="text-left"><summary class="min-h-11 py-2 underline">Recalculer</summary>
                                    <p class="hint mb-2">Après correction d’une note. Les règles et coefficients du jour de la délibération restent.</p>
                                    <form method="post" action="{{ route('deliberations.revise', $result) }}" class="space-y-2">@csrf
                                        <label class="label">Motif<input name="reason" class="input" maxlength="255" required></label>
                                        <button class="btn btn-line btn-small">Créer une nouvelle version</button>
                                    </form>
                                </details>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($session === 1 && ! $isBts)
            <section class="sheet mt-6">
                <h2>Matières à repasser</h2>
                <ul>
                    @forelse ($resits as $resit)
                        <li class="border-b border-line py-2"><strong>{{ $resit['student']->fullName() }}</strong> : {{ implode(', ', $resit['subjects']) }}</li>
                    @empty
                        <li>Aucune matière à repasser.</li>
                    @endforelse
                </ul>
                <a href="{{ route('deliberations.show', [$group, $semester, 'session' => 2]) }}" class="btn btn-line mt-4">Voir la deuxième session</a>
            </section>
        @endif
    @else
        @php($missing = count(array_filter($preview['rows'], fn ($row) => $row['missing'])))
        <p class="mb-4"><strong>Aperçu</strong> calculé avec les notes validées ou publiées. Rien n’est enregistré avant la clôture.</p>
        @if ($preview['rows'] === [])
            <x-empty title="Aucun étudiant"><p>Personne n’est concerné par cette session.</p></x-empty>
        @else
            <table class="table table-stack mb-6">
                <thead><tr><th>Étudiant</th><th class="num">Moyenne</th>@unless ($isBts)<th class="num">Crédits</th>@endunless<th>Décision</th></tr></thead>
                <tbody>
                    @foreach ($preview['rows'] as $row)
                        <tr>
                            <td>{{ $row['student']->fullName() }}</td>
                            <td class="num" data-label="Moyenne">{{ \App\Support\Score::format($row['result']['average']) }}</td>
                            @unless ($isBts)<td class="num" data-label="Crédits">{{ $row['result']['credits'] }} / {{ $row['result']['credits_total'] }}</td>@endunless
                            <td data-label="Décision"><x-status :tone="['validated' => 'good', 'resit' => 'warn', 'insufficient' => 'bad', 'incomplete' => 'warn'][$row['result']['decision']->value]">{{ $row['result']['decision']->label() }}</x-status></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($isOpen)
                <x-demo-note route="deliberations.close" />
                <form method="post" action="{{ route('deliberations.close', [$group, $semester]) }}" class="sheet space-y-4" data-confirm="Clôturer la délibération ? Les résultats seront figés.">
                    @csrf
                    <h2>Clôturer</h2>
                    <input type="hidden" name="session" value="{{ $session }}">
                    <x-field name="held_on" label="Date de la délibération" type="date" :value="today()->toDateString()" required />
                    <x-field name="jury" label="Membres du jury" type="textarea" />
                    <x-field name="notes" label="Observations" type="textarea" />
                    @if ($missing > 0)
                        <label class="flex min-h-11 items-start gap-3"><input type="checkbox" name="accept_incomplete" value="1" class="mt-1 size-5">
                            <span>Des notes manquent pour {{ $missing }} étudiant(s). Clôturer quand même, avec la décision « notes incomplètes » pour eux.</span></label>
                    @endif
                    <button class="btn btn-main">Clôturer la délibération</button>
                </form>
            @else
                <p>Ce semestre est clos.</p>
            @endif
        @endif
    @endif
</x-layouts.app>
