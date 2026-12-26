<?php

namespace App\Http\Controllers;

use App\Builder\Renderer;
use App\Models\Site;
use App\Store\Storefront;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** Answers on the subdomains themselves, for example ali.hiringpost.site. */
class SiteController extends Controller
{
    private const TIKTOK = 'https://analytics.tiktok.com';

    private const TIKTOK_IPV6 = 'https://analytics-ipv6.tiktokw.us';

    public function show(string $subdomain, string $path = ''): Response|RedirectResponse
    {
        if ($subdomain === 'www') {
            return redirect()->away(rtrim(config('app.url'), '/').'/'.$path, 301);
        }

        $site = Site::with('user')->where('subdomain', strtolower($subdomain))->first();
        if ($site?->isOffline()) {
            return response()->view('sites.paused', ['site' => $site], 503);
        }

        if (! $site?->published) {
            return $site && $path === ''
                ? response()->view('sites.coming-soon', ['site' => $site])
                : response()->view('sites.missing', ['site' => $site], 404);
        }

        $path = strtolower(trim($path, '/'));
        $page = Storefront::find($site, $site->published, $path) ?? Renderer::find($site->published, $path);

        return self::page(($page ?? Renderer::missing($site->published))->for($site), $page ? 200 : 404, [
            'origin' => $site->url(),
            'live' => (bool) $page,
            // The page of an order belongs to one customer.
            'noindex' => str_starts_with($path, 'order/'),
        ]);
    }

    /**
     * Only our own files can run on a built website, so a mistake elsewhere cannot turn into a script.
     * The one exception is TikTok's script, on websites whose owner filled in a TikTok Pixel.
     *
     * @param  array<string, mixed>  $data
     */
    public static function page(Renderer $renderer, int $status = 200, array $data = []): Response
    {
        app()->setLocale($renderer->language());
        $private = $data['noindex'] ?? false;
        // Only where real visitors are, and never on the page of an order: its address belongs to one customer.
        $pixel = ($data['live'] ?? false) && ! $private ? $renderer->pixel() : '';
        $scripts = $renderer->editing ? "'none'" : implode(' ', [url('/js/site.js'), url('/js/shop.js'), ...($pixel ? [url('/js/pixel.js'), self::TIKTOK] : [])]);
        $tiktok = $pixel ? ' '.self::TIKTOK.' '.self::TIKTOK_IPV6 : '';

        return response()->view('site.page', ['r' => $renderer, 'pixel' => $pixel] + $data, $status)->withHeaders([
            'Content-Security-Policy' => implode('; ', [
                "default-src 'none'",
                "script-src {$scripts}",
                "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
                'font-src https://fonts.bunny.net',
                "connect-src 'self'{$tiktok}",
                "img-src 'self' data:{$tiktok}",
                "media-src 'self'",
                'frame-src https://www.youtube-nocookie.com https://player.vimeo.com https://www.google.com https://maps.google.com',
                "base-uri 'none'",
                "form-action 'none'",
                "frame-ancestors 'self'",
            ]),
            'X-Content-Type-Options' => 'nosniff',
            // The next page may have a pixel, which reads where the visitor came from.
            'Referrer-Policy' => $private ? 'strict-origin' : 'strict-origin-when-cross-origin',
        ]);
    }
}
