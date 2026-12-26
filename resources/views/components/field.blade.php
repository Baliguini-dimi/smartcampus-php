@props(['name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'options' => null, 'required' => false, 'empty' => null, 'bag' => 'default', 'note' => 'facultatif'])
@php($id = 'f-'.str_replace(['[', ']', '.'], '-', $name))
@php($error = $errors->getBag($bag)->first($name))
@php($current = $type === 'password' ? null : old($name, $value))
@php($describe = trim(($hint ? "$id-hint " : '').($error ? "$id-error" : '')))
<div>
    <label for="{{ $id }}" class="label">{{ $label }}@unless ($required) <span class="optional font-normal">({{ $note }})</span>@endunless</label>
    @if ($options !== null)
        <select id="{{ $id }}" name="{{ $name }}" @required($required) @if ($error) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif {{ $attributes->class('input') }}>
            @if ($empty !== null)<option value="">{{ $empty }}</option>@endif
            @foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) $current === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    @elseif ($type === 'textarea')
        <textarea id="{{ $id }}" name="{{ $name }}" rows="4" @required($required) @if ($error) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif {{ $attributes->class('input') }}>{{ $current }}</textarea>
    @else
        <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" @required($required) @if ($error) aria-invalid="true" @endif @if ($describe) aria-describedby="{{ $describe }}" @endif {{ $attributes->class('input') }}>
    @endif
    @if ($hint)<p id="{{ $id }}-hint" class="hint">{{ $hint }}</p>@endif
    @if ($error)<p id="{{ $id }}-error" class="hint font-bold">{{ $error }}</p>@endif
</div>
