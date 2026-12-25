<?php

namespace App\Store;

use App\Builder\Renderer;
use App\Models\Product;
use App\Models\Site;

/** The pages of a shop: /shop, /shop/{product}, /cart and /order/{token}. They look like the rest of the website. */
class Storefront
{
    private const PER_PAGE = 24;

    /** The page for a path, or null when the shop has nothing there. */
    public static function find(Site $site, array $document, string $path, string $base = ''): ?Renderer
    {
        if (! preg_match('~\A(shop|cart|order)(?:/([a-z0-9-]+))?\z~', $path, $match) || ! $site->shop()) {
            return null;
        }
        $name = $match[2] ?? '';

        return match (true) {
            $match[1] === 'shop' && $name === '' => self::overview($site, $document, $base),
            $match[1] === 'shop' => self::product($site, $document, $base, $name),
            $path === 'cart' => self::page($site, $document, $base, 'cart', 'Cart', 'cart'),
            $match[1] === 'order' && $name !== '' => self::order($site, $document, $base, $name),
            default => null,
        };
    }

    private static function overview(Site $site, array $document, string $base): Renderer
    {
        $categories = $site->categories()->whereHas('products', fn ($query) => $query->visible())->orderBy('name')->get();
        $category = $categories->firstWhere('slug', request()->query('category'));

        return self::page($site, $document, $base, 'shop', $category->name ?? 'Shop', 'index', [
            'categories' => $categories,
            'category' => $category,
            'products' => $site->products()->visible()->when($category, fn ($query) => $query->where('product_category_id', $category->id))
                ->latest('id')->paginate(self::PER_PAGE)->withPath($base.'/shop')->withQueryString(),
        ]);
    }

    private static function product(Site $site, array $document, string $base, string $slug): ?Renderer
    {
        $product = $site->products()->visible()->where('slug', $slug)->first();
        if (! $product) {
            return null;
        }
        $others = $site->products()->visible()->whereKeyNot($product->id)
            ->orderByRaw('product_category_id = ? desc', [$product->product_category_id ?? 0])->latest('id')->limit(4)->get();

        return self::page($site, $document, $base, "shop/{$slug}", $product->name, 'product', compact('product', 'others'), (string) $product->description, $product->image());
    }

    private static function order(Site $site, array $document, string $base, string $token): ?Renderer
    {
        $order = $site->orders()->where('token', $token)->with('items')->first();

        return $order ? self::page($site, $document, $base, 'order', "#{$order->number}", 'order', compact('order')) : null;
    }

    private static function page(Site $site, array $document, string $base, string $slug, string $title, string $view, array $data = [], string $description = '', string $picture = ''): Renderer
    {
        $page = ['id' => 'shop', 'slug' => $slug, 'title' => $title, 'description' => mb_strimwidth(preg_replace('/\s+/', ' ', $description), 0, 160, '…'), 'sections' => []];
        $renderer = (new Renderer($document, $page, base: $base))->for($site);
        $renderer->view = "site.shop.{$view}";
        $renderer->data = $data;
        $renderer->picture = $picture;

        return $renderer;
    }

    /** What a visitor can say about a product in a WhatsApp message. */
    public static function question(Product $product, string $address): string
    {
        return "Hello, I have a question about {$product->name}: {$address}";
    }
}
