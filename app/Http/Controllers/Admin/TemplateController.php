<?php

namespace App\Http\Controllers\Admin;

use App\Builder\Templates;
use App\Http\Controllers\Controller;
use App\Models\Site;
use Illuminate\View\View;

/** Which design is used how often, by whom and since when. */
class TemplateController extends Controller
{
    public function __invoke(): View
    {
        $used = Site::whereNotNull('template')->toBase()
            ->selectRaw('template, count(*) as sites, count(published_at) as published, max(template_at) as last')
            ->groupBy('template')->get()->keyBy('template');

        return view('admin.templates', [
            // The most used ones first, the others stay in their own order.
            'templates' => collect(Templates::all())
                ->map(fn (array $template, string $key) => $template + ['sites' => (int) ($used[$key]->sites ?? 0), 'published' => (int) ($used[$key]->published ?? 0), 'last' => $used[$key]->last ?? null])
                ->sortByDesc('sites'),
            'choices' => Site::whereNotNull('template')->short()
                ->with(['user', 'activities' => fn ($query) => $query->where('type', 'design.chosen')->latest('id')])
                ->orderByDesc('template_at')->orderByDesc('id')->paginate(30)->fragment('choices'),
        ]);
    }
}
