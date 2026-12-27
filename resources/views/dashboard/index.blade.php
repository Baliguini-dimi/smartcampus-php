<x-layouts.app title="Bonjour {{ explode(' ', $user->name)[0] }}">
    <x-slot:banner>
        <header class="page-corner relative mb-6 bg-navy text-white">
            <x-photo name="banner" eager class="object-[50%_25%] max-md:h-28 max-md:w-full md:absolute md:inset-y-0 md:right-0 md:h-full md:w-1/2" />
            <div class="relative px-5 py-6 md:w-1/2 md:px-8 md:py-12">
                <h1 class="text-3xl text-white md:text-4xl">Bonjour {{ explode(' ', $user->name)[0] }}</h1>
                <p class="mt-2">{{ ucfirst(today()->translatedFormat('l j F Y')) }}, {{ $user->school?->name }}</p>
            </div>
        </header>
    </x-slot:banner>
    <div class="space-y-6">
        @if ($steps)<x-first-steps :steps="$steps" :is-verified="$user->school->is_verified" />@endif
        @isset($figures)
            @php($icons = collect(\App\Support\Navigation::for($user))->pluck('icon', 'route'))
            <dl class="grid gap-3 sm:grid-cols-2 md:gap-5 xl:grid-cols-3">
                @foreach ($figures as $figure)
                    <div class="sheet flex items-start gap-3 !p-4">
                        <span class="tile"><x-icon :name="$icons[$figure['route']] ?? 'file'" class="size-6" /></span>
                        <div class="min-w-0"><dt class="text-sm">{{ $figure['label'] }}</dt>
                            <dd><a href="{{ route($figure['route'], $figure['query']) }}" class="num inline-flex min-h-11 items-center font-title text-xl whitespace-nowrap text-navy">{{ $figure['value'] }}</a>
                                @if ($figure['note'])<span class="block text-sm">{{ $figure['note'] }}</span>@endif</dd></div>
                    </div>
                @endforeach
            </dl>
        @endisset

        @if ($unread)
            <p><a href="{{ route('threads.index') }}" class="inline-flex min-h-11 items-center font-bold">{{ $unread }} {{ $unread > 1 ? 'messages non lus' : 'message non lu' }}</a></p>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-2">
            @isset($tasks)
                <section class="sheet">
                    <h2>À faire</h2>
                    @if ($tasks->sum('count') === 0)
                        <p>Rien en attente.</p>
                    @else
                        <ul class="divide-y divide-line">
                            @foreach ($tasks->where('count', '>', 0) as $task)
                                <li><a href="{{ route($task['route']) }}" class="flex min-h-11 items-center justify-between gap-4 py-2"><span>{{ $task['label'] }}</span><strong class="num">{{ $task['count'] }}</strong></a></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endisset

            @if ($classes->isNotEmpty())
                <section class="sheet">
                    <h2>{{ $classes->first()->date->isToday() ? 'Cours du jour' : 'Prochains cours, '.$classes->first()->date->translatedFormat('l j F') }}</h2>
                    <ul class="divide-y divide-line">
                        @foreach ($classes as $class)
                            <li class="flex gap-4 py-2">
                                <span class="num shrink-0 font-bold">{{ $class->startsAt }}<br>{{ $class->endsAt }}</span>
                                <span class="min-w-0">{{ $class->slot->course->subject->name }}<br>
                                    <span class="text-sm">{{ $class->slot->course->group->name }}@if ($class->room), {{ $class->room->name }}@endif</span>
                                    @if ($class->isCancelled())<x-status tone="bad" class="block">Annulé</x-status>@elseif ($class->status === 'moved')<x-status tone="warn" class="block">Déplacé</x-status>@endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-3"><a href="{{ route('timetable.index') }}" class="inline-flex min-h-11 items-center">Voir la semaine</a></p>
                </section>
            @endif

            {{-- After what must be done today: beside a lone block, across the page otherwise. --}}
            @if ($announcements->isNotEmpty())<div class="space-y-3 {{ isset($tasks) === $classes->isNotEmpty() ? 'lg:col-span-2' : '' }}">
            @foreach ($announcements as $announcement)
                <article class="rounded-sm border-l-4 bg-mist {{ $announcement->is_urgent ? 'border-bad' : 'border-amber' }} px-4 py-3">
                    <h2 class="font-text text-base font-bold">@if ($announcement->is_urgent)Urgent : @endif{{ $announcement->title }}</h2>
                    <p class="text-sm">{{ str($announcement->body)->limit(180) }}</p>
                </article>
            @endforeach
            </div>@endif
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-2">
            @isset($grades)
                @include('dashboard.record', ['file' => compact('grades', 'result', 'balance', 'overdue', 'next', 'missed'), 'child' => null])
            @endisset

            @isset($children)
                @forelse ($children as $file)
                    @include('dashboard.record', ['file' => $file, 'child' => $file['student']])
                @empty
                    <x-empty title="Aucun dossier accessible"><p>L’étudiant majeur doit donner son accord depuis son espace.</p></x-empty>
                @endforelse
            @endisset

            @isset($missing)<x-empty title="Dossier introuvable"><p>Votre compte n’est relié à aucun dossier. Adressez-vous à la scolarité.</p></x-empty>@endisset

            @isset($months)
                <section class="sheet"><h2>Encaissements par mois</h2><x-chart.columns :points="$months" label="Encaissements par mois, reçus annulés exclus" money /></section>
            @endisset
            @if (! empty($absences))
                <section class="sheet"><h2>Absences par semaine</h2><p class="mb-3 text-sm">Pour 100 présences attendues, retards exclus.</p><x-chart.columns :points="$absences" label="Taux d’absence par semaine" unit=" %" /></section>
            @endif
            @if (! empty($methods))
                <section class="sheet"><h2>Moyens de paiement, 30 derniers jours</h2><x-chart.bars :points="$methods" money /></section>
            @endif
            @if (! empty($programs))
                <section class="sheet"><h2>Inscrits par filière</h2><x-chart.bars :points="$programs" /></section>
            @endif
        </div>
    </div>
</x-layouts.app>
