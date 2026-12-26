<x-layouts.app :title="$student->fullName()" :back="route('students.index')">
    @if ($canManage)
        <x-slot:actions>
            @can('documents.issue')<a href="{{ route('documents.show', $student) }}" class="btn btn-main">Documents</a>@endcan
            <a href="{{ route('students.edit', $student) }}" class="btn btn-line">Corriger</a>
            <a href="{{ route('students.export', $student) }}" class="btn btn-line">Exporter les données</a>
        </x-slot:actions>
    @endif

    @include('schooling.partials.new-account')

    <div class="grid gap-6 lg:grid-cols-2">
        <section class="sheet"><h2>Identité</h2>
            <p>Matricule : <strong>{{ $student->matricule }}</strong></p>
            <p>Naissance : {{ $student->birthLabel() }} {{ $student->birth_place }}</p>
            <p>Nationalité : {{ $student->nationality ?? 'Non renseignée' }}</p>
            <p>Téléphone : {{ $student->phone ?? 'Non renseigné' }}</p>
            <p>E-mail : {{ $student->email ?? 'Non renseigné' }}</p>
            @if ($canManage)
                <p>Pièce : {{ trim($student->id_type.' '.$student->id_number) ?: 'Non renseignée' }}</p>
                <p>Adresse : {{ $student->address ?? 'Non renseignée' }}</p>
                <p>À prévenir : {{ trim($student->emergency_name.' '.$student->emergency_phone) ?: 'Non renseigné' }}</p>
            @endif
        </section>

        <section class="sheet"><h2>Absences de l’année</h2>
            <p>Heures manquées : {{ number_format($absences['absent_minutes'] / 60, 1, ',', ' ') }}</p>
            <p>Dont non justifiées : {{ number_format($absences['unjustified_minutes'] / 60, 1, ',', ' ') }}</p>
            <p>Retards : {{ $absences['lates'] }}</p>
            @can('attendance.view')<a href="{{ route('absences.index', ['student' => $student->id]) }}" class="btn btn-line mt-3">Voir le détail</a>@endcan
        </section>
    </div>

    <section class="sheet mt-6"><h2>Inscriptions</h2>
        @foreach ($student->enrolments->sortByDesc('academicYear.starts_on') as $enrolment)
            <div class="border-b border-line py-3">
                <p class="font-bold">{{ $enrolment->academicYear->label }} : {{ $enrolment->level->program->name }}, {{ $enrolment->level->name }} {{ $enrolment->group?->name }}</p>
                <p>{{ $enrolment->status->label() }}, {{ $enrolment->kind->label() }}{{ $enrolment->has_scholarship ? ', boursier' : '' }}</p>
                @if ($canManage)
                    @if ($enrolment->discount)<p>Remise : {{ \App\Support\Money::format($enrolment->discount) }} ({{ $enrolment->discount_reason }})</p>@endif
                    <ul>
                        @foreach ($enrolment->instalments->sortBy('due_on') as $instalment)
                            <li>{{ $instalment->label }} : {{ \App\Support\Money::format($instalment->amount) }}, pour le {{ $instalment->due_on->format('d/m/Y') }}</li>
                        @endforeach
                    </ul>
                    @unless ($enrolment->academicYear->closed_at)<a href="{{ route('enrolments.edit', $enrolment) }}" class="inline-flex min-h-11 items-center">Modifier l’inscription</a>@endunless
                @endif
            </div>
        @endforeach

        @if ($canManage && $openYears->keys()->diff($student->enrolments->pluck('academic_year_id'))->isNotEmpty())
            <details class="mt-3"><summary class="flex min-h-11 items-center underline">Réinscrire pour une autre année</summary>
                <form method="post" action="{{ route('enrolments.store', $student) }}" class="max-w-xl space-y-4">@csrf
                    @include('schooling.students.enrolment-fields', ['enrolment' => null, 'withYear' => true, 'openYears' => $openYears->except($student->enrolments->pluck('academic_year_id')->all())])
                    <button class="btn btn-main">Réinscrire</button>
                </form>
            </details>
        @endif
    </section>

    @if ($canManage)
        <div class="mt-6"><x-demo-note route="files.store" /></div>
        <section class="sheet mt-6"><h2>Pièces du dossier</h2>
            <ul class="mb-4">
                @foreach ($fileKinds as $kind => $label)
                    @php($file = $student->files->firstWhere('kind', $kind))
                    {{-- Only the students sent by the State have this paper. --}}
                    @continue($kind === 'assignment' && ! $file && ! $student->enrolments->contains(fn ($enrolment) => $enrolment->kind === \App\Enums\EnrolmentKind::Assigned))
                    <li class="flex min-h-11 flex-wrap items-center justify-between gap-3 border-b border-line">
                        <span>{{ $label }} :
                            @if ($file)reçue le {{ $file->received_at?->format('d/m/Y') }}@else manquante @endif
                        </span>
                        @if ($file?->path)<a href="{{ route('files.download', $file) }}" class="inline-flex min-h-11 items-center">Télécharger</a>@endif
                    </li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('files.store', $student) }}" enctype="multipart/form-data" class="max-w-xl space-y-4">@csrf
                <x-field name="kind" label="Pièce" :options="$fileKinds" required />
                <x-field name="file" label="Fichier" type="file" accept=".pdf,.jpg,.jpeg,.png" hint="PDF, JPG ou PNG, 5 Mo au plus. Sans fichier, la pièce est notée reçue sur papier." />
                <button class="btn btn-line">Enregistrer la pièce</button>
            </form>
        </section>

        <section class="sheet mt-6"><h2>Comptes de connexion</h2>
            @if ($student->user)
                <p>Compte étudiant : {{ $student->user->email }}</p>
            @else
                <form method="post" action="{{ route('accounts.store', $student) }}" class="max-w-xl space-y-4">@csrf
                    <x-field name="email" label="Adresse e-mail de connexion" type="email" :value="$student->email" required />
                    <button class="btn btn-line">Créer le compte étudiant</button>
                </form>
            @endif

            <h3 class="mt-6 text-lg">Parents et tuteurs</h3>
            @forelse ($student->guardians as $guardian)
                <div class="border-b border-line py-3">
                    <p>{{ $guardian->user->name }} ({{ $guardian->relation ?? 'lien non précisé' }}), {{ $guardian->user->email }}</p>
                    <p><x-status :tone="$guardian->granted_at ? 'good' : 'warn'">{{ $guardian->granted_at ? 'Accès au suivi ouvert' : 'Accès au suivi fermé' }}</x-status></p>
                    <form method="post" action="{{ route('guardians.update', $guardian) }}" data-confirm="{{ $guardian->granted_at ? 'Fermer l’accès de ce parent ?' : ($student->isAdult() ? 'L’étudiant majeur a-t-il donné son accord ?' : 'Ouvrir l’accès à ce parent ?') }}">@csrf @method('put')
                        <input type="hidden" name="granted" value="{{ $guardian->granted_at ? 0 : 1 }}">
                        <button class="btn btn-plain">{{ $guardian->granted_at ? 'Fermer l’accès' : 'Ouvrir l’accès' }}</button>
                    </form>
                </div>
            @empty
                <p>Aucun parent rattaché.</p>
            @endforelse

            <form method="post" action="{{ route('guardians.store', $student) }}" class="mt-4 max-w-xl space-y-4">@csrf
                <x-field name="name" label="Nom du parent ou tuteur" required />
                <x-field name="email" label="Son adresse e-mail" type="email" required />
                <x-field name="phone" label="Son téléphone" type="tel" />
                <x-field name="relation" label="Lien avec l’étudiant" hint="Par exemple : mère, tuteur." />
                @if ($student->birth_date === null || $student->isAdult())
                    <label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="consent" value="1" class="size-5"> L’étudiant accepte que cette personne suive son dossier</label>
                    <p class="hint">Sans son accord, le compte est créé mais ne voit rien.</p>
                @endif
                <button class="btn btn-line">Rattacher un parent</button>
            </form>
        </section>
    @endif
</x-layouts.app>
