<x-layouts.app title="Préinscriptions">
    <x-demo-note route="applications.update" />
    <form method="get" class="mb-6 flex flex-wrap items-end gap-3">
        <x-field name="status" label="Statut" :options="$statuses" empty="Tous" :value="$status?->value" />
        <button class="btn btn-line">Filtrer</button>
    </form>

    @forelse ($applications as $application)
        <article class="sheet mb-4">
            <h2>{{ mb_strtoupper($application->last_name) }} {{ $application->first_names }}</h2>
            <p>{{ $application->program->name }}. Référence {{ $application->reference }}, reçue le {{ $application->created_at->format('d/m/Y') }}.</p>
            <p>Téléphone : <a href="tel:{{ $application->phone }}">{{ $application->phone }}</a> {{ $application->email }}</p>
            @if ($application->last_diploma)<p>Dernier diplôme : {{ $application->last_diploma }}</p>@endif
            @if ($application->message)<p class="whitespace-pre-line">{{ $application->message }}</p>@endif
            @if ($application->student)
                <p class="mt-3"><x-status tone="good">Inscrite</x-status> <a href="{{ route('students.show', $application->student) }}" class="inline-flex min-h-11 items-center">Ouvrir le dossier {{ $application->student->matricule }}</a></p>
            @else
            @if ($application->canBeEnrolled())<p class="mt-3"><a href="{{ route('students.create', ['preinscription' => $application->id]) }}" class="btn btn-main">Inscrire cet étudiant</a></p>@endif
            <form method="post" action="{{ route('applications.update', $application) }}" class="mt-3 flex flex-wrap items-end gap-3">@csrf @method('put')
                <label class="label">Statut
                    <select name="status" class="input">@foreach ($statuses as $key => $text)<option value="{{ $key }}" @selected($application->status->value === $key)>{{ $text }}</option>@endforeach</select>
                </label>
                <button class="btn btn-line">Enregistrer</button>
            </form>
            @endif
        </article>
    @empty
        <x-empty title="Aucune préinscription." />
    @endforelse
    {{ $applications->links() }}
</x-layouts.app>
