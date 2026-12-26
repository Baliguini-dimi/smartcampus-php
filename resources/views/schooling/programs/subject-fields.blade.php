<label class="label">Code<input name="code" value="{{ $subject?->code }}" required maxlength="20" class="input"></label>
<label class="label">Nom<input name="name" value="{{ $subject?->name }}" required class="input"></label>
<label class="label">Coefficient<input type="number" name="coefficient" value="{{ $subject?->coefficient ?? 1 }}" min="1" max="20" required class="input"></label>
<label class="label">Volume horaire<input type="number" name="hours" value="{{ $subject?->hours ?? 0 }}" min="0" max="1000" required class="input"></label>
