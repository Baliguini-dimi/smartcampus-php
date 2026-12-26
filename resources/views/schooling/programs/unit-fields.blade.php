<label class="label">Semestre de l’année<input type="number" name="semester_number" value="{{ $unit?->semester_number ?? 1 }}" min="1" max="2" required class="input"></label>
<label class="label">Code<input name="code" value="{{ $unit?->code }}" required maxlength="20" class="input"></label>
<label class="label">Nom<input name="name" value="{{ $unit?->name }}" required class="input"></label>
<label class="label">Crédits<input type="number" name="credits" value="{{ $unit?->credits ?? 0 }}" min="0" max="30" required class="input"></label>
<label class="label">Catégorie
    <select name="category" class="input">@foreach ($categories as $key => $text)<option value="{{ $key }}" @selected($unit?->category === $key)>{{ $text }}</option>@endforeach</select>
</label>
