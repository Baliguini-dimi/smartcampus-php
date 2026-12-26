<x-layouts.app title="Réglages de l’école">
    <x-demo-note route="school.update" />
    <div class="grid gap-6 lg:grid-cols-2">
        <form method="post" action="{{ route('school.update') }}" class="sheet space-y-4">@csrf @method('put')
            <h2>Coordonnées et couleurs</h2>
            <x-field name="name" label="Nom" :value="$school->name" required />
            <x-field name="short_name" label="Nom court" :value="$school->short_name" required />
            <x-field name="city" label="Ville" :value="$school->city" />
            <x-field name="address" label="Adresse" :value="$school->address" />
            <x-field name="phone" label="Téléphone" type="tel" :value="$school->phone" />
            <x-field name="whatsapp" label="WhatsApp" type="tel" :value="$school->whatsapp" />
            <x-field name="email" label="Adresse e-mail" type="email" :value="$school->email" />
            <x-field name="description" label="Présentation" type="textarea" :value="$school->description" />
            <x-field name="primary_color" label="Couleur principale" type="color" :value="$school->primary_color" hint="Du texte blanc doit rester lisible dessus." required />
            <x-field name="accent_color" label="Couleur d’accent" type="color" :value="$school->accent_color" hint="Du texte marine doit rester lisible dessus." required />
            <button class="btn btn-main">Enregistrer</button>
        </form>

        <form method="post" action="{{ route('school.rules') }}" class="sheet space-y-4" data-confirm="Changer les règles de calcul ?">@csrf @method('put')
            <h2>Règles de calcul</h2>
            <x-field name="pass_mark" label="Note de validation sur 20" :value="\App\Support\Score::format($rules['pass_mark'])" inputmode="decimal" required />
            <x-field name="floor_mark" label="Note éliminatoire par matière" :value="\App\Support\Score::format($rules['floor_mark'])" inputmode="decimal" hint="0 : aucune." required />
            <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="compensate_units" value="1" @checked($rules['compensate_units']) class="size-5"> Les UE peuvent se compenser</label>
            <x-field name="compensation_floor" label="Note plancher d’une UE pour compenser" :value="\App\Support\Score::format($rules['compensation_floor'])" inputmode="decimal" required />
            <x-field name="resit_keeps" label="Note gardée après la session 2" :options="['best' => 'La meilleure des deux', 'last' => 'La dernière']" :value="$rules['resit_keeps']" required />
            <x-field name="continuous_weight" label="Poids du contrôle continu (%)" type="number" :value="$rules['continuous_weight']" min="0" max="100" required />
            <x-field name="exam_weight" label="Poids de l’examen (%)" type="number" :value="$rules['exam_weight']" min="0" max="100" required />
            <x-field name="absence_alert_hours" label="Seuil d’alerte des absences (heures)" type="number" :value="$rules['absence_alert_hours']" min="1" required />
            <x-field name="retention_years" label="Conservation des dossiers (années)" type="number" :value="$rules['retention_years']" min="1" hint="Aucune suppression automatique." required />
            <fieldset><legend class="label">Mentions</legend>
                @foreach (old('mentions', array_map(fn ($mention) => ['from' => \App\Support\Score::format($mention[0]), 'label' => $mention[1]], $rules['mentions'])) as $index => $mention)
                    <div class="mb-2 flex gap-3">
                        <input name="mentions[{{ $index }}][from]" value="{{ $mention['from'] }}" inputmode="decimal" aria-label="À partir de la note" required class="input max-w-24">
                        <input name="mentions[{{ $index }}][label]" value="{{ $mention['label'] }}" aria-label="Mention" maxlength="30" required class="input">
                    </div>
                @endforeach
            </fieldset>
            <button class="btn btn-main">Enregistrer les règles</button>
        </form>
    </div>
</x-layouts.app>
