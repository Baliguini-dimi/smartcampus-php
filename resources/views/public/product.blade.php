@php($money = fn ($amount) => \App\Support\Money::format($amount))
@php($isDemo = config('app.demo'))
@php($start = $isDemo ? ['Visiter la démonstration', route('login')] : ['Ouvrir une école', route('signup.create')])
@php($days = config('billing.trial_days'))
{{-- A screen of the demo, with its phone version when there is one. --}}
@php($screen = function (string $name, string $alt, ?string $mobile = null, bool $eager = false) {
    $address = fn ($file) => "/screens/$file.webp?v=".filemtime(public_path("screens/$file.webp"));
    [$width, $height] = getimagesize(public_path("screens/$name.webp"));

    return new \Illuminate\Support\HtmlString(($mobile ? '<picture><source media="(max-width: 767px)" srcset="'.$address($mobile).'" width="640" height="1280">' : '')
        .'<img src="'.$address($name).'" width="'.$width.'" height="'.$height.'" alt="'.e($alt).'" class="block h-auto w-full" '.($eager ? 'fetchpriority="high"' : 'loading="lazy" decoding="async"').'>'.($mobile ? '</picture>' : ''));
})
<x-layouts.base title="Gérer une école supérieure privée" description="Inscriptions, notes, délibérations, paiements et absences d’une école supérieure privée, au même endroit. {{ $days }} jours d’essai.">
    <x-slot:head>@vite('resources/js/public.js')</x-slot:head>
    @if ($isDemo)<p class="bg-amber px-4 py-2 text-center text-sm font-bold text-navy">Démonstration : les écoles, les personnes et les notes sont fictives.</p>@endif

    <header class="sticky top-0 z-20 border-b border-line bg-white">
        <div class="frame flex min-h-16 items-center justify-between gap-4 py-2 md:min-h-20">
            <a href="{{ route('home') }}" class="flex min-h-11 items-center gap-3 font-title text-xl text-navy no-underline md:text-2xl"><x-logo class="h-10 md:h-12" />SmartCampus</a>
            <nav aria-label="Site de SmartCampus" class="flex items-center gap-6 font-bold">
                @foreach (['metiers' => 'Métiers', 'logiciel' => 'Logiciel', 'prix' => 'Prix', 'questions' => 'Questions'] as $anchor => $label)<a href="#{{ $anchor }}" class="hidden min-h-11 items-center text-navy no-underline hover:underline lg:inline-flex">{{ $label }}</a>@endforeach
                <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center whitespace-nowrap text-navy {{ $isDemo ? 'md:hidden' : '' }}">{{ $isDemo ? 'Visiter' : 'Se connecter' }}</a>
                <a href="{{ $start[1] }}" class="btn btn-accent btn-fill max-md:hidden">{{ $start[0] }}</a>
            </nav>
        </div>
    </header>

    <main id="content" class="overflow-x-clip">
        <section class="bg-navy text-white">
            <div class="frame grid items-center gap-10 pb-14 pt-12 md:pb-24 md:pt-20 lg:grid-cols-[1fr_1.25fr] lg:gap-14">
                <div>
                    <h1 class="intro text-4xl text-white md:text-5xl xl:text-6xl">Gérez votre école du BTS au master, sans cahiers dispersés</h1>
                    <p class="intro intro-2 mt-5 max-w-lg text-lg">Inscriptions, notes, délibérations, paiements et absences, au même endroit. Chacun ouvre son espace depuis un ordinateur ou un téléphone.</p>
                    <div class="intro intro-3 mt-8 flex flex-wrap gap-3"><a href="{{ $start[1] }}" class="btn btn-accent btn-fill">{{ $start[0] }}</a><a href="#prix" class="btn btn-fill btn-fill-amber bg-white text-navy">Voir les prix</a></div>
                    <p class="intro intro-4 mt-5 text-sm">{{ $isDemo ? 'Sans mot de passe : choisissez un métier et entrez.' : "$days jours d’essai, sans moyen de paiement." }}</p>
                </div>
                <div class="intro intro-3 relative pb-10 max-md:mx-auto max-md:max-w-64 max-md:pb-0 md:pr-12">
                    <div class="screen max-md:hidden">{{ $screen('direction', 'Accueil de la direction : étudiants inscrits, montant encaissé, retards de paiement et tâches à faire', eager: true) }}</div>
                    <div class="screen screen-phone md:absolute md:bottom-0 md:right-0 md:w-[24%]">{{ $screen('notes', 'Notes d’un étudiant sur son téléphone : moyennes délibérées et notes publiées', eager: true) }}</div>
                </div>
            </div>
        </section>

        <section id="metiers" class="scroll-mt-20 py-section">
            <div class="frame grid gap-10 lg:grid-cols-[1fr_1.4fr] lg:gap-16">
                <div>
                    <h2 class="text-3xl md:text-5xl" data-enter="left">Chaque métier a son espace</h2>
                    <p class="mt-5 text-lg" data-enter="left">Une personne ne voit que ce que son rôle permet : un enseignant ses cours, un parent son enfant, un étudiant son dossier.</p>
                    <div class="page-corner zoom mt-8" data-enter="up"><x-photo name="team" class="h-52 w-full object-[50%_20%] md:h-80" alt="Groupe d’étudiants en costume bleu, dans un amphithéâtre"><x-drawing.desk class="block h-52 w-full bg-navy" /></x-photo></div>
                </div>
                <dl class="border-t-2 border-navy">
                    @foreach ([
                        ['school', 'Direction', 'Suit les inscrits, l’argent encaissé et les retards. Valide les notes et préside les délibérations.'],
                        ['inbox', 'Scolarité', 'Étudie les préinscriptions, inscrit les étudiants, crée les groupes et l’emploi du temps.'],
                        ['cash', 'Comptabilité', 'Encaisse, remet un reçu numéroté, relance les retards et ferme la caisse chaque jour.'],
                        ['pen', 'Enseignants', 'Font l’appel et saisissent les notes, même quand la connexion coupe pendant la saisie.'],
                        ['book', 'Étudiants', 'Consultent leurs notes, leur emploi du temps, leurs absences et ce qui reste à payer.'],
                        ['people', 'Parents', 'Suivent un enfant mineur. Un étudiant majeur choisit d’ouvrir cet accès ou non.'],
                    ] as [$icon, $label, $text])
                        <div class="flip flex gap-4 border-b border-line py-4 md:gap-6 md:py-5" data-enter="right"><span class="tile"><x-icon :name="$icon" class="size-6" /></span><div><dt class="font-title text-xl text-navy">{{ $label }}</dt><dd class="mt-1">{{ $text }}</dd></div></div>
                    @endforeach
                </dl>
            </div>
        </section>

        <section id="logiciel" class="scroll-mt-20 bg-mist py-section">
            <div class="frame">
                <h2 class="max-w-3xl text-3xl md:text-5xl">Le logiciel, tel que vos équipes le verront</h2>
                <p class="mt-4 text-lg">Écrans de la démonstration. L’école et les personnes sont fictives.</p>
                <div class="mt-10 space-y-14 md:mt-16 md:space-y-24">
                    <div class="grid items-center gap-6 lg:grid-cols-[1.7fr_1fr] lg:gap-12">
                        <div class="screen max-md:mx-auto max-md:max-w-72" data-enter="left">{{ $screen('saisie', 'Liste des notes d’une interrogation, un étudiant par ligne', 'saisie-mobile') }}</div>
                        <div data-enter="right" class="max-lg:order-first"><h3 class="text-2xl md:text-3xl">De la note au relevé</h3><p class="mt-4 text-lg">L’enseignant saisit, puis le responsable de filière ou la direction valide et publie. Les moyennes, les crédits et les rattrapages sont calculés avec les règles de votre école.</p><p class="mt-3">Chaque relevé porte un code QR : un employeur vérifie en un instant qu’il est authentique.</p></div>
                    </div>
                    <div class="grid items-center gap-6 lg:grid-cols-[1fr_1.7fr] lg:gap-12">
                        <div data-enter="left"><h3 class="text-2xl md:text-3xl">Chaque franc a son reçu</h3><p class="mt-4 text-lg">Espèces, virement, Wave, Orange Money, MTN ou Moov : la comptabilité enregistre le versement et le reste à payer se met à jour.</p><p class="mt-3">Une annulation doit être confirmée par une deuxième personne et reste dans le journal.</p></div>
                        <div class="screen max-md:mx-auto max-md:max-w-72" data-enter="right">{{ $screen('paiements', 'Derniers encaissements : numéro de reçu, étudiant, date, moyen de paiement et montant', 'paiements-mobile') }}</div>
                    </div>
                    <div class="grid items-center gap-6 lg:grid-cols-[1fr_1fr] lg:gap-12">
                        <div class="screen screen-phone mx-auto w-full max-w-64" data-enter="up">{{ $screen('frais', 'Frais d’un étudiant sur son téléphone : total, montant payé, reste et dates des tranches') }}</div>
                        <div data-enter="right" class="max-lg:order-first"><h3 class="text-2xl md:text-3xl">Moins de files au guichet</h3><p class="mt-4 text-lg">L’étudiant trouve seul son reste à payer, ses notes et son prochain cours. Il n’y a rien à installer : une adresse suffit.</p><p class="mt-3">L’emploi du temps et les notes déjà ouverts restent lisibles sans réseau.</p></div>
                    </div>
                </div>
                @if ($example)<p class="mt-12"><a href="{{ route('public.school', $example) }}" class="btn btn-line">Voir le site public d’une école</a></p>@endif
            </div>
        </section>

        <section id="prix" class="scroll-mt-20 bg-navy py-section text-white" x-data="pricing">
            <div class="frame grid gap-10 lg:grid-cols-2 lg:gap-16">
                <div data-enter="left">
                    <h2 class="text-3xl text-white md:text-5xl">Un prix par étudiant inscrit</h2>
                    <p class="mt-6"><span class="num font-title text-5xl text-amber md:text-7xl">{{ $money($prices['student']) }}</span><span class="mt-2 block text-lg">par étudiant et par an</span></p>
                    <ul class="mt-8 divide-y divide-navy-light border-y border-navy-light">
                        <li class="py-3">Minimum de {{ $prices['minimum'] }} étudiants, soit {{ $money($prices['minimum'] * $prices['student']) }} par an.</li>
                        <li class="py-3">Mise en service : {{ $money($prices['setup']) }}, la première année seulement. Elle comprend l’import des étudiants et la formation.</li>
                        <li class="py-3">Tous les espaces sont compris. Le personnel, les enseignants et les parents ne sont pas comptés.</li>
                        <li class="py-3">{{ $days }} jours d’essai avant de payer.</li>
                    </ul>
                    <p class="mt-4 text-sm">Prix hors taxes éventuelles.</p>
                </div>
                <div class="page-corner bg-white p-5 text-ink md:p-8" data-enter="right">
                    <h3 class="text-2xl">Calculer pour votre école</h3>
                    <div class="mt-5">
                        <label for="students" class="label">Nombre d’étudiants inscrits</label>
                        <input id="students" type="number" inputmode="numeric" min="1" max="20000" value="300" class="input num text-xl font-bold" x-model.number="students">
                        <input type="range" min="50" max="3000" step="10" value="300" aria-label="Nombre d’étudiants inscrits, curseur" class="mt-3 h-11 w-full accent-navy" x-model.number="students">
                        <p class="hint min-h-6" aria-live="polite"><span x-cloak x-show="isMinimum">Le minimum de {{ $prices['minimum'] }} étudiants s’applique.</span></p>
                    </div>
                    <dl class="mt-2 border-t-2 border-navy" aria-live="polite">
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 border-b border-line py-3"><dt class="font-bold">Première année</dt><dd class="num font-title text-2xl text-navy" x-text="firstYear">{{ $money(300 * $prices['student'] + $prices['setup']) }}</dd></div>
                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 border-b border-line py-3"><dt class="font-bold">Années suivantes</dt><dd class="num font-title text-2xl text-navy" x-text="nextYears">{{ $money(300 * $prices['student']) }}</dd></div>
                        <div class="py-3"><dt class="font-bold">Première année en 3 fois, tous les 4 mois</dt><dd class="num mt-1" x-text="instalments">{{ collect(\App\Support\Money::split(300 * $prices['student'], 3))->map(fn ($part, $index) => $money($part + ($index ? 0 : $prices['setup'])))->join(', puis ') }}</dd></div>
                    </dl>
                    <a href="{{ $start[1] }}" class="btn btn-main mt-4 w-full">{{ $start[0] }}</a>
                </div>
            </div>
            <x-data :value="$prices" />
        </section>

        <section class="py-section">
            <div class="frame grid items-center gap-10 lg:grid-cols-2 lg:gap-16">
                <div class="page-corner zoom" data-enter="left"><x-photo name="study" class="h-56 w-full object-[50%_35%] md:h-[30rem]" alt="Étudiant devant un ordinateur portable, dans une salle de cours"><x-drawing.notebook class="block w-full" /></x-photo></div>
                <div>
                    <h2 class="text-3xl md:text-5xl">Commencer en trois étapes</h2>
                    <ol class="mt-6">
                        @foreach (['Ouvrez votre école' => "Un formulaire et un lien reçu par e-mail. L’essai de $days jours commence aussitôt.", 'Préparez l’année' => 'L’accueil vous guide : année, filières, groupes, puis équipe.', 'Inscrivez vos étudiants' => 'Leur espace s’ouvre, et votre site public aussi une fois l’école vérifiée.'] as $label => $text)
                            <li class="flex gap-5 border-b border-line py-5" data-enter="up"><span class="num font-title text-4xl text-navy" aria-hidden="true">{{ $loop->iteration }}</span><p><strong class="block text-xl text-navy">{{ $label }}</strong>{{ $text }}</p></li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </section>

        <section id="questions" class="scroll-mt-20 bg-mist py-section">
            <div class="frame">
                <h2 class="text-3xl md:text-5xl">Questions fréquentes</h2>
                <div class="mt-6 grid items-start gap-3 md:mt-10 md:grid-cols-2 md:gap-4">
                    @foreach ([
                        'Une autre école peut-elle voir nos données ?' => 'Non. Les données de chaque école sont séparées, et la base refuse un lien entre deux écoles. SmartCampus voit le nombre d’étudiants et l’abonnement, pas les notes ni les dossiers.',
                        'Que se passe-t-il à la fin de l’essai ?' => 'Vous gardez '.config('billing.grace_days').' jours pour payer. Ensuite, l’école passe en lecture seule. Aucune donnée n’est effacée.',
                        'Faut-il une bonne connexion ?' => 'Les pages sont légères. Un brouillon de notes ou d’appel reste sur l’appareil si le réseau coupe, et vous l’envoyez à son retour.',
                        'Les étudiants peuvent-ils payer en ligne ?' => 'Pas encore. Ils voient leur reste à payer, et la comptabilité enregistre le versement.',
                        'Peut-on garder nos règles de calcul ?' => 'Oui. Note de validation, compensation, rattrapage, poids des examens et mentions se règlent par école.',
                        'Peut-on payer l’abonnement en plusieurs fois ?' => 'Oui, en 3 tranches de 4 mois. La mise en service est dans la première.',
                    ] as $question => $answer)
                        <details class="sheet fold group !py-2" data-enter="up"><summary class="flex min-h-14 list-none items-center justify-between gap-4 text-lg font-bold text-navy">{{ $question }}<span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full bg-accent text-2xl leading-none transition-transform duration-300 group-open:rotate-45">+</span></summary><p class="pb-4 pt-1">{{ $answer }}</p></details>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="relative overflow-clip bg-navy text-white">
            <x-photo name="hero" class="absolute inset-x-0 -top-[15%] h-[130%] w-full object-[70%_50%]" data-drift />
            <div class="veil"></div>
            <div class="frame relative py-16 md:py-28"><h2 class="max-w-2xl text-3xl text-white md:text-5xl">{{ $isDemo ? 'Entrez dans une école fictive et essayez' : 'Essayez avec votre école' }}</h2><p class="mt-4 max-w-xl text-lg">{{ $isDemo ? 'Direction, enseignant ou étudiant : passez de l’un à l’autre, tout est remis en place ensuite.' : "$days jours d’essai, sans moyen de paiement." }}</p><a href="{{ $start[1] }}" class="btn btn-accent btn-fill mt-8">{{ $start[0] }}</a></div>
        </section>
    </main>

    <footer class="bg-navy-deep py-10 text-white">
        <div class="frame flex flex-wrap items-center justify-between gap-6">
            <p class="flex items-center gap-3 font-title text-xl"><x-logo class="h-10" />SmartCampus</p>
            <nav aria-label="Pied de page" class="flex flex-wrap gap-x-6"><a href="#prix" class="inline-flex min-h-11 items-center text-white">Prix</a><a href="{{ route('login') }}" class="inline-flex min-h-11 items-center text-white">Se connecter</a>@if ($example)<a href="{{ route('public.school', $example) }}" class="inline-flex min-h-11 items-center text-white">Exemple de site d’école</a>@endif</nav>
        </div>
    </footer>
</x-layouts.base>
