@props(['action', 'text', 'label' => 'Delete', 'confirm' => 'Yes, delete', 'about' => null])
<details class="reject ask">
    <summary class="button button--quiet" @if ($about) aria-label="{{ $label }}: {{ $about }}" @endif>{{ $label }}</summary>
    <form method="post" action="{{ $action }}">
        @csrf
        @method('delete')
        <p>{{ $text }}</p>
        <button class="button button--danger" type="submit">{{ $confirm }}</button>
    </form>
</details>
