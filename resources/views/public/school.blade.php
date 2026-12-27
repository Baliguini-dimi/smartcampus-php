@php($cycles = ['bts' => 'BTS', 'licence' => 'Licence', 'master' => 'Master'])
@php($money = fn ($amount) => \App\Support\Money::format($amount))
<x-layouts.base title="Formations et préinscription" :description="str($school->description)->limit(150)">
    <x-slot:head>@vite('resources/js/public.js')</x-slot:head>
    @if (config('app.demo'))<p class="bg-amber px-4 py-2 text-center text-sm font-bold text-navy">Démonstration : cette école n’existe pas. <a href="{{ route('login') }}" class="text-navy">Visiter les espaces de travail</a></p>@endif

    <div class="hidden bg-navy-deep text-sm text-white md:block">
        <div class="frame flex items-center justify-between gap-6 py-1">
            <p>{{ collect([$school->address, $school->city])->filter()->join(', ') }}</p>
            <div class="flex items-center gap-6">@if ($school->phone)<span>{{ $school->phone }}</span>@endif<a href="{{ route('login') }}" class="inline-flex min-h-11 items-center text-white">Mon espace</a></div>
        </div>
    </div>
    <header class="sticky top-0 z-20 border-b border-line bg-white">
        <div class="frame flex min-h-16 items-center justify-between gap-4 py-2 md:min-h-20">
            <a href="{{ route('public.school', $school) }}" class="flex min-h-11 items-center gap-3 font-title text-lg leading-tight text-navy no-underline md:text-xl"><span class="tile max-md:hidden"><x-icon name="school" class="size-6" /></span>{{ $school->name }}</a>
            <nav aria-label="Site de l’école" class="flex items-center gap-6 font-bold">
                @foreach (array_filter(['formations' => 'Formations', 'campus' => is_file(public_path('photos/team.webp')) ? 'Campus' : null, 'questions' => 'Questions']) as $anchor => $label)<a href="#{{ $anchor }}" class="hidden min-h-11 items-center text-navy no-underline hover:underline md:inline-flex">{{ $label }}</a>@endforeach
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center whitespace-nowrap text-navy md:hidden">Mon espace</a>
                <a href="#preinscription" class="btn btn-accent btn-fill max-md:hidden">Se préinscrire</a>
            </nav>
        </div>
    </header>

    <main id="content" class="overflow-x-clip">
        <section class="relative overflow-hidden bg-navy text-white">
            {{-- The next photos are only addresses: resources/js/public.js loads them once the page is there. --}}
            @php($slides = collect(['team' => '50% 20%', 'study' => '50% 35%'])->filter(fn ($position, $name) => is_file(public_path('photos/hero.webp')) && is_file(public_path("photos/$name.webp")))->map(fn ($position, $name) => ["/photos/$name.webp?v=".filemtime(public_path("photos/$name.webp")), $position])->values())
            <div class="absolute inset-0 isolate overflow-clip" data-slides="{{ $slides->toJson() }}"><x-photo name="hero" eager class="absolute inset-0 size-full object-[70%_50%]"><x-drawing.courtyard class="absolute inset-y-0 right-6 h-full w-2/5 max-lg:hidden" /></x-photo></div>
            @if (is_file(public_path('photos/hero.webp')))<div class="veil"></div>@endif
            <div class="frame relative pb-32 pt-16 md:pb-44 md:pt-28">
                <h1 class="intro max-w-2xl text-4xl text-white md:text-6xl lg:text-7xl">Du BTS au master, à {{ $school->city ?? 'Abidjan' }}</h1>
                <p class="intro intro-2 mt-5 max-w-lg text-lg md:text-xl">{{ $school->description }}</p>
                <div class="intro intro-3 mt-8 flex flex-wrap gap-3"><a href="#preinscription" class="btn btn-accent btn-fill">Se préinscrire</a><a href="#formations" class="btn btn-fill btn-fill-amber bg-white text-navy">Voir les formations</a></div>
            </div>
            <button type="button" data-slides-pause hidden class="absolute bottom-24 right-4 z-10 flex size-11 items-center justify-center rounded-full border-2 border-white bg-navy-deep text-white md:right-8" aria-label="Mettre le diaporama en pause">
                <svg viewBox="0 0 24 24" class="size-5 fill-current" aria-hidden="true"><path data-icon="pause" d="M7 5h3.5v14H7zM13.5 5H17v14h-3.5z" /><path data-icon="play" d="M8 5l11 7-11 7z" hidden /></svg>
            </button>
        </section>

        <section aria-label="Informations pratiques" class="relative z-10 -mt-20">
            <dl class="frame grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-4">
                @foreach (array_filter([
                    ['calendar', 'Rentrée', $year?->starts_on->translatedFormat('j F Y')],
                    ['book', 'Diplômes préparés', $programs->pluck('cycle.value')->unique()->map(fn ($cycle) => $cycles[$cycle])->join(', ', ' et ')],
                    ['school', 'Campus', $school->address ?? $school->city],
                    ['cash', 'Scolarité annuelle', $lowestFee ? 'à partir de '.$money($lowestFee) : null],
                ], fn ($fact) => filled($fact[2])) as [$icon, $label, $value])
                    <div class="sheet flip {{ $loop->even ? 'intro-down' : 'intro' }} intro-{{ $loop->iteration + 1 }} !p-4 md:!p-6"><span class="tile mb-4"><x-icon :name="$icon" class="size-6" /></span><dt class="text-sm">{{ $label }}</dt><dd class="font-bold text-navy md:text-lg">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </section>

        <section class="py-section">
            <div class="frame grid items-center gap-10 md:grid-cols-2 lg:gap-16">
                <div class="grid grid-cols-2 items-center gap-3 md:gap-5">
                    <div class="page-corner zoom" data-enter="left"><x-photo name="study" class="h-44 w-full md:h-[30rem]" alt="Étudiant devant un ordinateur portable, dans une salle de cours"><x-drawing.notebook class="block w-full" /></x-photo></div>
                    <div class="space-y-3 md:space-y-5">
                        <div class="page-corner zoom max-md:hidden" data-enter="down"><x-photo name="campus" class="h-32 w-full md:h-56" alt="Immeuble à façade vitrée"><x-drawing.board class="block h-40 w-full bg-navy md:h-52" /></x-photo></div>
                        <div class="page-corner zoom" data-enter="up"><x-photo name="talk" class="h-44 w-full md:h-56" alt="Exposé devant une classe"><x-drawing.desk class="block h-44 w-full md:h-44" preserveAspectRatio="xMidYMid slice" /></x-photo></div>
                    </div>
                </div>
                <div data-enter="right">
                    <h2 class="text-3xl md:text-5xl">Suivre ses études sans attendre au guichet</h2>
                    <p class="mt-5 text-lg">Chaque étudiant retrouve sur son téléphone ce qui le concerne, au même endroit.</p>
                    <ul class="mt-6 space-y-5">
                        @foreach ([['calendar', 'Emploi du temps et absences', 'Les cours déplacés ou annulés sont signalés.'], ['cash', 'Notes et frais', 'Les notes publiées, et ce qui reste à payer.'], ['stamp', 'Documents vérifiables', 'Relevés et certificats portent un code que tout employeur peut contrôler.']] as [$icon, $label, $text])
                            <li class="flex gap-4"><span class="tile"><x-icon :name="$icon" class="size-6" /></span><p><strong class="block text-lg text-navy">{{ $label }}</strong>{{ $text }}</p></li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        @if ($students)
            <section aria-label="L’école en chiffres" class="relative overflow-clip bg-navy text-white">
                <x-photo name="life-5" class="absolute inset-x-0 -top-[15%] h-[130%] w-full" data-drift />
                <div class="veil"></div>
                <dl class="frame relative grid grid-cols-2 gap-x-4 gap-y-6 py-8 md:grid-cols-4 md:gap-8 md:py-20">
                    @foreach (array_filter([['people', $students, 'étudiants cette année'], ['pen', $teachers, 'enseignants'], ['book', $programs->count(), 'formations'], ['school', $programs->sum('capacity'), 'places']], fn ($fact) => $fact[1]) as [$icon, $value, $label])
                        <div class="flip flex flex-col items-center text-center" data-enter="up"><span class="tile mb-3 max-md:hidden"><x-icon :name="$icon" class="size-6" /></span><dt class="order-last">{{ $label }}</dt><dd class="num font-title text-4xl md:text-5xl" data-count="{{ $value }}">{{ number_format($value, 0, ',', ' ') }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section id="formations" class="scroll-mt-20 bg-mist py-section">
            <div class="frame">
                <h2 class="text-3xl md:text-5xl">Les formations</h2>
                <p class="mt-4 max-w-xl text-lg">Les frais affichés sont ceux d’un étudiant non affecté.</p>
                <ul class="mt-6 grid gap-3 md:mt-10 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
                    @foreach ($programs as $program)
                        <li class="page-corner flex flex-col border border-line bg-white max-md:flex-row" data-enter="up">
                            <div class="zoom flex overflow-hidden max-md:w-28 max-md:shrink-0"><x-photo name="card-{{ $loop->index % 8 + 1 }}" class="w-full md:h-52"><span class="flex items-center justify-center w-full bg-navy text-amber md:h-52"><x-icon name="book" class="size-12" /></span></x-photo></div>
                            <div class="flex min-w-0 flex-1 flex-col px-4 py-3 md:p-6">
                                <p class="text-sm font-bold">{{ $cycles[$program->cycle->value] }}, {{ $program->levels->count() }} {{ $program->levels->count() > 1 ? 'années' : 'année' }}{{ $program->capacity ? ", {$program->capacity} places" : '' }}</p>
                                <h3 class="mt-1 text-lg md:text-2xl">{{ $program->name }}</h3>
                                <p class="mt-2 max-md:hidden">{{ $program->description }}</p>
                                <div class="mt-auto pt-1 md:pt-3">
                                    <p class="num font-bold text-navy">{{ $program->levels->min('annual_fee') ? $money($program->levels->min('annual_fee')).' par an' : 'Frais sur demande' }}</p>
                                    <details><summary class="flex min-h-11 items-center text-navy-light underline">Frais par niveau</summary>
                                        <dl class="space-y-2 pb-2">@foreach ($program->levels as $level)<div class="flex justify-between gap-3 text-sm"><dt>{{ $level->name }}</dt><dd class="num font-bold whitespace-nowrap">{{ $money($level->annual_fee) }}</dd></div>@endforeach</dl></details>
                                </div>
                            </div>
                        </li>
                    @endforeach
                    <li class="page-corner flex flex-col justify-center bg-navy p-8 text-white max-md:hidden" data-enter="up"><h3 class="text-2xl text-white">Vous hésitez ?</h3><p class="mt-3">Envoyez une demande : la scolarité vous rappelle et vous aide à choisir. Rien à payer à cette étape.</p><a href="#preinscription" class="btn btn-accent btn-fill mt-6 self-start">Se préinscrire</a></li>
                </ul>
            </div>
        </section>

        @if (is_file(public_path('photos/team.webp')))
            <section id="campus" class="scroll-mt-20 py-section">
                <div class="frame">
                    <div class="page-corner zoom" data-enter="up"><x-photo name="team" class="h-44 w-full object-[50%_20%] md:h-[30rem]" alt="Groupe d’étudiants en costume bleu, dans un amphithéâtre" /></div>
                    <h2 class="mt-8 text-3xl md:mt-20 md:text-5xl">La vie sur le campus</h2>
                    <div class="mt-6 columns-2 md:mt-10 gap-3 md:columns-3 md:gap-5">
                        @foreach (['life-1' => ['Entraînement de football', 'h-28 md:h-64'], 'life-4' => ['Cours en amphithéâtre', 'h-40 md:h-96'], 'life-3' => ['Étudiants pendant un cours', 'h-52 md:h-96 max-md:hidden'], 'life-5' => ['Bâtiment à façade vitrée', 'h-36 md:h-64 max-md:hidden'], 'life-6' => ['Cérémonie de remise des diplômes', 'h-40 md:h-64'], 'faq' => ['Exposé jugé par un jury', 'h-28 md:h-96']] as $photo => [$alt, $size])
                            @continue(! is_file(public_path("photos/$photo.webp")))
                            <div class="page-corner zoom mb-3 break-inside-avoid md:mb-5" data-enter="up"><x-photo :name="$photo" :alt="$alt" class="w-full {{ $size }}" /><span class="zoom-label" aria-hidden="true">{{ $alt }}</span></div>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        <section id="preinscription" class="scroll-mt-20 bg-navy py-section text-white">
            <div class="frame grid gap-10 md:grid-cols-[1.2fr_1fr]">
                <div class="page-corner bg-white text-ink" data-enter="left"><div class="bg-accent px-5 py-5 md:px-8"><h2 class="text-2xl">{{ session('application') ? 'Demande envoyée' : ($school->isExpired() ? 'Préinscriptions fermées' : 'Demander une place') }}</h2></div><div class="p-5 md:p-8">
                    @if (session('application'))
                        <div role="status"><p>Gardez cette référence : <strong>{{ session('application') }}</strong>. La scolarité vous répond par téléphone.</p></div>
                    @elseif ($school->isExpired())
                        <p>Contactez l’école directement.</p>
                    @else
                        <x-flash />
                        <form method="post" action="{{ route('public.apply', $school) }}" class="grid gap-4 md:grid-cols-2">@csrf
                            <div class="md:col-span-2"><x-field name="program_id" label="Filière" :options="$programs->mapWithKeys(fn ($program) => [$program->id => $cycles[$program->cycle->value].' '.$program->name])" empty="Choisir" required /></div>
                            <x-field name="last_name" label="Nom" autocomplete="family-name" required /><x-field name="first_names" label="Prénoms" autocomplete="given-name" required />
                            <x-field name="phone" label="Téléphone" type="tel" autocomplete="tel" required /><x-field name="email" label="E-mail" type="email" autocomplete="email" />
                            <div class="md:col-span-2"><x-field name="last_diploma" label="Dernier diplôme ou classe" /></div>
                            <div hidden><label>Ne pas remplir <input name="website" tabindex="-1" autocomplete="off"></label></div>
                            <label class="flex items-start gap-3 md:col-span-2"><input type="checkbox" name="consent" value="1" required class="mt-1 size-5 shrink-0 accent-navy"><span>J’accepte que l’école utilise ces informations pour étudier ma demande. Je peux les faire corriger ou supprimer.</span></label>
                            <button class="btn btn-main md:col-span-2">Envoyer la demande</button>
                        </form>
                    @endif
                </div></div>
                <div class="md:py-8" data-enter="up">
                    <h2 class="text-3xl text-white md:text-5xl">Ce qu’il faudra apporter</h2>
                    <p class="mt-4">La préinscription ne demande aucune pièce et aucun paiement. Si la place est accordée, préparez :</p>
                    <ul class="mt-6 space-y-3 md:space-y-4">@foreach (['une pièce d’identité, ivoirienne ou étrangère', 'le dernier diplôme ou l’attestation de réussite', 'les relevés de notes de la dernière année', 'la fiche d’affectation, pour les étudiants affectés par l’État'] as $piece)<li class="flex items-center gap-4"><span class="tile"><x-icon name="file" class="size-6" /></span>{{ $piece }}</li>@endforeach</ul>
                </div>
            </div>
        </section>

        <section id="questions" class="scroll-mt-20 py-section">
            <div class="frame">
                <h2 class="text-3xl md:text-5xl">Questions fréquentes</h2>
                <div class="mt-6 grid items-start gap-3 md:mt-10 md:grid-cols-2 md:gap-4">
                    @foreach ([
                        'Peut-on payer en plusieurs fois ?' => 'Oui. Le nombre de tranches dépend du niveau, et les dates sont données à l’inscription. Chaque versement donne un reçu numéroté.',
                        'Quelle différence entre affecté et non affecté ?' => 'Un étudiant affecté est orienté par l’État, qui prend en charge une partie des frais. Un étudiant non affecté s’inscrit directement et paie la scolarité affichée.',
                        'Un diplôme étranger est-il accepté ?' => 'La demande est étudiée avec les relevés de notes. Une équivalence peut être demandée avant l’inscription définitive.',
                        'Les parents peuvent-ils suivre les notes ?' => 'Oui, pour un étudiant mineur. Un étudiant majeur choisit lui-même d’ouvrir ou de fermer cet accès.',
                    ] as $question => $answer)
                        <details class="sheet fold group !py-2" data-enter="up"><summary class="flex min-h-14 list-none items-center justify-between gap-4 text-lg font-bold text-navy">{{ $question }}<span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent text-2xl leading-none transition-transform duration-300 group-open:rotate-45">+</span></summary><p class="pb-4 pt-1">{{ $answer }}</p></details>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($year || $news->isNotEmpty())
            <section class="bg-mist py-section">
                <div class="frame grid gap-10 md:grid-cols-2">
                    @if ($year)<div data-enter="left"><h2 class="text-3xl md:text-4xl">Dates de l’année {{ $year->label }}</h2><dl class="mt-5 border-t-2 border-navy">@foreach ($year->semesters as $semester)<div class="border-b border-line py-3"><dt class="font-bold">Semestre {{ $semester->number }}</dt><dd>du {{ $semester->starts_on->translatedFormat('j F Y') }} au {{ $semester->ends_on->translatedFormat('j F Y') }}</dd></div>@endforeach</dl></div>@endif
                    @if ($news->isNotEmpty())<div data-enter="right"><h2 class="text-3xl md:text-4xl">Annonces</h2><ul class="mt-5 border-t-2 border-navy">@foreach ($news as $item)<li class="border-b border-line py-3"><p class="font-bold">{{ $item->title }}</p><p class="max-md:line-clamp-2">{{ $item->body }}</p><p class="text-sm">{{ $item->published_at->translatedFormat('j F Y') }}</p></li>@endforeach</ul></div>@endif
                </div>
            </section>
        @endif
    </main>

    <footer class="bg-navy-deep py-10 text-white max-md:pb-28 md:py-14">
        <div class="frame grid gap-8 md:grid-cols-4">
            <div class="md:col-span-2"><p class="font-title text-2xl">{{ $school->name }}</p><p class="mt-3 max-w-sm">{{ $school->description }}</p></div>
            <div><p class="font-title text-lg text-amber">Nous trouver</p><p class="mt-3">{{ $school->address }}<br>{{ $school->city }}</p>@if ($school->phone)<p>{{ $school->phone }}</p>@endif @if ($school->email)<p>{{ $school->email }}</p>@endif @if ($school->whatsapp)<a class="inline-flex min-h-11 items-center text-white" href="https://wa.me/{{ preg_replace('/\D/', '', $school->whatsapp) }}" rel="noopener">Écrire sur WhatsApp</a>@endif</div>
            <div><p class="font-title text-lg text-amber">Liens utiles</p><a class="mt-1 flex min-h-11 items-center text-white" href="#formations">Formations</a><a class="flex min-h-11 items-center text-white" href="{{ route('login') }}">Espace étudiants, parents et personnel</a><p class="text-sm">Un document à contrôler ? Scannez son code QR.</p></div>
            <p class="flex items-center gap-3 border-t border-navy-light pt-6 text-sm md:col-span-4"><x-logo small class="h-8" /><a href="{{ route('home') }}" class="inline-flex min-h-11 items-center text-white">Espaces de travail gérés avec SmartCampus</a></p>
        </div>
    </footer>
    <a href="#preinscription" data-sticky class="btn btn-accent fixed inset-x-4 bottom-4 z-20 border-2 border-navy md:hidden">Se préinscrire</a>
</x-layouts.base>
