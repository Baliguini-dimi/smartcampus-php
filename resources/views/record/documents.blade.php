<x-layouts.app title="Mes documents">
    <form method="post" action="{{ route('record.certificate') }}" class="mb-5">@csrf
        <button class="btn btn-main">Demander mon certificat de scolarité</button>
    </form>
    @include('record.partials.documents')

    @if ($guardians->isNotEmpty())
        <section class="sheet mt-8">
            <h2>Accès de vos parents</h2>
            <p class="mb-3">Un accès ouvert permet de lire vos notes, absences, frais et documents. Jamais vos annonces ni vos messages.</p>
            <ul>
                @foreach ($guardians as $guardian)
                    <li class="flex flex-wrap items-center justify-between gap-3 border-b border-line py-3">
                        <span><strong>{{ $guardian->user->name }}</strong>@if ($guardian->relation), {{ $guardian->relation }}@endif<br>
                            <x-status :tone="$guardian->granted_at ? 'good' : null">{{ $guardian->granted_at ? 'Accès ouvert' : 'Accès fermé' }}</x-status></span>
                        @if ($student->isAdult())
                            <form method="post" action="{{ route('record.access') }}" data-confirm="{{ $guardian->granted_at ? 'Fermer cet accès ?' : 'Ouvrir cet accès ?' }}">@csrf
                                <input type="hidden" name="guardian_id" value="{{ $guardian->id }}">
                                <input type="hidden" name="open" value="{{ $guardian->granted_at ? 0 : 1 }}">
                                <button class="btn btn-line btn-small">{{ $guardian->granted_at ? 'Fermer' : 'Ouvrir' }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
            @unless ($student->isAdult())<p class="hint mt-2">Avant 18 ans, la scolarité gère ces accès.</p>@endunless
        </section>
    @endif
</x-layouts.app>
