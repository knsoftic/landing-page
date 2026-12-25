<?php

namespace App\Store;

use App\Models\Discount;
use App\Models\Order;
use App\Models\Product;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Notifications\OrderReceived;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Turns a cart into an order. */
class Checkout
{
    public static function place(Site $site, Request $request): Order
    {
        $settings = $site->storeSettings();
        $customer = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'phone' => ['required', 'string', 'max:30', 'regex:/\A\+?[0-9][0-9 ()\-]{6,}\z/'],
            'email' => ['nullable', 'string', 'email', 'max:160'],
            'address' => ['required', 'string', 'max:300'],
            'city' => ['required', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment' => ['required', Rule::in(array_keys($site->payments()))],
        ], [
            'required' => __('Please fill this in.'),
            'phone.regex' => __('This phone number does not look right.'),
            'email' => __('This email address does not look right.'),
            'payment.*' => __('Choose how you want to pay.'),
            'max' => __('This is too long.'),
        ]);

        $order = DB::transaction(function () use ($site, $request, $settings, $customer) {
            $cart = new Cart($site, $request->input('items'), $request->input('code'));
            if ($cart->lines->isEmpty() || $cart->changed || $cart->total !== $request->integer('total')) {
                throw ValidationException::withMessages(['cart' => __('Something in your cart has changed. Please look at it again.')]);
            }

            $order = $site->orders()->create($customer + [
                'number' => max(1000, (int) $site->orders()->max('number')) + 1,
                'token' => Str::lower(Str::random(32)),
                'currency' => $settings['currency'],
                'subtotal' => $cart->subtotal,
                'discount' => $cart->discount,
                'discount_code' => $cart->code?->code,
                'delivery' => $cart->delivery,
                'total' => $cart->total,
                'ip' => $request->ip(),
            ]);
            foreach ($cart->lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'name' => $line['product']->name,
                    'option' => implode(' / ', $line['choices']) ?: null,
                    'image' => $line['product']->image() ?: null,
                    'price' => $line['product']->price,
                    'quantity' => $line['quantity'],
                ]);

                // Two people can want the last one at the same moment. The second one gets the message above.
                if ($line['product']->stock !== null
                    && ! Product::whereKey($line['product']->id)->where('stock', '>=', $line['quantity'])->decrement('stock', $line['quantity'])) {
                    throw ValidationException::withMessages(['cart' => __('Something in your cart has just been sold. Please look at it again.')]);
                }
            }
            if ($cart->code && ! Discount::whereKey($cart->code->id)->usable()->increment('used')) {
                throw ValidationException::withMessages(['cart' => __('This code does not work any more. Please look at your cart again.')]);
            }

            return $order;
        }, 3);

        SiteEvent::record($site, $request, [
            'type' => 'order',
            'page' => '/cart',
            'label' => "#{$order->number} for ".$order->money($order->total),
            'zone' => is_string($request->input('zone')) ? $request->input('zone') : null,
        ]);
        if ($settings['notify']) {
            defer(fn () => $site->user->notify(new OrderReceived($order)));
        }

        return $order;
    }
}
