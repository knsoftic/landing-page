<?php

namespace App\Http\Controllers;

use App\Builder\Document;
use App\Builder\Renderer;
use App\Builder\Templates;
use App\Support\NamePrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', [
            'designs' => collect(Templates::all())->except('blank')->groupBy('group', preserveKeys: true),
            'prices' => NamePrice::list(),
        ]);
    }

    /** A whole design for visitors without an account, with the name they typed on the home page. */
    public function design(string $template, string $name = 'your-name', string $path = ''): Response|RedirectResponse
    {
        abort_unless(isset(Templates::all()[$template]), 404);
        $base = route('design', [$template, $name], false);
        $page = Renderer::find(Document::clean(Templates::build($template, Str::headline($name)), 0), $path, $base);

        // The store pages need a real store, so their links lead back to the first page.
        return $page
            ? SiteController::page($page->withSamples(Templates::samples($template)), data: ['noindex' => true])
            : redirect($base);
    }
}
