<x-layouts.app :title="$course->subject->name.', '.$course->group->name" :back="route('attendance.index', ['date' => $call['date']])">
    <p class="mb-4">{{ \Carbon\CarbonImmutable::parse($call['date'])->format('d/m/Y') }}, {{ $call['starts_at'] }} à {{ $call['ends_at'] }}. {{ $session ? 'Appel déjà envoyé : vos changements le corrigent.' : 'Tout le monde est présent par défaut.' }}</p>

    @if ($students->isEmpty())
        <x-empty title="Aucun étudiant inscrit dans ce groupe." />
    @else
        <x-data :value="[
            'url' => route('attendance.store'),
            'key' => 'attendance-'.auth()->id().'-'.$course->id.'-'.$call['date'].'-'.$call['starts_at'],
            'call' => ['course_id' => $course->id, 'held_on' => $call['date'], 'starts_at' => $call['starts_at'], 'ends_at' => $call['ends_at']],
            'students' => $students->pluck('id')->all(),
            'marks' => (object) $marks,
        ]" />
        <div x-data="attendance">
            <p x-cloak x-show="restored" role="status" class="mb-4 border-l-4 border-info bg-mist px-4 py-3">Brouillon repris sur ce téléphone. Il n’est pas encore envoyé.</p>
            <p class="hint mb-2">Un appui : absent. Deux appuis : en retard. Trois appuis : présent.</p>
            <ul class="mb-4">
                @foreach ($students as $student)
                    <li class="border-b border-line">
                        <button type="button" @click="toggle({{ $student->id }})" class="flex min-h-14 w-full items-center justify-between gap-3 py-2 text-left">
                            <span class="font-bold">{{ $student->fullName() }}</span>
                            <span class="status" :class="tone({{ $student->id }})" x-text="label({{ $student->id }})">Présent</span>
                        </button>
                    </li>
                @endforeach
            </ul>
            <p class="mb-3 font-bold" aria-live="polite" x-text="summary()"></p>
            <button type="button" class="btn btn-main" @click="submit()" :disabled="sending">Envoyer l’appel</button>
            <p x-cloak x-show="message" role="status" class="mt-4 border-l-4 bg-mist px-4 py-3" :class="sent ? 'border-good' : 'border-bad'" x-text="message"></p>
        </div>
    @endif
</x-layouts.app>
