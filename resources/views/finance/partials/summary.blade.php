@php($student = $enrolment->student)
<section class="sheet mb-5">
    <h2>{{ $student->fullName() }}</h2>
    <p class="mb-4">{{ $student->matricule }} · {{ $enrolment->level->program->name }}, {{ $enrolment->level->name }} · {{ $enrolment->academicYear->label }}</p>
    <dl class="grid grid-cols-3 gap-3">
        <div><dt class="text-sm">Payé</dt><dd class="num font-bold">{{ \App\Support\Money::format($situation['paid']) }}</dd></div>
        <div><dt class="text-sm">Reste</dt><dd class="num font-bold">{{ \App\Support\Money::format($situation['balance']) }}</dd></div>
        <div><dt class="text-sm">En retard</dt><dd class="num font-bold">{{ \App\Support\Money::format($situation['overdue']) }}</dd></div>
    </dl>
</section>
