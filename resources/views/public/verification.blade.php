<x-layouts.base title="Vérification d’un document" class="bg-mist">
    <main id="content" class="mx-auto max-w-xl px-4 py-12">
        <div class="sheet">
            @if (! $found)
                <h1 class="text-2xl">Document inconnu</h1><p class="mt-3">Aucun document ne porte ce code. Le papier est peut-être faux, ou le code mal lu. Contactez l’école avant de l’accepter.</p>
            @else
                <h1 class="text-2xl">{{ $isValid ? 'Document authentique' : 'Document annulé' }}</h1>
                <p class="mt-2"><x-status :tone="$isValid ? 'good' : 'bad'">{{ $isValid ? 'Émis par l’école, toujours valable' : 'Émis par l’école, puis annulé : ne pas l’accepter' }}</x-status></p>
                <dl class="mt-5 space-y-2">
                    @foreach (array_filter(['Document' => $kind, 'Numéro' => $number, 'École' => $issuer, 'Au nom de' => $person, 'Montant' => $amount, 'Date' => $date]) as $label => $value)
                        <div class="flex justify-between gap-4 border-b border-line py-1"><dt>{{ $label }}</dt><dd class="text-right font-bold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p class="hint mt-4">Comparez ces lignes avec le papier.</p>
            @endif
        </div>
    </main>
</x-layouts.base>
