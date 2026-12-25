<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The pages of the store admin exist once the owner has opened a store. */
class NeedsStore
{
    public function handle(Request $request, Closure $next): Response
    {
        $site = $request->route('site');

        return $site->store === null ? redirect()->route('store.show', $site) : $next($request);
    }
}
