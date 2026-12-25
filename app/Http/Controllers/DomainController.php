<?php

namespace App\Http\Controllers;

use App\Support\NamePrice;
use App\Support\SubdomainName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DomainController extends Controller
{
    public function index(Request $request): View
    {
        $name = SubdomainName::normalize($request->query('name'));
        $problem = $name === '' ? null : SubdomainName::problem($name);

        return view('domains', [
            'name' => $name,
            'problem' => $problem,
            'prices' => NamePrice::settings(),
            'suggestions' => $problem ? SubdomainName::suggestions($name) : [],
        ]);
    }

    public function availability(Request $request): JsonResponse
    {
        $name = SubdomainName::normalize($request->query('name'));
        $problem = SubdomainName::problem($name);

        $price = $problem === null ? NamePrice::text($name) : null;
        $address = $name.'.'.config('sites.root_domain');

        return response()->json([
            'available' => $problem === null,
            'message' => $problem ?? match ($price) {
                null => "{$address} is free.",
                'No cost' => "{$address} is available at no cost.",
                default => "{$address} is available for {$price}.",
            },
        ]);
    }
}
