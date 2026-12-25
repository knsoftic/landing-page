@props(['name', 'label', 'type' => 'text', 'hint' => null, 'optional' => false, 'value' => null])
@php
    $describedBy = trim(($hint ? "{$name}-hint " : '').($errors->has($name) ? "{$name}-error" : ''));
@endphp
<div class="field">
    <label for="{{ $name }}">{{ $label }} @if ($optional)<span class="field__optional">(optional)</span>@endif</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" @required(! $optional) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" @if ($type !== 'password') value="{{ old($name, $value) }}" @endif @required(! $optional) @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @error($name) aria-invalid="true" @enderror {{ $attributes }}>
    @endif
    @if ($hint)
        <p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="field__error" id="{{ $name }}-error">{{ $message }}</p>
    @enderror
</div>
