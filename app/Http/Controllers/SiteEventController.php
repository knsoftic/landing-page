<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Models\SiteEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

/** Takes notes from public/js/site.js on a built website. Always answers the same, whatever was sent. */
class SiteEventController extends Controller
{
    public function store(Request $request, string $subdomain): Response
    {
        $site = Site::where('subdomain', strtolower($subdomain))->whereNotNull('published')->first(['id', 'subdomain']);
        $type = $request->input('type');
        $text = fn (string $key) => is_string($value = $request->input($key)) ? $value : null;

        if ($site && in_array($type, ['view', 'click', 'cart'], true) && Str::startsWith($text('page') ?? '', '/')) {
            SiteEvent::record($site, $request, [
                'type' => $type,
                'page' => $text('page'),
                'label' => $type === 'view' ? null : $text('label'),
                'target' => $type === 'view' ? null : $text('target'),
                'source' => $type === 'view' ? $text('source') : null,
                'zone' => $text('zone'),
            ]);
        }

        return response()->noContent();
    }
}
