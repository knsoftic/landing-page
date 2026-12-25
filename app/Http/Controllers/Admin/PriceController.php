<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Setting;
use App\Support\Money;
use App\Support\NamePrice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Prices of the names, and the accounts customers pay to. */
class PriceController extends Controller
{
    public function edit(): View
    {
        return view('admin.prices', ['settings' => NamePrice::settings(), 'labels' => NamePrice::labels()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'currency' => ['required', Rule::in(array_keys(Money::CURRENCIES))],
            'steps' => ['required', 'array:'.implode(',', array_keys(NamePrice::STEPS))],
            'steps.*' => ['nullable', ...Money::RULES],
            'methods' => ['nullable', 'array', 'max:'.NamePrice::MAX_METHODS],
            'methods.*.name' => ['nullable', 'string', 'max:60'],
            'methods.*.holder' => ['nullable', 'string', 'max:80'],
            'methods.*.number' => ['nullable', 'string', 'max:60'],
            'methods.*.note' => ['nullable', 'string', 'max:300'],
        ], Money::MESSAGES);

        $methods = [];
        foreach ($data['methods'] ?? [] as $index => $row) {
            $row = array_map(fn (string $key) => trim($row[$key] ?? ''), ['name' => 'name', 'holder' => 'holder', 'number' => 'number', 'note' => 'note']);
            if (implode('', $row) === '') {
                continue;
            }
            if ($row['name'] === '' || $row['number'] === '') {
                throw ValidationException::withMessages(["methods.{$index}" => 'Write the name of the method and the account number.']);
            }
            if (in_array($row['name'], array_column($methods, 'name'), true)) {
                throw ValidationException::withMessages(["methods.{$index}" => 'You already have a method with this name.']);
            }
            $methods[] = $row;
        }

        $steps = [];
        foreach (array_keys(NamePrice::STEPS) as $from) {
            $steps[$from] = Money::parse($data['steps'][$from] ?? 0);
        }
        $on = $request->boolean('on');
        if ($on && ! $methods && array_sum($steps) > 0) {
            throw ValidationException::withMessages(['on' => 'Add at least one payment method first, so that customers know where to send the money.']);
        }

        Setting::updateOrCreate(['key' => 'prices'], ['value' => ['on' => $on, 'currency' => $data['currency'], 'steps' => $steps, 'methods' => $methods]]);

        Activity::record('prices.changed');

        return back()->with('status', $on ? 'Saved. New orders use these prices.' : 'Saved. Names cost nothing at the moment.');
    }
}
