@props(['steps', 'isVerified'])
@php($next = collect($steps)->search(fn ($step) => ! $step['done']))
<section class="sheet" aria-labelledby="first-steps">
    <h2 id="first-steps">Préparer votre école</h2>
    <p>Étapes terminées : {{ collect($steps)->filter(fn ($step) => $step['done'])->count() }} sur {{ count($steps) }}</p>
    <ol class="mt-3 divide-y divide-line">
        @foreach ($steps as $index => $step)
            <li class="flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-1 py-2">
                @if ($step['done'])<span>{{ $step['label'] }}</span><x-status tone="good">Fait</x-status>
                @else<a href="{{ route($step['route']) }}" class="inline-flex min-h-11 items-center {{ $index === $next ? 'font-bold' : '' }}">{{ $step['label'] }}</a><span class="text-sm">{{ $index === $next ? 'À faire maintenant' : 'À faire' }}</span>@endif
            </li>
        @endforeach
    </ol>
    @unless ($isVerified)<p class="hint mt-3">Votre page publique et ses préinscriptions ouvriront quand SmartCampus aura vérifié l’école. Tout le reste fonctionne déjà.</p>@endunless
</section>
