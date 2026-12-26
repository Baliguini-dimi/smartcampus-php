<x-layouts.app :title="$student->exists ? 'Corriger le dossier' : 'Inscrire un étudiant'" :back="$student->exists ? route('students.show', $student) : route($application ? 'applications.index' : 'students.index')">
    <x-demo-note route="students.store" />
    <form method="post" action="{{ $student->exists ? route('students.update', $student) : route('students.store') }}" class="max-w-2xl space-y-6">
        @csrf
        @if ($student->exists) @method('put') @endif

        @if ($application)
            <input type="hidden" name="application_id" value="{{ $application->id }}">
            <p class="rounded-sm border-l-4 border-navy bg-mist px-4 py-3">Préinscription {{ $application->reference }}, pour {{ $application->program->name }}.@if ($application->last_diploma) Dernier diplôme : {{ $application->last_diploma }}.@endif Complétez l’identité, puis choisissez le niveau.</p>
        @endif

        <p class="hint">Ces données servent à la scolarité de l’étudiant. Elles sont conservées le temps fixé par l’école ; l’étudiant peut les consulter et les faire corriger.</p>

        <section class="sheet space-y-4"><h2>Identité</h2>
            <x-field name="last_name" label="Nom" :value="$student->last_name" required />
            <x-field name="first_names" label="Prénoms" :value="$student->first_names" required />
            <x-field name="birth_date" label="Date de naissance" type="date" :value="$student->birth_date?->toDateString()" />
            <x-field name="birth_note" label="Si la date exacte est inconnue" :value="$student->birth_note" hint="Par exemple : vers 2004." />
            <x-field name="birth_place" label="Lieu de naissance" :value="$student->birth_place" />
            <x-field name="gender" label="Sexe" :options="['F' => 'Femme', 'M' => 'Homme']" empty="Non renseigné" :value="$student->gender" />
            <x-field name="nationality" label="Nationalité" :value="$student->nationality" />
            <x-field name="id_type" label="Type de pièce d’identité" :value="$student->id_type" />
            <x-field name="id_number" label="Numéro de la pièce" :value="$student->id_number" />
        </section>

        <section class="sheet space-y-4"><h2>Contact</h2>
            <x-field name="phone" label="Téléphone" type="tel" :value="$student->phone" hint="10 chiffres, ou + et l’indicatif pour l’étranger." />
            <x-field name="email" label="Adresse e-mail" type="email" :value="$student->email" />
            <x-field name="address" label="Adresse" :value="$student->address" />
            <x-field name="emergency_name" label="Personne à prévenir" :value="$student->emergency_name" />
            <x-field name="emergency_phone" label="Son téléphone" type="tel" :value="$student->emergency_phone" />
        </section>

        @unless ($student->exists)
            <section class="sheet space-y-4"><h2>Inscription</h2>
                @include('schooling.students.enrolment-fields', ['enrolment' => null, 'withYear' => true])
            </section>
        @endunless

        <button class="btn btn-main">{{ $student->exists ? 'Enregistrer' : 'Inscrire' }}</button>
    </form>
</x-layouts.app>
