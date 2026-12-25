@if (session('status'))
    <p class="notice notice--success" role="status">{{ session('status') }}</p>
@endif
@error('review')
    <p class="notice notice--error" role="alert">{{ $message }}</p>
@enderror
