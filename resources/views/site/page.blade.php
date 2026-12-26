<!DOCTYPE html>
<html lang="{{ $r->language() }}" dir="{{ $r->direction() }}" style="{{ $r->themeStyle() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $r->title() }}</title>
    @if ($r->description())<meta name="description" content="{{ $r->description() }}">@endif
    @if ($noindex ?? false)<meta name="robots" content="noindex">@endif
    <meta property="og:title" content="{{ $r->title() }}">
    @if ($r->description())<meta property="og:description" content="{{ $r->description() }}">@endif
    @if ($picture = $r->picture ?: $r->doc['settings']['share'])<meta property="og:image" content="{{ ($origin ?? '').$picture }}">@endif
    @if ($r->doc['settings']['icon'])<link rel="icon" href="{{ App\Models\SiteImage::small($r->doc['settings']['icon']) }}">@endif
    <meta name="theme-color" content="{{ $r->doc['theme']['accent'] }}">
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link rel="stylesheet" href="{{ $r->fontsUrl() }}" data-fonts>
    <link rel="stylesheet" href="/css/site.css?v={{ filemtime(public_path('css/site.css')) }}">
    @if ($pixel ?? '')<script src="/js/pixel.js?v={{ filemtime(public_path('js/pixel.js')) }}" data-tiktok="{{ $pixel }}" defer></script>@endif
    @unless ($r->editing)<script src="/js/site.js?v={{ filemtime(public_path('js/site.js')) }}" defer></script>@endunless
    @if ($r->shop && ! $r->editing)<script src="/js/shop.js?v={{ filemtime(public_path('js/shop.js')) }}" defer></script>@endif
    @if ($r->editing)<link rel="stylesheet" href="/css/builder-canvas.css?v={{ filemtime(public_path('css/builder-canvas.css')) }}">@endif
</head>
<body @if ($r->shop) data-shop="{{ $r->siteId() }}" data-currency="{{ $r->shop['currency'] }}" @endif @if ($live ?? false) data-events="/_events" @endif>
    <div id="website">@include('site.content')</div>
</body>
</html>
