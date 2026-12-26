<x-layouts.app title="Caisse">
    @can('finance.collect')
        @if ($session)
            <section class="sheet mb-5">
                <h2>Ma caisse, ouverte le {{ $session->opened_at->format('d/m/Y à H:i') }}</h2>
                <dl class="mb-4 grid grid-cols-2 gap-3">
                    <div><dt class="text-sm">Fond de caisse</dt><dd class="num font-bold">{{ \App\Support\Money::format($session->opening_amount) }}</dd></div>
                    <div><dt class="text-sm">Attendu en caisse</dt><dd class="num font-bold">{{ \App\Support\Money::format($expected) }}</dd></div>
                </dl>
                <form method="post" action="{{ route('cash.close') }}" class="space-y-4" data-confirm="Clôturer la caisse ?">
                    @csrf
                    <input type="hidden" name="session_id" value="{{ $session->id }}">
                    <x-field name="counted_amount" label="Montant compté en F CFA" inputmode="numeric" autocomplete="off" required />
                    <x-field name="note" label="Note" maxlength="255" hint="Obligatoire si le montant compté diffère de l’attendu." />
                    <button class="btn btn-main">Clôturer la caisse</button>
                </form>
            </section>
        @else
            <section class="sheet mb-5">
                <h2>Ouvrir ma caisse</h2>
                <form method="post" action="{{ route('cash.open') }}" class="space-y-4">
                    @csrf
                    <x-field name="opening_amount" label="Fond de caisse en F CFA" :value="0" inputmode="numeric" autocomplete="off" required />
                    <button class="btn btn-main">Ouvrir la caisse</button>
                </form>
            </section>
        @endif
    @endcan

    <section class="sheet">
        <h2>Historique</h2>
        @if ($history->isEmpty())
            <x-empty title="Aucune caisse">Les caisses ouvertes apparaîtront ici.</x-empty>
        @else
            <table class="table table-stack">
                <caption>Historique des caisses</caption>
                <thead><tr><th>Ouverture</th><th>Personne</th><th class="num">Fond</th><th class="num">Attendu</th><th class="num">Compté</th><th>Écart</th><th>Note</th></tr></thead>
                <tbody>
                    @foreach ($history as $row)
                        <tr>
                            <td>{{ $row->opened_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Personne">{{ $row->user->name }}</td>
                            <td data-label="Fond" class="num">{{ \App\Support\Money::format($row->opening_amount) }}</td>
                            @if ($row->closed_at)
                                @php($difference = $row->counted_amount - $row->expected_amount)
                                <td data-label="Attendu" class="num">{{ \App\Support\Money::format($row->expected_amount) }}</td>
                                <td data-label="Compté" class="num">{{ \App\Support\Money::format($row->counted_amount) }}</td>
                                <td data-label="Écart">
                                    @if ($difference === 0)<x-status tone="good">Aucun</x-status>
                                    @else<x-status tone="bad">{{ $difference > 0 ? 'Surplus' : 'Manque' }} {{ \App\Support\Money::format(abs($difference)) }}</x-status>@endif
                                </td>
                            @else
                                <td data-label="Attendu" class="num">–</td>
                                <td data-label="Compté" class="num">–</td>
                                <td data-label="Écart"><x-status tone="info">Ouverte</x-status></td>
                            @endif
                            <td data-label="Note">
                                {{ $row->note ?? '–' }}
                                @if ($row->cancelled_later)
                                    <br><span class="text-sm">Annulé après clôture : {{ \App\Support\Money::format((int) $row->cancelled_later) }}, le {{ \Illuminate\Support\Carbon::parse($row->cancelled_later_at)->format('d/m/Y') }}.</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('finance.partials.pager', ['rows' => $history])
        @endif
    </section>
</x-layouts.app>
