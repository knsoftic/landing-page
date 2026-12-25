<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $site->address() }} · Page builder</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=schibsted-grotesk:400,500,600,700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/builder.css') }}?v={{ filemtime(public_path('css/builder.css')) }}">
</head>
<body>
    <h1 class="visually-hidden">Page builder for {{ $site->address() }}</h1>
    <header class="top">
        <a class="square" href="{{ route('services.index') }}" aria-label="Back to my services" title="Back to my services"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 5l-7 7 7 7" /></svg></a>
        <label class="top__page"><span class="visually-hidden">Page</span><select id="page-select"></select></label>
        <div class="group devices" role="group" aria-label="Screen size">
            <button type="button" class="square" data-device="desktop" aria-label="Computer" title="Computer"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M3 5h18v11H3zM9 20h6M12 16v4" /></svg></button>
            <button type="button" class="square" data-device="tablet" aria-label="Tablet" title="Tablet"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M5 3h14v18H5zM11 18h2" /></svg></button>
            <button type="button" class="square" data-device="phone" aria-label="Phone" title="Phone"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M7 3h10v18H7zM11 18h2" /></svg></button>
        </div>
        <div class="group">
            <button type="button" class="square" id="undo" aria-label="Undo" title="Undo" disabled><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M9 6L4 11l5 5M4 11h10a5 5 0 0 1 5 5v2" /></svg></button>
            <button type="button" class="square" id="redo" aria-label="Redo" title="Redo" disabled><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M15 6l5 5-5 5M20 11H10a5 5 0 0 0-5 5v2" /></svg></button>
        </div>
        <x-viewing-as class="viewing-as--top" />
        <span id="state" role="status"></span>
        <button type="button" id="preview" class="top__preview"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12zM12 9a3 3 0 1 1 0 6 3 3 0 0 1 0-6z" /></svg><span>Preview</span></button>
        <button type="button" id="publish" class="main">Publish</button>
    </header>

    <nav class="tabs" aria-label="What to change">
        @foreach ([
            'add' => ['Add', 'M12 5v14M5 12h14'],
            'outline' => ['Outline', 'M4 5h16v4H4zM8 12h12v3H8zM8 18h12v2H8z'],
            'pages' => ['Pages', 'M7 3h8l4 4v14H7zM15 3v4h4M4 7v14'],
            'header' => ['Header', 'M4 4h16v16H4zM4 9h16'],
            'footer' => ['Footer', 'M4 4h16v16H4zM4 15h16'],
            'design' => ['Design', App\Builder\Icons::PATHS['brush']],
            'pictures' => ['Pictures', App\Builder\Icons::PATHS['picture']],
            'settings' => ['Settings', 'M4 7h9M17 7h3M4 17h3M11 17h9M15 5a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM9 15a2 2 0 1 1 0 4 2 2 0 0 1 0-4z'],
        ] as $tab => [$label, $path])
            <button type="button" data-tab-button="{{ $tab }}"><svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true"><path d="{{ $path }}" /></svg>{{ $label }}</button>
        @endforeach
    </nav>

    <aside class="panel" aria-labelledby="panel-title">
        <header>
            <h2 id="panel-title"></h2>
            <button type="button" class="square" id="panel-close" aria-label="Close"><svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18" /></svg></button>
        </header>
        <div id="panel-body"></div>
    </aside>

    <main id="stage"><iframe id="canvas" title="Your page. Press a part to change it."></iframe></main>

    <datalist id="link-list"></datalist>
    <dialog id="ask" aria-labelledby="ask-title"></dialog>
    <dialog id="pictures" aria-labelledby="pictures-title"></dialog>
    <div id="toast" role="status" hidden></div>
    <form id="discard" method="post" action="{{ route('builder.discard', $site) }}" hidden>@csrf @method('delete')</form>

    <script type="application/json" id="builder-data">{!! json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>
    <script src="{{ asset('js/builder.js') }}?v={{ filemtime(public_path('js/builder.js')) }}"></script>
</body>
</html>
