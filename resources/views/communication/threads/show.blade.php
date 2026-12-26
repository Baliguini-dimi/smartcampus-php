<x-layouts.app :title="$thread->subject" :back="route('threads.index')">
    <x-demo-note route="threads.reply" />
    <p class="hint mb-4">Avec {{ $thread->members->where('user_id', '!=', $userId)->pluck('user.name')->implode(', ') }}.</p>

    <form method="post" action="{{ route('threads.reply', $thread) }}" class="sheet mb-6 max-w-2xl space-y-3">@csrf
        <x-field name="body" label="Votre réponse" type="textarea" required />
        <button class="btn btn-main">Répondre</button>
    </form>

    <ul class="max-w-2xl">
        @foreach ($messages as $message)
            <li class="border-b border-line py-3">
                <p class="font-bold">{{ $message->user_id === $userId ? 'Vous' : $message->user->name }} <span class="hint font-normal">{{ $message->created_at->format('d/m/Y H:i') }}</span></p>
                <p class="whitespace-pre-line">{{ $message->body }}</p>
            </li>
        @endforeach
    </ul>
    {{ $messages->links() }}
</x-layouts.app>
