<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Order;
use App\Models\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request, Site $site): View
    {
        $status = $request->query('status');
        $status = is_string($status) && isset(Order::STATUSES[$status]) ? $status : null;
        $search = trim((string) $request->query('q'));

        return view('store.orders', [
            'site' => $site,
            'current' => $status,
            'search' => $search,
            'counts' => $site->orders()->toBase()->selectRaw('status, count(*) as number')->groupBy('status')->pluck('number', 'status'),
            'orders' => $site->orders()->withSum('items as pieces', 'quantity')
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                    ->where('number', ltrim($search, '#'))->orWhereLike('name', "%{$search}%")->orWhereLike('phone', "%{$search}%")))
                ->latest('id')->paginate(25)->withQueryString(),
        ]);
    }

    public function show(Site $site, Order $order): View
    {
        return view('store.order', [
            'site' => $site,
            'order' => $order->load('items'),
            'before' => $site->orders()->where('phone', $order->phone)->whereKeyNot($order->id)->count(),
        ]);
    }

    public function update(Request $request, Site $site, Order $order): RedirectResponse
    {
        $data = $request->validate(['status' => ['sometimes', Rule::in(array_keys(Order::STATUSES))], 'paid' => ['sometimes', 'boolean']]);

        if (isset($data['status'])) {
            $order->moveTo($data['status']);
            // Cash is in the hands of the owner once the parcel has arrived.
            if ($data['status'] === 'delivered' && $order->payment === 'cod' && ! $order->paid_at) {
                $order->update(['paid_at' => now()]);
            }
        }
        if (isset($data['paid'])) {
            $order->update(['paid_at' => $data['paid'] ? now() : null]);
        }

        Activity::record('order.changed', $site->user, $site, "#{$order->number}");

        return back()->with('status', "Order #{$order->number} is saved.");
    }
}
