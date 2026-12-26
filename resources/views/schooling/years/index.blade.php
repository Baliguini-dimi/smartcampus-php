<x-layouts.app title="Années et groupes">
    <x-demo-note route="years.store" />
    @if ($years->isEmpty())
        <x-empty title="Aucune année pour le moment." class="mb-6">Créez la première année universitaire ci-dessous.</x-empty>
    @else
        <table class="table table-stack mb-6">
            <caption>Années universitaires</caption>
            <thead><tr><th>Année</th><th>Dates</th><th>État</th></tr></thead>
            <tbody>
                @foreach ($years as $year)
                    <tr>
                        <td data-label="Année"><a href="{{ route('years.show', $year) }}" class="inline-flex min-h-11 items-center">{{ $year->label }}</a></td>
                        <td data-label="Dates">{{ $year->starts_on->format('d/m/Y') }} au {{ $year->ends_on->format('d/m/Y') }}</td>
                        <td data-label="État">
                            @if ($year->closed_at)<x-status>Clôturée</x-status>
                            @elseif ($year->is_current)<x-status tone="good">Courante</x-status>
                            @else<x-status tone="info">Ouverte</x-status>@endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $years->links() }}
    @endif

    <section class="sheet max-w-xl"><h2>Nouvelle année</h2>
        <form method="post" action="{{ route('years.store') }}" class="space-y-4">@csrf
            <x-field name="label" label="Nom" hint="Par exemple 2027-2028." required />
            <x-field name="starts_on" label="Début" type="date" required />
            <x-field name="ends_on" label="Fin" type="date" required />
            <button class="btn btn-main">Créer l’année</button>
        </form>
    </section>
</x-layouts.app>
