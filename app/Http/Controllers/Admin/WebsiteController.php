<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteSite;
use App\Builder\Templates;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Site;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public const FILTERS = ['all' => 'All', 'online' => 'Online', 'unpublished' => 'Not published', 'stores' => 'Online stores', 'off' => 'Switched off'];

    public function index(Request $request): View
    {
        $filter = isset(self::FILTERS[$request->query('show')]) ? $request->query('show') : 'all';
        $search = trim((string) $request->query('q'));
        $template = isset(Templates::all()[$request->query('template')]) ? $request->query('template') : null;

        $sites = $this->filtered($filter)->short()->with('user')
            ->withCount(['events as views_count' => fn (Builder $query) => $query->where('type', 'view')->where('created_at', '>=', now()->subDays(30)), 'orders'])
            ->when($template, fn (Builder $query) => $query->where('template', $template))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => Search::in($query, ['subdomain'], $search)
                ->orWhereHas('user', fn (Builder $user) => Search::in($user, ['name', 'email', 'phone'], $search))));

        return view('admin.websites', [
            'sites' => $sites->latest('id')->paginate(30)->withQueryString(),
            'filter' => $filter,
            'search' => $search,
            'template' => $template,
            'counts' => array_map(fn (string $key) => $this->filtered($key)->count(), array_combine(array_keys(self::FILTERS), array_keys(self::FILTERS))),
        ]);
    }

    private function filtered(string $filter): Builder
    {
        return match ($filter) {
            'online' => Site::online(),
            'unpublished' => Site::whereNull('published_at'),
            'stores' => Site::whereNotNull('store'),
            'off' => Site::where(fn (Builder $query) => $query->whereNotNull('disabled_at')->orWhereRelation('user', 'disabled_at', '!=', null)),
            default => Site::query(),
        };
    }

    public function show(Site $site): View
    {
        $site->load('user')->loadCount(['images', 'videos', 'products', 'orders',
            'events as views_count' => fn (Builder $query) => $query->where('type', 'view')->where('created_at', '>=', now()->subDays(30))]);

        return view('admin.website', [
            'site' => $site,
            'pages' => array_column($site->draft['pages'] ?? [], 'title'),
            'published' => $site->activities()->where('type', 'site.published')->count(),
            'activity' => $site->activities()->with(['user', 'admin'])->latest('updated_at')->latest('id')->paginate(25)->fragment('activity'),
        ]);
    }

    public function disable(Site $site): RedirectResponse
    {
        $site->forceFill(['disabled_at' => now()])->save();
        Activity::record('site.disabled', $site->user, $site);

        return back()->with('status', "{$site->address()} is offline. Visitors read that it is not available at the moment.");
    }

    public function enable(Site $site): RedirectResponse
    {
        $site->forceFill(['disabled_at' => null])->save();
        Activity::record('site.enabled', $site->user, $site);

        return back()->with('status', $site->user->disabled_at
            ? "{$site->address()} is switched on, but the account of the owner is still switched off."
            : "{$site->address()} is back online.");
    }

    public function destroy(Request $request, Site $site, DeleteSite $delete): RedirectResponse
    {
        if (Str::lower(trim((string) $request->string('confirm_name'))) !== $site->subdomain) {
            throw ValidationException::withMessages(['confirm_name' => "Type {$site->subdomain} to delete this website."])->errorBag('delete');
        }

        [$owner, $address] = [$site->user, $site->address()];
        $delete($site);
        Activity::record('site.deleted', $owner, detail: $address);

        return redirect()->route('admin.users.show', $owner)->with('status', "{$address} is deleted. The name is free again.");
    }
}
