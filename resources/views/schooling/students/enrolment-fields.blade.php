@isset($withYear)
    <x-field name="academic_year_id" label="Année" :options="$openYears" required />
@endisset
<x-field name="level_id" label="Niveau" :options="$levels" empty="Choisir" :value="$enrolment?->level_id" required />
<x-field name="student_group_id" label="Groupe" :options="$groups" empty="Pas encore de groupe" :value="$enrolment?->student_group_id" />
<x-field name="kind" label="Affectation" :options="$kinds" :value="$enrolment?->kind->value ?? 'non_affecte'" required />
<x-field name="status" label="Statut" :options="$statuses" :value="$enrolment?->status->value ?? 'confirmed'" required />
<label class="flex min-h-11 items-center gap-3"><input type="checkbox" name="has_scholarship" value="1" @checked($enrolment?->has_scholarship) class="size-5"> Boursier</label>
<x-field name="discount" label="Remise (F CFA)" type="number" min="0" :value="$enrolment?->discount ?? 0" />
<x-field name="discount_reason" label="Motif de la remise" :value="$enrolment?->discount_reason" />
