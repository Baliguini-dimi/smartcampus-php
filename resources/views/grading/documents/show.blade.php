<x-layouts.app :title="'Documents de '.$student->fullName()">
    <x-demo-note route="documents.issue" />
    <section class="sheet mb-6">
        <h2>Émettre</h2>
        <div class="flex flex-wrap gap-2">
            @foreach (['certificate' => 'Certificat de scolarité', 'card' => 'Carte étudiant'] as $kind => $label)
                <form method="post" action="{{ route('documents.issue') }}">@csrf
                    <input type="hidden" name="student_id" value="{{ $student->id }}"><input type="hidden" name="kind" value="{{ $kind }}">
                    <button class="btn btn-line">{{ $label }}</button>
                </form>
            @endforeach
        </div>
        @foreach ($results as $result)
            <form method="post" action="{{ route('documents.issue') }}" class="mt-3">@csrf
                <input type="hidden" name="student_id" value="{{ $student->id }}"><input type="hidden" name="kind" value="transcript">
                <input type="hidden" name="semester_result_id" value="{{ $result->id }}">
                <button class="btn btn-line">Relevé {{ $result->snapshot['year'] }}, semestre {{ $result->snapshot['semester'] }}, session {{ $result->snapshot['session'] }}</button>
            </form>
        @endforeach
    </section>

    @if ($documents->isEmpty())
        <x-empty title="Aucun document émis" />
    @else
        <table class="table table-stack">
            <thead><tr><th>Numéro</th><th>Type</th><th>Émis le</th><th>État</th></tr></thead>
            <tbody>
                @foreach ($documents as $document)
                    <tr>
                        <td><a href="{{ route('record.download', $document) }}" class="inline-flex min-h-11 items-center">{{ $document->number }}</a></td>
                        <td data-label="Type">{{ \App\Services\DocumentService::KINDS[$document->kind] }}</td>
                        <td data-label="Émis le">{{ $document->created_at->format('d/m/Y') }}</td>
                        <td data-label="État">
                            @if ($document->revoked_at)
                                <x-status tone="bad">Annulé</x-status>
                            @else
                                <form method="post" action="{{ route('documents.revoke', $document) }}" data-confirm="Annuler ce document ?">@csrf<button class="btn btn-plain">Annuler</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-layouts.app>
