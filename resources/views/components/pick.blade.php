@props(['name', 'label', 'options', 'value' => null, 'hint' => null])
<div class="field">
    <label for="{{ $name }}">{{ $label }}</label>
    <select id="{{ $name }}" name="{{ $name }}" @if ($hint) aria-describedby="{{ $name }}-hint" @endif {{ $attributes }}>
        @foreach ($options as $key => $text)
            <option value="{{ $key }}" @selected((string) old($name, $value) === (string) $key)>{{ $text }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="field__hint" id="{{ $name }}-hint">{{ $hint }}</p>@endif
    @error($name)<p class="field__error">{{ $message }}</p>@enderror
</div>
