<x-layouts.app title="Annonces">
    @if ($canPublish)
        <x-slot:actions><a href="{{ route('announcements.create') }}" class="btn btn-main">Publier une annonce</a></x-slot:actions>
    @endif

    @forelse ($announcements as $announcement)
        <article class="sheet mb-4">
            <h2>{{ $announcement->title }}</h2>
            @if ($announcement->is_urgent)<p><x-status tone="bad">Urgent</x-status></p>@endif
            <p class="hint mb-3">
                {{ $announcement->published_at?->format('d/m/Y') }}, {{ $announcement->author?->name ?? 'L’école' }}.
                Pour : {{ $audiences[$announcement->audience] ?? $announcement->audience }}{{ $announcement->program ? ', '.$announcement->program->name : '' }}{{ $announcement->group ? ', '.$announcement->group->name : '' }}{{ $announcement->is_public ? ', visible sur le site public' : '' }}{{ $announcement->expires_on ? ', jusqu’au '.$announcement->expires_on->format('d/m/Y') : '' }}.
            </p>
            <p class="whitespace-pre-line">{{ $announcement->body }}</p>
            @if ($canPublish && ($seesAll || $announcement->author_id === auth()->id()))
                <form method="post" action="{{ route('announcements.destroy', $announcement) }}" data-confirm="Retirer cette annonce ?">@csrf @method('delete')
                    <button class="btn btn-plain">Retirer</button>
                </form>
            @endif
        </article>
    @empty
        <x-empty title="Aucune annonce pour vous." />
    @endforelse
    {{ $announcements->links() }}
</x-layouts.app>
