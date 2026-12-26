<section class="sheet">
    <h2>{{ $child ? $child->fullName() : 'Ma scolarité' }}</h2>
    <dl class="mb-5 space-y-3 rounded-sm bg-mist p-4">
        @if ($file['result'])
            <div class="flex justify-between gap-4"><dt>Dernier semestre</dt><dd class="text-right font-bold">{{ $file['result']->average === null ? 'Sans moyenne' : \App\Support\Score::format($file['result']->average) }}<br><span class="text-sm font-normal">{{ $file['result']->decision->label() }}</span></dd></div>
        @endif
        <div class="flex justify-between gap-4"><dt>Absences non justifiées</dt><dd class="font-bold">{{ intdiv($file['missed']['unjustified_minutes'], 60) }} h</dd></div>
        <div class="flex justify-between gap-4"><dt>Reste à payer</dt><dd class="text-right font-bold">{{ \App\Support\Money::format($file['balance']) }}
            @if ($file['overdue'] > 0)<br><x-status tone="bad">dont {{ \App\Support\Money::format($file['overdue']) }} en retard</x-status>
            @elseif ($file['next'] && $file['balance'] > 0)<br><span class="text-sm font-normal">prochaine échéance le {{ $file['next']->due_on->format('d/m/Y') }}</span>@endif</dd></div>
    </dl>
    <h3 class="text-lg">Dernières notes</h3>
    @if ($file['grades']->isEmpty())
        <p>Aucune note publiée.</p>
    @else
        <ul class="divide-y divide-line">
            @foreach ($file['grades'] as $grade)
                <li class="flex justify-between gap-4 py-2"><span>{{ $grade->assessment->course->subject->name }}<br><span class="text-sm">{{ $grade->assessment->title }}</span></span><strong class="num whitespace-nowrap">{{ $grade->is_absent ? 'Absent' : \App\Support\Score::format($grade->score) }}</strong></li>
            @endforeach
        </ul>
    @endif
    <p class="mt-3"><a href="{{ $child ? route('children.show', $child) : route('record.grades') }}" class="inline-flex min-h-11 items-center">Voir toutes les notes</a></p>
</section>
