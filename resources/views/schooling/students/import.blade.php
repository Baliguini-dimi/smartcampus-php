@use(App\Services\Schooling\StudentImportFile)
@use(App\Support\Money)
<x-layouts.app title="Importer des étudiants" :back="route('students.index')">
    <x-demo-note route="students.import.check" />

    @if ($years->isEmpty())
        <x-empty title="Créez d’abord une année scolaire." />
    @else
        @if ($report)
            @php($ready = $report['errors'] === [])
            <section class="sheet mb-6">
                <h2>Résultat du contrôle</h2>
                <p class="mb-4">
                    <x-status :tone="$ready ? 'good' : 'bad'">{{ $ready ? 'Prêt à importer' : 'À corriger' }}</x-status>
                    <span class="break-all">{{ $fileName }}</span>, année {{ $year->label }}. Rien n’est encore enregistré.
                </p>

                @if (! $ready)
                    @php($shown = array_slice($report['errors'], 0, 100))
                    <p class="mb-4">{{ count($report['errors']) > 1 ? count($report['errors']).' erreurs trouvées.' : 'Une erreur trouvée.' }} Corrigez-les dans votre fichier, puis envoyez-le à nouveau.</p>
                    <table class="table table-stack">
                        <caption>Erreurs du fichier</caption>
                        <thead><tr><th>Ligne</th><th>Colonne</th><th>Ce qu’il faut corriger</th></tr></thead>
                        <tbody>
                            @foreach ($shown as $error)
                                <tr><td>Ligne {{ $error['line'] }}</td><td data-label="Colonne">{{ $error['column'] }}</td><td data-label="À corriger">{{ $error['message'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if (count($report['errors']) > count($shown))<p class="hint">Les {{ count($shown) }} premières sont affichées.</p>@endif
                @else
                    <table class="table table-stack mb-4">
                        <caption>Étudiants par niveau</caption>
                        <thead><tr><th>Niveau</th><th class="num">Étudiants</th></tr></thead>
                        <tbody>
                            @foreach ($report['levels'] as $level => $count)
                                <tr><td>{{ $level }}</td><td data-label="Étudiants" class="num">{{ $count }}</td></tr>
                            @endforeach
                            <tr class="font-bold"><td>Total</td><td data-label="Étudiants" class="num">{{ count($report['rows']) }}</td></tr>
                        </tbody>
                    </table>
                    <dl class="mb-5 grid gap-3 md:grid-cols-3">
                        <div><dt class="text-sm">Frais de l’année, remises déduites</dt><dd class="num font-bold">{{ Money::format($report['due']) }}</dd></div>
                        <div><dt class="text-sm">Déjà versé</dt><dd class="num font-bold">{{ Money::format($report['paid']) }}</dd></div>
                        <div><dt class="text-sm">Reste à payer</dt><dd class="num font-bold">{{ Money::format($report['due'] - $report['paid']) }}</dd></div>
                    </dl>
                    <form method="post" action="{{ route('students.import.store') }}" class="space-y-4" data-confirm="Enregistrer ces étudiants ? L’import ne s’annule pas d’un bouton.">
                        @csrf
                        <input type="hidden" name="fingerprint" value="{{ $report['fingerprint'] }}">
                        @if ($report['warnings'] !== [])
                            <div class="rounded-sm border-l-4 border-amber bg-mist px-4 py-3">
                                <p class="font-bold">Noms à vérifier</p>
                                <ul class="my-2 max-h-72 overflow-y-auto">
                                    @foreach ($report['warnings'] as $warning)<li>Ligne {{ $warning['line'] }} : {{ $warning['message'] }}</li>@endforeach
                                </ul>
                                <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="same_names" value="1" required class="size-5 shrink-0"> Ces personnes sont différentes, je les importe</label>
                                @error('same_names')<p class="hint font-bold">{{ $message }}</p>@enderror
                            </div>
                        @endif
                        <button class="btn btn-main">{{ count($report['rows']) > 1 ? 'Importer '.count($report['rows']).' étudiants' : 'Importer cet étudiant' }}</button>
                    </form>
                @endif
            </section>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-2">
            <section class="sheet">
                <h2>{{ $report ? 'Reprendre le modèle' : '1. Remplir le modèle' }}</h2>
                <p class="mb-4">Une ligne par étudiant. Le modèle contient vos niveaux, vos groupes et un mode d’emploi. Colonnes obligatoires : {{ collect(StudentImportFile::COLUMNS)->filter(fn ($column) => $column[1])->pluck(0)->join(', ', ' et ') }}.</p>
                <form method="get" action="{{ route('students.import.template') }}" class="space-y-4">
                    <div>
                        <label for="template-year" class="label">Année</label>
                        <select id="template-year" name="academic_year_id" class="input" required>
                            @foreach ($years as $id => $label)<option value="{{ $id }}" @selected($id === $year?->id)>{{ $label }}</option>@endforeach
                        </select>
                    </div>
                    <button class="btn btn-line">Télécharger le modèle Excel</button>
                </form>
            </section>

            <section class="sheet">
                <h2>{{ $report ? 'Envoyer un autre fichier' : '2. Contrôler le fichier' }}</h2>
                <form method="post" action="{{ route('students.import.check') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <x-field name="academic_year_id" label="Année" :options="$years" :value="$year?->id" required />
                    <x-field name="file" label="Fichier" type="file" accept=".xlsx,.csv" required hint="Excel ou CSV, {{ StudentImportFile::MAX_ROWS }} étudiants et 2 Mo au plus. Le fichier n’est pas conservé." />
                    <button class="btn {{ $report && $report['errors'] === [] ? 'btn-line' : 'btn-main' }}">Contrôler le fichier</button>
                </form>
            </section>
        </div>

        <p class="hint mt-6">« Déjà versé » reprend l’argent reçu avant SmartCampus. Chaque montant crée un reçu marqué « Reprise », qui ne compte ni dans la caisse ni dans l’argent reçu ce mois-ci.</p>
    @endif
</x-layouts.app>
