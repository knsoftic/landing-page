@props(['name'])
@php
    $paths = [
        'dashboard' => 'M4 4h7v7H4zM13 4h7v4h-7zM13 11h7v9h-7zM4 14h7v6H4z',
        'services' => 'M4 5h16v6H4zM4 13h16v6H4zM8 8h.01M8 16h.01',
        'new' => 'M12 5v14M5 12h14',
        'domains' => 'M11 4a7 7 0 1 1 0 14 7 7 0 0 1 0-14zM16 16l5 5',
        'account' => 'M12 4a4 4 0 1 1 0 8 4 4 0 0 1 0-8zM4 21c1-4 4-6 8-6s7 2 8 6',
        'users' => 'M9 5a3.5 3.5 0 1 1 0 7 3.5 3.5 0 0 1 0-7zM2.5 20c.7-3.5 3.2-5 6.5-5s5.8 1.5 6.5 5M16 5.5a3 3 0 0 1 0 6M18 15.5c2 .6 3.2 2 3.6 4.5',
        'prices' => 'M4 4h8l8 8-8 8-8-8zM8.5 8.5h.01',
        'email' => 'M3 6h18v12H3zM3 7l9 7 9-7',
        'requests' => 'M4 13l3-8h10l3 8v6H4zM4 13h5l1 3h4l1-3h5',
    ];
@endphp
<svg class="icon" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $paths[$name] }}" /></svg>
