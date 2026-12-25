<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** Answers on the subdomains themselves, for example ali.hiringpost.site. */
class SiteController extends Controller
{
    public function show(string $subdomain, string $path = ''): Response|RedirectResponse
    {
        if ($subdomain === 'www') {
            return redirect()->away(rtrim(config('app.url'), '/').'/'.$path, 301);
        }

        $site = Site::where('subdomain', strtolower($subdomain))->first();

        if (! $site || $path !== '') {
            return response()->view('sites.missing', ['site' => $site], 404);
        }

        return response()->view('sites.coming-soon', ['site' => $site]);
    }
}
