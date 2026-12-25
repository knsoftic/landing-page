<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Discount;
use App\Models\Site;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscountController extends Controller
{
    public function index(Site $site): View
    {
        return view('store.discounts', [
            'site' => $site,
            'currency' => $site->storeSettings()['currency'],
            'discounts' => $site->discounts()->latest('id')->get(),
        ]);
    }

    public function store(Request $request, Site $site): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $data = $request->validate([
            'code' => ['required', 'max:30', 'regex:/\A[A-Z0-9_-]+\z/', Rule::unique('discounts')->where('site_id', $site->id)],
            'type' => ['required', 'in:percent,amount'],
            'value' => $request->input('type') === 'percent' ? ['required', 'integer', 'min:1', 'max:100'] : ['required', ...Money::RULES],
            'minimum' => ['nullable', ...Money::RULES],
            'limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.now(config('sites.time_zone'))->toDateString()],
        ], [
            'code.regex' => 'Use only letters, numbers and dashes.',
            'code.unique' => 'You already have this code.',
            'ends_on.after_or_equal' => 'This day is over.',
        ] + Money::MESSAGES);

        $site->discounts()->create([
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => $data['type'] === 'percent' ? (int) $data['value'] : Money::parse($data['value']),
            'minimum' => Money::parse($data['minimum'] ?? 0),
            'limit' => $data['limit'] ?? null,
            'ends_on' => $data['ends_on'] ?? null,
        ]);

        return back()->with('status', "The code {$data['code']} works now.");
    }

    public function update(Site $site, Discount $discount): RedirectResponse
    {
        $discount->update(['is_active' => ! $discount->is_active]);

        return back()->with('status', "The code {$discount->code} is ".($discount->is_active ? 'on.' : 'off.'));
    }

    public function destroy(Site $site, Discount $discount): RedirectResponse
    {
        $discount->delete();

        return back()->with('status', "The code {$discount->code} is deleted.");
    }
}
