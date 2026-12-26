<x-layouts.app title="Relance" :back="route('arrears.index')">
    <section class="sheet">
        <h2>{{ $reminder->enrolment->student->fullName() }}</h2>
        <p class="mb-4 border-l-4 border-line bg-mist px-4 py-3 whitespace-pre-line">{{ $message }}</p>
        @if ($link)
            <a class="btn btn-main" href="{{ $link }}" target="_blank" rel="noopener noreferrer">Ouvrir WhatsApp</a>
            <p class="hint">Le message n’est pas envoyé automatiquement : relisez-le, puis envoyez-le depuis WhatsApp.</p>
        @else
            <p>Aucun numéro utilisable pour cet étudiant.</p>
        @endif
    </section>
</x-layouts.app>
