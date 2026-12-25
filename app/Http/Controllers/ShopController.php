<?php

namespace App\Http\Controllers;

use App\Builder\Renderer;
use App\Models\Site;
use App\Store\Cart;
use App\Store\Checkout;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Answers public/js/shop.js on a website with a shop. There are no cookies here, so nobody can order in the name of someone else. */
class ShopController extends Controller
{
    public function cart(Request $request, string $subdomain): JsonResponse
    {
        $site = $this->site($subdomain);
        $cart = new Cart($site, $request->input('items'), $request->input('code'));
        $renderer = Renderer::find($site->published, '')->for($site);

        return response()->json([
            'items' => $cart->items(),
            'count' => $cart->count(),
            'total' => $cart->total,
            'code' => $cart->code?->code ?? '',
            'html' => view('site.shop.cart-lines', ['r' => $renderer, 'cart' => $cart])->render(),
        ]);
    }

    public function checkout(Request $request, string $subdomain): JsonResponse
    {
        $site = $this->site($subdomain);
        // People do not see this field, but programs that fill in every form do.
        abort_if(filled($request->input('website')), 422);

        return response()->json(['page' => '/order/'.Checkout::place($site, $request)->token], 201);
    }

    private function site(string $subdomain): Site
    {
        $site = Site::where('subdomain', strtolower($subdomain))->whereNotNull('published')->firstOrFail();
        abort_unless((bool) $site->shop(), 404);
        app()->setLocale($site->published['settings']['language']);

        return $site;
    }
}
