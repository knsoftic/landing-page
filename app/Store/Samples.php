<?php

namespace App\Store;

use App\Builder\Stock;
use App\Models\Product;
use App\Models\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Products a new store can start with. They are marked, so the owner knows which ones to replace. */
class Samples
{
    public const SETS = ['home' => 'Home and living', 'beauty' => 'Beauty', 'gadgets' => 'Gadgets', 'fashion' => 'Bags and accessories', 'bakery' => 'Cakes and coffee'];

    /** Set => list of [picture, name, category, price, old price, description, options] */
    private const PRODUCTS = [
        'home' => [
            ['vase', 'Ribbed vase', 'Decor', 2900, 3500, "White ceramic with fine ribs. Looks good with dry branches or with nothing at all.\n\nHeight: write it here", []],
            ['mug', 'Two-tone mug', 'Kitchen', 950, null, 'Holds a big coffee and keeps it warm. Safe in the dishwasher.', ['Color' => ['Teal', 'Sand', 'Black']]],
            ['bowl', 'Fruit bowl', 'Kitchen', 1850, null, 'Deep and heavy, so it stays where you put it.', []],
            ['lamp', 'Table lamp', 'Light', 6500, 7900, 'Soft, warm light for the corner next to your sofa.', []],
            ['clock', 'Round clock', 'Decor', 3200, null, 'Runs without a sound. One battery is enough.', []],
            ['plant', 'Green friend', 'Decor', 1400, null, 'Needs water twice a month and forgives you when you forget.', []],
            ['candle', 'Amber candle', 'Light', 1200, null, 'Smells of wood and vanilla.', ['Size' => ['Small', 'Large']]],
            ['soap', 'Olive soap', 'Bath', 450, null, 'Two bars, cut by hand.', []],
        ],
        'beauty' => [
            ['serum', 'Morning serum', 'Skin', 2400, 2900, "A few drops on a clean face, before your cream.\n\nWhat is inside: write it here", ['Size' => ['30 ml', '50 ml']]],
            ['jar', 'Night cream', 'Skin', 1900, null, 'Rich, but gone in a minute.', []],
            ['perfume', 'Rose perfume', 'Perfume', 4800, null, 'Roses first, then warm wood.', ['Size' => ['50 ml', '100 ml']]],
            ['lipstick', 'Red lipstick', 'Make-up', 1300, null, 'One stroke is enough.', ['Color' => ['Classic red', 'Rose', 'Plum']]],
            ['soap', 'Olive soap', 'Skin', 450, null, 'Two bars, cut by hand.', []],
            ['candle', 'Calm candle', 'Gifts', 1200, null, 'For the hour after a long day.', []],
        ],
        'gadgets' => [
            ['headphones', 'Studio headphones', 'Sound', 12900, 15500, "Soft cushions and a clear sound.\n\nBattery and warranty: write them here", ['Color' => ['Cream', 'Black']]],
            ['earbuds', 'Pocket earbuds', 'Sound', 5900, null, 'The case fits into the smallest pocket.', []],
            ['speaker', 'Round speaker', 'Sound', 7400, null, 'Fills the room from one corner.', ['Color' => ['Blue', 'Grey']]],
            ['watch', 'Leather watch', 'Watches', 9800, null, 'Blue dial, gold case and a strap that gets better with time.', []],
            ['camera', 'Travel camera', 'Photo', 48000, 52000, 'Light enough to take everywhere.', []],
            ['phone', 'Phone', 'Phones', 65000, null, 'Bright screen and a battery for the whole day.', ['Memory' => ['128 GB', '256 GB']]],
        ],
        'fashion' => [
            ['bag', 'Leather handbag', 'Bags', 8900, 10500, "Room for a book, a bottle and everything else.\n\nMaterial and size: write them here", ['Color' => ['Cognac', 'Black']]],
            ['sunglasses', 'Tortoise sunglasses', 'Accessories', 3400, null, 'Large, light and safe for your eyes.', []],
            ['ring', 'Gold ring', 'Jewelry', 14500, null, 'One stone, simple lines.', ['Size' => ['15', '16', '17', '18']]],
            ['hat', 'Two-tone cap', 'Accessories', 1600, null, 'One size, with a strap at the back.', []],
            ['watch', 'Leather watch', 'Accessories', 9800, null, 'Blue dial, gold case and a leather strap.', []],
            ['perfume', 'Rose perfume', 'Perfume', 4800, null, 'Roses first, then warm wood.', []],
        ],
        'bakery' => [
            ['cake', 'Berry cake', 'Cakes', 3200, null, "Chocolate on top, cream inside. Please order one day before.\n\nWhat is inside: write it here", ['Size' => ['1 kg', '2 kg']]],
            ['cupcake', 'Cherry cupcake', 'Small things', 280, null, 'Baked every morning.', []],
            ['donut', 'Pink donut', 'Small things', 220, null, 'With sprinkles, of course.', []],
            ['macaron', 'Macarons, box of 6', 'Small things', 950, null, 'Three flavors, two of each.', []],
            ['cookie', 'Butter cookies', 'Small things', 450, 550, 'Crisp outside, soft inside.', []],
            ['coffee', 'Cappuccino', 'Drinks', 420, null, 'Two shots and warm milk.', ['Milk' => ['Cow', 'Oat']]],
        ],
    ];

    /** Products that are not saved, for pictures of a design. */
    public static function show(string $set): Collection
    {
        return collect(self::PRODUCTS[$set])->map(fn (array $row) => new Product(self::fields($row) + ['slug' => Str::slug($row[1])]));
    }

    public static function add(Site $site, string $set): void
    {
        $categories = [];
        foreach (self::PRODUCTS[$set] as $row) {
            $categories[$row[2]] ??= $site->categories()->firstOrCreate(['slug' => Str::slug($row[2])], ['name' => $row[2]]);
        }
        // The first one of the list is the newest, so it also comes first in the shop.
        foreach (array_reverse(self::PRODUCTS[$set]) as $row) {
            $site->products()->create(self::fields($row) + [
                'slug' => Product::freeSlug($site, $row[1]),
                'product_category_id' => $categories[$row[2]]->id,
                'is_sample' => true,
            ]);
        }
    }

    private static function fields(array $row): array
    {
        [$picture, $name, , $price, $old, $description, $options] = $row;

        return [
            'name' => $name,
            'price' => $price * 100,
            'old_price' => $old ? $old * 100 : null,
            'description' => $description,
            'images' => [Stock::url($picture)],
            'options' => array_map(fn (string $name, array $values) => compact('name', 'values'), array_keys($options), $options),
        ];
    }
}
