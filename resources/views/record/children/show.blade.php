<x-layouts.app :title="$student->fullName()" :back="route('children.index')">
    <nav aria-label="Rubriques" class="mb-5 flex flex-wrap gap-2">
        @foreach ($tabs as $name => $label)
            <a href="{{ route('children.show', [$student, 'tab' => $name]) }}" class="btn btn-small {{ $tab === $name ? 'btn-main' : 'btn-line' }}" @if ($tab === $name) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>
    @include(['notes' => 'record.partials.grades', 'absences' => 'record.partials.absences', 'frais' => 'record.partials.fees', 'documents' => 'record.partials.documents'][$tab])
</x-layouts.app>
