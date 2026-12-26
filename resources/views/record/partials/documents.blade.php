@if ($documents->isEmpty())
    <x-empty title="Aucun document"><p>Les documents émis par l’école apparaissent ici.</p></x-empty>
@else
    <ul class="border-t-2 border-navy">
        @foreach ($documents as $document)
            <li class="border-b border-line">
                <a href="{{ route('record.download', $document) }}" class="flex min-h-14 flex-col justify-center py-2">
                    <strong>{{ \App\Services\DocumentService::KINDS[$document->kind] }} (PDF)</strong>
                    <span class="text-sm text-ink">{{ $document->number }}, émis le {{ $document->created_at->format('d/m/Y') }}</span>
                </a>
            </li>
        @endforeach
    </ul>
@endif
