<x-layouts.app title="Notes">
    @if ($selected)
        <section class="sheet mb-6">
            <h2>Nouvelle évaluation : {{ $selected->subject->name }}, {{ $selected->group->name }}</h2>
            <form method="post" action="{{ route('assessments.store') }}" class="grid gap-4 md:grid-cols-2">
                @csrf
                <input type="hidden" name="course_id" value="{{ $selected->id }}">
                <x-field name="type" label="Type" :options="$types" required />
                <x-field name="title" label="Titre" maxlength="100" placeholder="Devoir 1" required />
                <x-field name="weight" label="Poids" type="number" min="1" max="100" inputmode="numeric"
                    hint="Laissé vide : {{ $rules['continuous_weight'] }} pour un contrôle continu, {{ $rules['exam_weight'] }} pour un examen ou une deuxième session." />
                <x-field name="held_on" label="Date" type="date" />
                <div class="flex flex-wrap gap-2 md:col-span-2">
                    <button class="btn btn-main">Créer et saisir les notes</button>
                    <a href="{{ route('assessments.index') }}" class="btn btn-plain">Annuler</a>
                </div>
            </form>
        </section>
    @endif

    @forelse ($courses as $course)
        <section class="sheet mb-5">
            <h2>{{ $course->subject->name }}</h2>
            <p class="hint mb-3">{{ $course->group->name }}, semestre {{ $course->semester->number }}</p>
            <ul>
                @foreach ($course->assessments as $assessment)
                    <li class="border-b border-line">
                        <a href="{{ route('assessments.show', $assessment) }}" class="flex min-h-14 flex-wrap items-center justify-between gap-2 py-2">
                            <span><strong>{{ $assessment->title }}</strong><br>
                                <span class="text-sm text-ink">{{ $assessment->type->label() }}, poids {{ $assessment->weight }}@if ($assessment->held_on), le {{ $assessment->held_on->format('d/m/Y') }}@endif</span></span>
                            <x-status :tone="$assessment->return_reason ? 'bad' : ['draft' => null, 'submitted' => 'warn', 'validated' => 'info', 'published' => 'good'][$assessment->status->value]">{{ $assessment->return_reason ? 'Renvoyée' : $assessment->status->label() }}</x-status>
                        </a>
                    </li>
                @endforeach
            </ul>
            <a href="{{ route('assessments.index', ['cours' => $course->id]) }}" class="btn btn-line mt-4">Nouvelle évaluation</a>
        </section>
    @empty
        <x-empty title="Aucun cours"><p>Aucun cours ne vous est attribué cette année. La scolarité les affecte.</p></x-empty>
    @endforelse
    {{ $courses->links() }}
</x-layouts.app>
