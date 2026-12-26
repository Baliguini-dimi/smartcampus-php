<x-layouts.app title="Journal">
    @if ($entries->isEmpty())
        <x-empty title="Aucune action enregistrée." />
    @else
        <table class="table table-stack">
            <caption>Actions sensibles de l’école</caption>
            <thead><tr><th>Action</th><th>Par</th><th>Date</th></tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <td data-label="Action">{{ $entry->description }}</td>
                        <td data-label="Par">{{ $entry->user_name ?? 'Système' }}</td>
                        <td data-label="Date">{{ $entry->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $entries->links() }}
    @endif
</x-layouts.app>
