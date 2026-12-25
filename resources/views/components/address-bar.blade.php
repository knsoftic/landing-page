@props(['name' => 'subdomain', 'label', 'value' => null, 'problem' => null])
@php
    $problem ??= $errors->first($name) ?: null;
@endphp
<div class="window__bar">
    <label for="{{ $name }}">{{ $label }}</label>
    <div class="address-bar" data-availability="{{ route('availability') }}">
        <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ old($name, $value) }}" placeholder="yourname" required
            maxlength="{{ config('sites.max_length') + strlen(config('sites.root_domain')) + 1 }}" autocomplete="off" autocapitalize="none" spellcheck="false"
            aria-describedby="{{ $name }}-status" @if ($problem) aria-invalid="true" @endif>
        <span class="address-bar__root">.{{ config('sites.root_domain') }}</span>
    </div>
    <p id="{{ $name }}-status" class="address-status" aria-live="polite" @if ($problem) data-state="taken" @endif>{{ $problem ?? config('sites.min_length').' to '.config('sites.max_length').' letters, numbers or hyphens.' }}</p>
    {{ $slot }}
</div>
@pushOnce('scripts')
    <script src="{{ asset('js/address.js') }}?v={{ filemtime(public_path('js/address.js')) }}" defer></script>
@endPushOnce
