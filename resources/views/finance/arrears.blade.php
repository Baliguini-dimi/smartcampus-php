<x-layouts.app title="Impayés">
    <form method="get" action="{{ route('arrears.index') }}" class="mb-5 grid items-end gap-3 md:grid-cols-[1fr_1fr_1fr_auto]">
        <x-field name="year" label="Année" :options="$years" empty="Toutes" :value="$yearId" />
        <x-field name="program" label="Filière" :options="$programs" empty="Toutes" :value="$programId" />
        <x-field name="level" label="Niveau" :options="$levels" empty="Tous" :value="$levelId" />
        <button class="btn btn-line">Filtrer</button>
    </form>

    <p class="mb-5 border-l-4 border-navy bg-mist px-4 py-3">
        <span class="num font-bold">{{ \App\Support\Money::format($total['amount']) }}</span> en retard,
        {{ $total['count'] }} {{ $total['count'] > 1 ? 'inscriptions' : 'inscription' }}, {{ $yearId && isset($years[$yearId]) ? 'année '.$years[$yearId] : 'toutes années confondues' }}.
    </p>

    <section class="sheet">
        @if ($rows->isEmpty())
            <x-empty title="Aucun retard">Aucune échéance dépassée ne reste à payer avec ces filtres.</x-empty>
        @else
            <table class="table table-stack">
                <caption>Impayés, du retard le plus ancien au plus récent</caption>
                <thead><tr><th>Étudiant</th><th>Formation</th><th>En retard depuis</th><th class="num">Montant en retard</th><th>Dernière relance</th><th>Actions</th></tr></thead>
                <tbody>
                    @foreach ($rows as $row)
                        <tr>
                            <td>
                                <a class="inline-flex min-h-11 items-center" href="{{ route('payments.account', $row) }}">{{ $row->student->fullName() }}</a>
                                <span class="block text-sm">{{ $row->student->matricule }}</span>
                            </td>
                            <td data-label="Formation">{{ $row->level->program->code }}, {{ $row->level->name }} · {{ $row->academicYear->label }}</td>
                            <td data-label="Depuis">{{ \Illuminate\Support\Carbon::parse($row->late_since)->format('d/m/Y') }}</td>
                            <td data-label="En retard" class="num">{{ \App\Support\Money::format((int) $row->overdue_amount) }}</td>
                            <td data-label="Relance">{{ $row->last_reminder_at ? \Illuminate\Support\Carbon::parse($row->last_reminder_at)->format('d/m/Y') : 'Jamais' }}</td>
                            <td data-label="Actions">
                                @can('finance.collect')
                                    <span class="flex flex-wrap justify-end gap-2">
                                        <a class="btn btn-line btn-small" href="{{ route('payments.create', ['enrolment' => $row->id]) }}">Encaisser</a>
                                        @if ($phones[$row->id])
                                            <form method="post" action="{{ route('reminders.store') }}">
                                                @csrf<input type="hidden" name="enrolment_id" value="{{ $row->id }}"><button class="btn btn-plain btn-small">Relancer</button>
                                            </form>
                                        @else
                                            <span class="text-sm">Pas de numéro</span>
                                        @endif
                                    </span>
                                @else
                                    <a class="inline-flex min-h-11 items-center" href="{{ route('payments.account', $row) }}">Voir</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('finance.partials.pager', ['rows' => $rows])
        @endif
    </section>
</x-layouts.app>
