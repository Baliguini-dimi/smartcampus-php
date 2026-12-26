@php($cycles = ['bts' => 'BTS', 'licence' => 'Licence', 'master' => 'Master'])
@php($money = fn ($amount) => \App\Support\Money::format($amount))
<x-layouts.base title="Formations et préinscription" :description="str($school->description)->limit(150)">
    <x-slot:head>@vite('resources/js/public.js')</x-slot:head>
    @if (config('app.demo'))<p class="bg-amber px-4 py-2 text-center text-sm font-bold text-navy">Démonstration : cette école n’existe pas. <a href="{{ route('login') }}" class="text-navy">Visiter les espaces de travail</a></p>@endif

    <header class="bg-navy text-white">
        <div class="frame flex items-center justify-between gap-4 py-4">
            <a href="{{ route('public.school', $school) }}" class="font-title text-lg leading-tight text-white no-underline md:text-xl">{{ $school->name }}</a>
            <nav aria-label="Site de l’école" class="flex items-center gap-1 md:gap-5">
                <a href="#formations" class="hidden min-h-11 items-center text-white md:inline-flex">Formations</a>
                <a href="#questions" class="hidden min-h-11 items-center text-white md:inline-flex">Questions</a>
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center whitespace-nowrap text-white">Mon espace</a>
            </nav>
        </div>
    </header>

    <main id="content">
        <section class="bg-navy text-white">
            <div class="frame grid items-center gap-8 pb-14 pt-6 md:grid-cols-2 md:pb-20 md:pt-12">
                <div data-enter>
                    <h1 class="text-4xl text-white md:text-5xl lg:text-6xl">Du BTS au master, à {{ $school->city ?? 'Abidjan' }}</h1>
                    <p class="mt-5 max-w-md text-lg">{{ $school->description }}</p>
                    <div class="mt-8 flex flex-wrap gap-3"><a href="#preinscription" class="btn btn-accent">Se préinscrire</a><a href="#formations" class="btn border-2 border-white text-white hover:bg-white hover:text-navy">Voir les formations</a></div>
                </div>
                <x-drawing.courtyard class="w-full" />
            </div>
        </section>

        <section aria-label="Informations pratiques" class="border-b border-line">
            <dl class="frame grid gap-x-8 divide-line max-md:divide-y md:grid-cols-4 md:py-6">
                @if ($year)<div class="flex justify-between gap-4 py-3 md:block"><dt class="text-sm">Rentrée</dt><dd class="font-bold">{{ $year->starts_on->translatedFormat('j F Y') }}</dd></div>@endif
                <div class="flex justify-between gap-4 py-3 md:block"><dt class="text-sm">Diplômes préparés</dt><dd class="font-bold">{{ $programs->pluck('cycle.value')->unique()->map(fn ($cycle) => $cycles[$cycle])->join(', ', ' et ') }}</dd></div>
                <div class="flex justify-between gap-4 py-3 md:block"><dt class="text-sm">Campus</dt><dd class="text-right font-bold md:text-left">{{ $school->address ?? $school->city }}</dd></div>
                @if ($lowestFee)<div class="flex justify-between gap-4 py-3 md:block"><dt class="text-sm">Scolarité annuelle</dt><dd class="font-bold">à partir de {{ $money($lowestFee) }}</dd></div>@endif
            </dl>
        </section>

        <section class="py-section">
            <div class="frame grid items-center gap-10 md:grid-cols-2">
                <div class="grid grid-cols-5 gap-3 md:gap-4" data-enter>
                    <div class="page-corner col-span-3 mt-10"><x-drawing.notebook class="block w-full" /></div>
                    <div class="col-span-2 space-y-3 md:space-y-4"><div class="page-corner"><x-drawing.board class="block h-40 w-full bg-navy md:h-52" /></div><div class="page-corner"><x-drawing.desk class="block h-32 w-full md:h-44" preserveAspectRatio="xMidYMid slice" /></div></div>
                </div>
                <div>
                    <h2 class="text-3xl md:text-4xl">Suivre ses études sans attendre au guichet</h2>
                    <p class="mt-4">Chaque étudiant retrouve sur son téléphone son emploi du temps, ses notes publiées, ses absences et ce qui reste à payer. Les relevés et les certificats portent un code que tout employeur peut vérifier.</p>
                    <p class="mt-4">Un parent peut suivre les résultats, avec l’accord de l’étudiant majeur.</p>
                    @if ($students)<p class="mt-6 border-l-4 border-amber pl-4"><strong class="num font-title text-2xl text-navy">{{ number_format($students, 0, ',', ' ') }}</strong> étudiants inscrits cette année, <strong class="num font-title text-2xl text-navy">{{ $teachers }}</strong> enseignants</p>@endif
                </div>
            </div>
        </section>

        <section id="formations" class="scroll-mt-4 bg-mist py-section">
            <div class="frame">
                <h2 class="text-3xl md:text-4xl">Les formations</h2>
                <ul class="mt-8 border-t-2 border-navy">
                    @foreach ($programs as $program)
                        <li class="border-b border-line">
                            <details class="group">
                                <summary class="grid min-h-16 list-none grid-cols-[1fr_auto] items-center gap-x-4 py-4 md:grid-cols-[6rem_1fr_12rem_13rem_1.5rem]">
                                    <span class="text-sm font-bold max-md:col-start-1">{{ $cycles[$program->cycle->value] }}</span>
                                    <span class="font-title text-xl text-navy max-md:col-start-1">{{ $program->name }}</span>
                                    <span class="num max-md:col-start-1">{{ $program->levels->count() }} {{ $program->levels->count() > 1 ? 'années' : 'année' }}{{ $program->capacity ? ", {$program->capacity} places" : '' }}</span>
                                    <span class="num font-bold max-md:col-start-1 md:text-right">{{ $program->levels->min('annual_fee') ? $money($program->levels->min('annual_fee')).' par an' : 'Frais sur demande' }}</span>
                                    <span aria-hidden="true" class="font-title text-2xl text-navy group-open:rotate-45 max-md:col-start-2 max-md:row-span-4 max-md:row-start-1">+</span>
                                </summary>
                                <div class="pb-6 md:pl-28">
                                    <p class="max-w-2xl">{{ $program->description }}</p>
                                    <table class="table mt-4 max-w-xl"><caption>Frais de {{ $program->name }}</caption><thead><tr><th>Niveau</th><th class="num">Non affecté, par an</th></tr></thead>
                                        <tbody>@foreach ($program->levels as $level)<tr><td>{{ $level->name }}</td><td class="num">{{ $money($level->annual_fee) }}</td></tr>@endforeach</tbody></table>
                                    <a href="#preinscription" class="btn btn-line mt-4">Se préinscrire</a>
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section id="preinscription" class="scroll-mt-4 bg-navy-deep py-section text-white">
            <div class="frame grid gap-10 md:grid-cols-[1.2fr_1fr]">
                <div class="page-corner bg-white p-5 text-ink md:p-8">
                    @if (session('application'))
                        <div role="status"><h2 class="text-2xl">Demande envoyée</h2><p class="mt-3">Gardez cette référence : <strong>{{ session('application') }}</strong>. La scolarité vous répond par téléphone.</p></div>
                    @elseif ($school->isExpired())
                        <h2 class="text-2xl">Préinscriptions fermées</h2><p class="mt-3">Contactez l’école directement.</p>
                    @else
                        <h2 class="text-2xl">Demander une place</h2>
                        <x-flash />
                        <form method="post" action="{{ route('public.apply', $school) }}" class="mt-5 grid gap-4 md:grid-cols-2">@csrf
                            <div class="md:col-span-2"><x-field name="program_id" label="Filière" :options="$programs->mapWithKeys(fn ($program) => [$program->id => $cycles[$program->cycle->value].' '.$program->name])" empty="Choisir" required /></div>
                            <x-field name="last_name" label="Nom" autocomplete="family-name" required /><x-field name="first_names" label="Prénoms" autocomplete="given-name" required />
                            <x-field name="phone" label="Téléphone" type="tel" autocomplete="tel" required /><x-field name="email" label="E-mail" type="email" autocomplete="email" />
                            <div class="md:col-span-2"><x-field name="last_diploma" label="Dernier diplôme ou classe" /></div>
                            <div hidden><label>Ne pas remplir <input name="website" tabindex="-1" autocomplete="off"></label></div>
                            <label class="flex items-start gap-3 md:col-span-2"><input type="checkbox" name="consent" value="1" required class="mt-1 size-5 shrink-0 accent-navy"><span>J’accepte que l’école utilise ces informations pour étudier ma demande. Je peux les faire corriger ou supprimer.</span></label>
                            <button class="btn btn-main md:col-span-2">Envoyer la demande</button>
                        </form>
                    @endif
                </div>
                <div>
                    <h2 class="text-3xl text-white">Ce qu’il faudra apporter</h2>
                    <p class="mt-4">La préinscription ne demande aucune pièce et aucun paiement. Si la place est accordée, préparez :</p>
                    <ul class="mt-4 space-y-3 border-l-2 border-amber pl-5"><li>une pièce d’identité, ivoirienne ou étrangère</li><li>le dernier diplôme ou l’attestation de réussite</li><li>les relevés de notes de la dernière année</li><li>la fiche d’affectation, pour les étudiants affectés par l’État</li></ul>
                </div>
            </div>
        </section>

        <section id="questions" class="scroll-mt-4 py-section">
            <div class="frame grid gap-10 md:grid-cols-[1fr_1.6fr]">
                <h2 class="text-3xl md:text-4xl">Questions fréquentes</h2>
                <div class="border-t-2 border-navy">
                    @foreach ([
                        'Peut-on payer en plusieurs fois ?' => 'Oui. Le nombre de tranches dépend du niveau, et les dates sont données à l’inscription. Chaque versement donne un reçu numéroté.',
                        'Quelle différence entre affecté et non affecté ?' => 'Un étudiant affecté est orienté par l’État, qui prend en charge une partie des frais. Un étudiant non affecté s’inscrit directement et paie la scolarité affichée.',
                        'Un diplôme étranger est-il accepté ?' => 'La demande est étudiée avec les relevés de notes. Une équivalence peut être demandée avant l’inscription définitive.',
                        'Les parents peuvent-ils suivre les notes ?' => 'Oui, pour un étudiant mineur. Un étudiant majeur choisit lui-même d’ouvrir ou de fermer cet accès.',
                    ] as $question => $answer)
                        <details class="group border-b border-line"><summary class="flex min-h-14 list-none items-center justify-between gap-4 py-3 font-bold">{{ $question }}<span aria-hidden="true" class="font-title text-2xl text-navy group-open:rotate-45">+</span></summary><p class="pb-5">{{ $answer }}</p></details>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($year || $news->isNotEmpty())
            <section class="bg-mist py-section">
                <div class="frame grid gap-10 md:grid-cols-2">
                    @if ($year)<div><h2 class="text-3xl">Dates de l’année {{ $year->label }}</h2><dl class="mt-5 border-t-2 border-navy">@foreach ($year->semesters as $semester)<div class="border-b border-line py-3"><dt class="font-bold">Semestre {{ $semester->number }}</dt><dd>du {{ $semester->starts_on->translatedFormat('j F Y') }} au {{ $semester->ends_on->translatedFormat('j F Y') }}</dd></div>@endforeach</dl></div>@endif
                    @if ($news->isNotEmpty())<div><h2 class="text-3xl">Annonces</h2><ul class="mt-5 border-t-2 border-navy">@foreach ($news as $item)<li class="border-b border-line py-3"><p class="font-bold">{{ $item->title }}</p><p>{{ $item->body }}</p><p class="text-sm">{{ $item->published_at->translatedFormat('j F Y') }}</p></li>@endforeach</ul></div>@endif
                </div>
            </section>
        @endif
    </main>

    <footer class="bg-navy-deep py-12 text-white max-md:pb-28">
        <div class="frame grid gap-8 md:grid-cols-3">
            <div><p class="font-title text-xl">{{ $school->name }}</p><p class="mt-2">{{ $school->address }}<br>{{ $school->city }}</p></div>
            <div>@if ($school->phone)<p>Téléphone : {{ $school->phone }}</p>@endif @if ($school->email)<p>E-mail : {{ $school->email }}</p>@endif @if ($school->whatsapp)<a class="inline-flex min-h-11 items-center text-white" href="https://wa.me/{{ preg_replace('/\D/', '', $school->whatsapp) }}" rel="noopener">Écrire sur WhatsApp</a>@endif</div>
            <div><a class="flex min-h-11 items-center text-white" href="{{ route('login') }}">Espace étudiants, parents et personnel</a><p class="text-sm">Un document à contrôler ? Scannez son code QR.</p></div>
        </div>
    </footer>
    <a href="#preinscription" data-sticky class="btn btn-accent fixed inset-x-4 bottom-4 z-20 border-2 border-navy md:hidden">Se préinscrire</a>
</x-layouts.base>
