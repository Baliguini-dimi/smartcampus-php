<x-layouts.app :title="'Inscription '.$enrolment->academicYear->label" :back="route('students.show', $enrolment->student_id)">
    <x-demo-note route="enrolments.update" />
    <form method="post" action="{{ route('enrolments.update', $enrolment) }}" class="sheet max-w-xl space-y-4" data-confirm="Enregistrer ? Un changement de niveau, d’affectation ou de remise recalcule les échéances.">
        @csrf @method('put')
        <p class="font-bold">{{ $enrolment->student->fullName() }}</p>
        @include('schooling.students.enrolment-fields', ['enrolment' => $enrolment])
        <button class="btn btn-main">Enregistrer</button>
    </form>
</x-layouts.app>
