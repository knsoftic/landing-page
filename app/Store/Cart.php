<?php

namespace App\Store;

use App\Models\Discount;
use App\Models\Product;
use App\Models\Site;
use Illuminate\Support\Collection;

/** What a customer wants to buy, with the prices of the shop. Nothing the browser says about prices is used. */
class Cart
{
    private const MAX_LINES = 50;

    private const MAX_QUANTITY = 99;

    /** @var Collection<int, array{product: Product, choices: list<string>, quantity: int, total: int}> */
    public Collection $lines;

    public int $subtotal = 0;

    public int $discount = 0;

    public int $delivery = 0;

    public int $total = 0;

    /** True when something the customer wanted is not there, or not as often. */
    public bool $changed = false;

    public ?Discount $code = null;

    public ?string $codeProblem = null;

    public function __construct(private Site $site, mixed $items, mixed $code = null)
    {
        $this->lines = $this->lines(array_slice(array_filter(is_array($items) ? $items : [], is_array(...)), 0, self::MAX_LINES));
        $this->subtotal = $this->lines->sum('total');
        if (is_string($code) && trim($code) !== '') {
            $this->useCode(strtoupper(trim($code)));
        }

        $settings = $site->storeSettings();
        $goods = $this->subtotal - $this->discount;
        $free = $settings['free_from'] !== null && $goods >= $settings['free_from'];
        $this->delivery = $this->lines->isEmpty() || $free ? 0 : $settings['delivery'];
        $this->total = $goods + $this->delivery;
    }

    private function lines(array $items): Collection
    {
        $products = $this->site->products()->visible()->findMany(array_filter(array_column($items, 'id'), is_numeric(...)))->keyBy('id');
        $left = $products->map(fn (Product $product) => $product->stock ?? PHP_INT_MAX);
        $lines = collect();

        foreach ($items as $item) {
            $product = is_numeric($item['id'] ?? null) ? $products->get((int) $item['id']) : null;
            $choices = $product ? $this->choices($product, $item['choices'] ?? []) : null;
            $wanted = max(1, min(self::MAX_QUANTITY, is_numeric($item['quantity'] ?? null) ? (int) $item['quantity'] : 1));
            $quantity = $choices === null ? 0 : min($wanted, $left[$product->id]);
            $this->changed = $this->changed || $quantity < $wanted;
            if ($quantity > 0) {
                $left[$product->id] -= $quantity;
                $lines->push(compact('product', 'choices', 'quantity') + ['total' => $product->price * $quantity]);
            }
        }

        return $lines;
    }

    /** @return ?list<string> One value for every option, or null when one is missing */
    private function choices(Product $product, mixed $chosen): ?array
    {
        $values = [];
        foreach ($product->options as $index => $option) {
            $value = is_array($chosen) ? ($chosen[$index] ?? null) : null;
            if (! in_array($value, $option['values'], true)) {
                return null;
            }
            $values[] = $value;
        }

        return $values;
    }

    private function useCode(string $code): void
    {
        $discount = $this->site->discounts()->usable()->where('code', $code)->first();
        if (! $discount) {
            $this->codeProblem = 'This code does not work.';
        } elseif ($this->subtotal < $discount->minimum) {
            $this->codeProblem = 'Your order is too small for this code.';
        } else {
            $this->code = $discount;
            $this->discount = $discount->off($this->subtotal);
        }
    }

    /** What the browser should remember. */
    public function items(): array
    {
        return $this->lines->map(fn (array $line) => ['id' => $line['product']->id, 'choices' => $line['choices'], 'quantity' => $line['quantity']])->values()->all();
    }

    public function count(): int
    {
        return $this->lines->sum('quantity');
    }
}
