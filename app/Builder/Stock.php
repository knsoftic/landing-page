<?php

namespace App\Builder;

/** Pictures in public/stock that every website may use. They were drawn for this project, so nobody else owns them. */
class Stock
{
    /** File name => what the picture shows. */
    public const PICTURES = [
        'scene-beauty' => 'Serum, cream and perfume on a round stand',
        'scene-audio' => 'Headphones, earbuds and a speaker in dark light',
        'scene-living' => 'Living room with sofa, lamp and plant',
        'scene-cafe' => 'Coffee, cookies and a donut on a wooden table',
        'scene-gym' => 'Dumbbells and a kettlebell in dark light',
        'scene-desk' => 'Desk with laptop, mug, plant and book',
        'scene-fashion' => 'Leather bag, sunglasses and cap on steps',
        'scene-bakery' => 'Cake, cupcake, macarons and a donut',
        'scene-home' => 'Vase, bowl and candle in warm sunlight',
        'view-dawn' => 'Mountains at dawn',
        'view-night' => 'Mountains under the moon',
        'view-dunes' => 'Sand dunes',
        'view-sea' => 'Sunset over the sea',
        'view-forest' => 'Forest in the mist',
        'view-city' => 'City at night',
        'silk-gold' => 'Dark waves with gold edges',
        'silk-violet' => 'Violet waves',
        'silk-light' => 'Soft cream waves',
        'glow-teal' => 'Green and blue glow',
        'glow-sunset' => 'Red and orange glow',
        'spheres' => 'Colored spheres',
        'twist' => 'Twisted column',
        'hoops' => 'Rings around a ball',
        'blocks' => 'Colored blocks',
        'knot' => 'Green and gold knot',
        'vase' => 'Ribbed vase with dry branches',
        'mug' => 'Two-colored mug',
        'bowl' => 'Bowl with fruit',
        'lamp' => 'Table lamp',
        'clock' => 'Round clock',
        'plant' => 'Plant in a pot',
        'candle' => 'Candle in a glass',
        'serum' => 'Serum bottle with dropper',
        'jar' => 'Cream jar with gold lid',
        'perfume' => 'Perfume bottle',
        'lipstick' => 'Red lipstick',
        'soap' => 'Two bars of soap',
        'speaker' => 'Round speaker',
        'headphones' => 'Headphones',
        'watch' => 'Watch with leather strap',
        'camera' => 'Camera with leather body',
        'phone' => 'Phone',
        'earbuds' => 'Earbuds in their case',
        'bag' => 'Leather handbag',
        'sunglasses' => 'Sunglasses',
        'ring' => 'Gold ring with a stone',
        'hat' => 'Cap',
        'donut' => 'Pink donut',
        'cupcake' => 'Cupcake with a cherry',
        'macaron' => 'Three macarons',
        'cookie' => 'Butter cookies',
        'cake' => 'Cake with berries',
        'coffee' => 'Cup of coffee',
    ];

    /** Short films without sound that begin where they end. The file name also tells the size. */
    public const VIDEOS = [
        'film-phone' => 'Phone with a colorful screen',
        'film-headphones' => 'Headphones turning around',
        'film-serum' => 'Serum bottle and cream jar',
    ];

    public static function video(string $name): string
    {
        return "/stock/{$name}-720x720.mp4";
    }

    /** @return array<string, string> Address => what it shows */
    public static function videos(): array
    {
        return array_combine(array_map(self::video(...), array_keys(self::VIDEOS)), array_values(self::VIDEOS));
    }

    public static function url(string $name): string
    {
        return "/stock/{$name}.webp";
    }

    public static function has(string $url): bool
    {
        return preg_match('~\A/stock/([a-z-]+)\.webp\z~', $url, $match) && isset(self::PICTURES[$match[1]]);
    }

    /** @return array<string, string> Address => what it shows */
    public static function pictures(): array
    {
        return array_combine(array_map(self::url(...), array_keys(self::PICTURES)), array_values(self::PICTURES));
    }
}
