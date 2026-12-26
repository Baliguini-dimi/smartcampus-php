{{-- Plain inputs: this block repeats on the page, so it cannot use unique ids. --}}
<label class="label">Nom<input name="name" value="{{ $level?->name }}" required maxlength="60" class="input"></label>
<label class="label">Année dans le cycle<input type="number" name="position" value="{{ $level?->position ?? 1 }}" min="1" max="10" required class="input"></label>
<label class="label">Frais annuels (F CFA)<input type="number" name="annual_fee" value="{{ $level?->annual_fee ?? 0 }}" min="0" required class="input"></label>
<label class="label">Frais d’un affecté (F CFA)<input type="number" name="assigned_fee" value="{{ $level?->assigned_fee ?? 0 }}" min="0" required class="input"></label>
<label class="label">Nombre de tranches<input type="number" name="instalments" value="{{ $level?->instalments ?? 3 }}" min="1" max="12" required class="input"></label>
