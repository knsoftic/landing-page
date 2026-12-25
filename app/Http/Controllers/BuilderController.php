<?php

namespace App\Http\Controllers;

use App\Builder\Document;
use App\Builder\Icons;
use App\Builder\Presets;
use App\Builder\Renderer;
use App\Builder\Schema;
use App\Builder\Stock;
use App\Builder\Templates;
use App\Models\Activity;
use App\Models\Site;
use App\Store\Samples;
use App\Store\Storefront;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class BuilderController extends Controller
{
    private const MAX_SIZE = 1_500_000;

    public function show(Site $site): View
    {
        if ($site->draft === null) {
            return view('builder.start', ['site' => $site, 'groups' => Templates::GROUPS, 'templates' => Templates::all()]);
        }

        return view('builder.edit', ['site' => $site, 'data' => [
            'document' => $site->draft,
            'version' => $site->draft_version,
            'published' => $site->published_at !== null,
            'changed' => $site->hasUnpublishedChanges(),
            'schema' => Schema::all(),
            'layouts' => Schema::LAYOUTS,
            'sections' => $this->readySections(),
            'reserved' => Document::RESERVED_SLUGS,
            'palettes' => Presets::PALETTES,
            'icons' => Icons::PATHS,
            'stock' => Stock::pictures(),
            'stockVideos' => Stock::videos(),
            'videos' => $site->videos()->latest('id')->get()->map(SiteVideoController::describe(...)),
            'maxVideo' => SiteVideoController::MAX_MEGABYTES,
            'categories' => (object) $site->categories()->orderBy('name')->pluck('name', 'slug')->all(),
            'shop' => $site->store === null ? [] : [['/shop', 'Shop'], ['/cart', 'Cart'], ...$site->categories()->orderBy('name')->get()->map(fn ($category) => ["/shop?category={$category->slug}", $category->name])],
            'images' => $site->images()->latest('id')->get()->map(SiteImageController::describe(...)),
            'address' => $site->url(),
            'urls' => [
                'save' => route('builder.save', $site),
                'canvas' => route('builder.canvas', $site),
                'publish' => route('builder.publish', $site),
                'preview' => route('builder.preview', $site),
                'images' => route('builder.images.store', $site),
                'videos' => route('builder.videos.store', $site),
            ],
        ]]);
    }

    public function start(Request $request, Site $site): RedirectResponse
    {
        $request->validate(['template' => ['required', 'in:'.implode(',', array_keys(Templates::all()))]]);

        // Two tabs can both show the start page. The second one must not replace a website that has begun.
        $template = $request->input('template');
        $begun = Site::whereKey($site->id)->whereNull('draft')->update([
            'draft' => json_encode($this->fresh($site, $template)),
            'draft_version' => 1,
            'template' => $template,
            'template_at' => now(),
        ]);
        if ($begun) {
            Activity::record('design.chosen', $site->user, $site, Templates::all()[$template]['label']);
        }

        // A store design also opens the store and brings products to look at.
        if ($begun && ($samples = Templates::samples($template)) && $site->store === null) {
            $site->update(['store' => Site::STORE]);
            Samples::add($site, $samples);
        }

        return redirect()->route('builder.show', $site);
    }

    public function save(Request $request, Site $site): JsonResponse
    {
        abort_if(strlen($request->getContent()) > self::MAX_SIZE, 413, 'This website is too big to save. Remove some sections.');
        $request->validate(['document' => ['required', 'array'], 'version' => ['required', 'integer'], 'page' => ['required', 'string']]);

        $document = Document::clean($request->input('document'), $site->id);
        $version = $request->integer('version');

        $saved = Site::whereKey($site->id)->where('draft_version', $version)->whereNotNull('draft')
            ->update(['draft' => json_encode($document), 'draft_version' => $version + 1]);
        if (! $saved) {
            return response()->json(['message' => 'This website was changed in another window.'], 409);
        }

        Activity::record('site.edited', $site->user, $site, together: true);
        $renderer = $this->editor($site, $document, $request->string('page'));

        return response()->json([
            'document' => $document,
            'version' => $version + 1,
            'changed' => $document != $site->published,
            'html' => view('site.content', ['r' => $renderer])->render(),
            'style' => $renderer->themeStyle(),
            'fonts' => $renderer->fontsUrl(),
            'language' => $renderer->language(),
            'direction' => $renderer->direction(),
        ]);
    }

    /** The page inside the builder, with marks that say what can be selected and typed into. */
    public function canvas(Request $request, Site $site): Response
    {
        abort_if($site->draft === null, 404);

        return SiteController::page($this->editor($site, $site->draft, $request->string('page')), data: ['noindex' => true]);
    }

    /** A small picture of a template on the start page. */
    public function template(Site $site, string $template): Response
    {
        abort_unless(isset(Templates::all()[$template]), 404);

        return SiteController::page(Renderer::find($this->fresh($site, $template), '')->withSamples(Templates::samples($template)), data: ['noindex' => true]);
    }

    public function preview(Site $site, string $path = ''): Response
    {
        abort_if($site->draft === null, 404);
        $base = rtrim(route('builder.preview', $site, false), '/');
        $page = Storefront::find($site, $site->draft, $path, $base) ?? Renderer::find($site->draft, $path, $base);

        return SiteController::page(($page ?? Renderer::missing($site->draft))->for($site), $page ? 200 : 404, ['noindex' => true]);
    }

    public function publish(Request $request, Site $site): JsonResponse
    {
        $request->validate(['version' => ['required', 'integer']]);

        if ($site->draft === null || $site->draft_version !== $request->integer('version')) {
            return response()->json(['message' => 'This website was changed in another window.'], 409);
        }

        $site->published = $site->draft;
        $site->published_at = now();
        $site->save();
        Activity::record('site.published', $site->user, $site);

        return response()->json(['address' => $site->url()]);
    }

    /** Goes back to the published website, or to the choice of templates when nothing is published. */
    public function discard(Site $site): RedirectResponse
    {
        $site->draft = $site->published;
        $site->draft_version++;
        if ($site->published === null) {
            $site->template = $site->template_at = null;
        }
        $site->save();
        Activity::record('site.discarded', $site->user, $site);

        return redirect()->route('builder.show', $site);
    }

    /** The ready sections with every field filled in. */
    private function readySections(): array
    {
        $presets = Presets::sections();
        $page = Document::clean(['pages' => [['sections' => array_column($presets, 'section')]]], 0)['pages'][0];

        return array_combine(array_keys($presets), array_map(
            fn (array $preset, array $section) => ['label' => $preset['label'], 'section' => $section],
            $presets, $page['sections'],
        ));
    }

    private function fresh(Site $site, string $template): array
    {
        return Document::clean(Templates::build($template, Str::headline($site->subdomain)), $site->id);
    }

    private function editor(Site $site, array $document, string $pageId): Renderer
    {
        $page = collect($document['pages'])->firstWhere('id', $pageId) ?? $document['pages'][0];

        return (new Renderer($document, $page, editing: true))->for($site);
    }
}
