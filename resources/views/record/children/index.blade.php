<x-layouts.app title="Suivi">
    @forelse ($links as $link)
        <a href="{{ route('children.show', $link->student) }}" class="sheet mb-3 flex min-h-14 items-center justify-between gap-3">
            <strong>{{ $link->student->fullName() }}</strong><span>{{ $link->student->matricule }}</span>
        </a>
    @empty
        <x-empty title="Aucun dossier ouvert"><p>L’accès à un dossier est ouvert par l’étudiant majeur, ou par la scolarité pour un mineur.</p></x-empty>
    @endforelse
</x-layouts.app>
