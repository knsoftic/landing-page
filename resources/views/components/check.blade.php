@props(['name', 'label', 'checked' => false, 'hint' => null])
<div>
    <label class="checkbox"><input type="checkbox" name="{{ $name }}" value="1" @checked($errors->any() ? old($name) : $checked) @if ($hint) aria-describedby="{{ $name }}-hint" @endif>{{ $label }}</label>
    @if ($hint)<p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="field__error">{{ $message }}</p>@enderror
</div>
