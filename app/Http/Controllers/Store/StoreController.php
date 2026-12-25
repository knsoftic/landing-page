<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Site;
use App\Store\Sales;
use App\Store\Samples;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StoreController extends Controller
{
    private const LOW_STOCK = 5;

    /** The overview, or the form that opens a store. */
    public function show(Site $site): View
    {
        if ($site->store === null) {
            return view('store.start', ['site' => $site]);
        }

        $sales = new Sales($site);

        return view('store.show', [
            'site' => $site,
            'settings' => $site->storeSettings(),
            'daily' => $sales->daily(),
            'best' => $sales->best(),
            'waiting' => $site->orders()->where('status', 'new')->count(),
            'newest' => $site->orders()->latest('id')->limit(5)->get(),
            'low' => $site->products()->visible()->where('stock', '<=', self::LOW_STOCK)->orderBy('stock')->limit(8)->get(),
            'products' => $site->products()->count(),
            'samples' => $site->products()->where('is_sample', true)->count(),
        ]);
    }

    public function open(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'samples' => ['nullable', Rule::in(array_keys(Samples::SETS))],
        ]);

        // A second press must not add the products twice.
        $opened = Site::whereKey($site->id)->whereNull('store')->update(['store' => json_encode(['currency' => $data['currency']] + Site::STORE)]);
        if ($opened) {
            Activity::record('store.opened', $site->user, $site);
        }
        if ($opened && ($data['samples'] ?? null)) {
            Samples::add($site, $data['samples']);
        }

        return redirect()->route('store.show', $site)->with('status', 'Your store is open.');
    }

    /** Everybody who ordered, one row for every phone number. */
    public function customers(Request $request, Site $site): View
    {
        $search = trim((string) $request->query('q'));
        $currency = $site->storeSettings()['currency'];

        $people = $site->orders()->toBase()
            ->selectRaw("max(id) as newest, count(*) as orders, sum(case when status != 'cancelled' and currency = ? then total else 0 end) as total", [$currency])
            ->groupBy('phone');

        return view('store.customers', [
            'site' => $site,
            'search' => $search,
            'currency' => $currency,
            // The name and the city come from the newest order.
            'customers' => DB::table('orders')->joinSub($people, 'people', 'people.newest', '=', 'orders.id')
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query->whereLike('name', "%{$search}%")->orWhereLike('phone', "%{$search}%")->orWhereLike('city', "%{$search}%")))
                ->select('orders.name', 'orders.phone', 'orders.city', 'orders.created_at as last', 'people.orders', 'people.total')
                ->latest('orders.id')->paginate(30)->withQueryString(),
        ]);
    }

    public function settings(Site $site): View
    {
        return view('store.settings', ['site' => $site, 'settings' => $site->storeSettings()]);
    }

    public function update(Request $request, Site $site): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'delivery' => ['required', ...Money::RULES],
            'free_from' => ['nullable', ...Money::RULES],
            'transfer' => ['nullable', 'string', 'max:600'],
            'whatsapp' => ['nullable', 'string', 'regex:/\A\+?[0-9][0-9 ()\-]{7,20}\z/'],
            'note' => ['nullable', 'string', 'max:600'],
        ], [
            'whatsapp.regex' => 'Write the number with the country code, for example +92 300 1234567.',
        ] + Money::MESSAGES);

        $settings = [
            'open' => $request->boolean('open'),
            'currency' => $data['currency'],
            'delivery' => Money::parse($data['delivery']),
            'free_from' => filled($data['free_from'] ?? null) ? Money::parse($data['free_from']) : null,
            'cod' => $request->boolean('cod'),
            'transfer' => trim($data['transfer'] ?? ''),
            'whatsapp' => $data['whatsapp'] ?? '',
            'notify' => $request->boolean('notify'),
            'note' => trim($data['note'] ?? ''),
        ];
        if (! $settings['cod'] && $settings['transfer'] === '') {
            return back()->withInput()->withErrors(['cod' => 'Customers need at least one way to pay.']);
        }
        $site->update(['store' => $settings]);
        Activity::record('store.changed', $site->user, $site, together: true);

        return back()->with('status', 'Saved.');
    }

    /** Takes the sample products away, together with the categories nobody uses any more. */
    public function clear(Site $site): RedirectResponse
    {
        DB::transaction(function () use ($site) {
            $categories = $site->products()->where('is_sample', true)->pluck('product_category_id')->filter()->unique();
            $site->products()->where('is_sample', true)->delete();
            $site->categories()->whereIn('id', $categories)->whereDoesntHave('products')->delete();
        });

        return redirect()->route('store.products.index', $site)->with('status', 'The sample products are gone.');
    }
}
