<x-layouts.app title="Messages">
    <x-slot:actions><a href="{{ route('threads.create') }}" class="btn btn-main">Nouveau message</a></x-slot:actions>

    @forelse ($threads as $thread)
        @php($mine = $thread->members->firstWhere('user_id', $userId))
        <a href="{{ route('threads.show', $thread) }}" class="flex min-h-14 flex-wrap items-center justify-between gap-2 border-b border-line py-2 no-underline">
            <span>
                <span class="font-bold">{{ $thread->subject }}</span><br>
                <span class="hint">{{ $thread->members->where('user_id', '!=', $userId)->pluck('user.name')->implode(', ') }}, {{ $thread->last_message_at?->format('d/m/Y H:i') }}</span>
            </span>
            <x-status :tone="$mine->read_at ? null : 'info'">{{ $mine->read_at ? 'Lu' : 'Non lu' }}</x-status>
        </a>
    @empty
        <x-empty title="Aucun message." />
    @endforelse
    {{ $threads->links() }}
</x-layouts.app>
