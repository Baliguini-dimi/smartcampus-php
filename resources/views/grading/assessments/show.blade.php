<x-layouts.app :title="$assessment->title" :back="route('assessments.index')">
    <p class="mb-4">
        {{ $assessment->course->subject->name }}, {{ $assessment->course->group->name }}<br>
        <span class="hint">{{ $assessment->type->label() }}, poids {{ $assessment->weight }}. {{ $assessment->status->label() }}.</span>
    </p>

    @if ($assessment->return_reason)
        <p role="status" class="mb-4 border-l-4 border-bad bg-mist px-4 py-3"><strong>Renvoyée pour correction :</strong> {{ $assessment->return_reason }}</p>
    @endif

    @if ($students->isEmpty())
        <x-empty title="Personne sur la liste"><p>Aucun étudiant inscrit et confirmé n’est concerné.</p></x-empty>
    @elseif (! $editable)
        <p class="mb-4">Ces notes ne se modifient plus ici. Pour une erreur, adressez-vous au responsable de la filière ou à la direction.</p>
        <table class="table table-stack">
            <thead><tr><th>Étudiant</th><th class="num">Note</th></tr></thead>
            <tbody>
                @foreach ($students as $student)
                    <tr><td>{{ $student->fullName() }}</td><td class="num" data-label="Note">{{ \App\Services\Grading\Mark::label($grades->get($student->id)) }}</td></tr>
                @endforeach
            </tbody>
        </table>
    @else
        <x-data :value="$page" />
        <div x-data="grades">
            <p x-cloak x-show="notice" x-text="notice" role="status" class="mb-4 border-l-4 border-warn bg-mist px-4 py-3"></p>
            <noscript><p class="mb-4 border-l-4 border-bad bg-mist px-4 py-3">La saisie des notes demande JavaScript.</p></noscript>
            <p class="hint mb-2">Note sur 20, avec virgule ou point. Entrée passe à la ligne suivante.</p>

            <ol class="border-t-2 border-navy">
                @foreach ($students as $student)
                    @php($id = $student->id)
                    <li class="border-b border-line py-3">
                        <label for="score-{{ $id }}" class="block font-bold">{{ $student->fullName() }} <span class="text-sm font-normal">{{ $student->matricule }}</span></label>
                        <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1">
                            <input id="score-{{ $id }}" data-score type="text" inputmode="decimal" enterkeyhint="next" autocomplete="off" maxlength="5"
                                class="input !w-24 text-center text-lg" x-model="rows[{{ $id }}].value" @input="typed({{ $id }})" @change="check({{ $id }})"
                                @keydown.enter.prevent="next($el)" :disabled="rows[{{ $id }}].status !== ''" :aria-invalid="Boolean(errors[{{ $id }}])" aria-describedby="error-{{ $id }}">
                            <label class="flex min-h-11 items-center gap-2">
                                <input type="checkbox" class="size-5" :checked="rows[{{ $id }}].status === 'absent'" @change="mark({{ $id }}, 'absent', $el.checked)">Absent
                            </label>
                            <label class="flex min-h-11 items-center gap-2">
                                <input type="checkbox" class="size-5" :checked="rows[{{ $id }}].status === 'excused'" @change="mark({{ $id }}, 'excused', $el.checked)">Justifié
                                <span class="sr-only">(absence justifiée)</span>
                            </label>
                        </div>
                        <p id="error-{{ $id }}" x-cloak x-show="errors[{{ $id }}]" x-text="errors[{{ $id }}]" class="hint border-l-4 border-bad pl-2 font-bold"></p>
                        <p x-cloak x-show="conflicts[{{ $id }}]" class="hint border-l-4 border-warn pl-2">Votre brouillon : <span x-text="conflicts[{{ $id }}]"></span></p>
                    </li>
                @endforeach
            </ol>
            <p class="hint mt-3">Absent compte 0. Absent justifié laisse la note à compléter.</p>

            <div class="sticky bottom-[4.5rem] z-20 mt-4 border-t-2 border-navy bg-white py-2 md:bottom-0">
                <p class="mb-1 text-sm font-bold" aria-live="polite"><span x-text="filled">0</span> sur {{ $students->count() }} saisies</p>
                <p x-cloak x-show="message" x-text="message" role="status" class="mb-2 text-sm"></p>
                <div class="flex gap-2">
                    <button type="button" class="btn btn-line max-md:px-3" @click="save()" :disabled="busy">Enregistrer</button>
                    <button type="button" class="btn btn-main max-md:flex-1 max-md:px-3" @click="submit()" :disabled="busy">Envoyer à la validation</button>
                </div>
            </div>
            <form x-ref="send" method="post" action="{{ route('assessments.submit', $assessment) }}">@csrf</form>
        </div>

        <form method="post" action="{{ route('assessments.destroy', $assessment) }}" class="mt-6" data-confirm="Supprimer cette évaluation et ses notes ?">
            @csrf @method('delete')
            <button class="btn btn-plain">Supprimer cette évaluation</button>
        </form>
    @endif
</x-layouts.app>
