<?php

namespace App\Builder;

use Illuminate\Support\Str;

/** Turns whatever the browser sent into a website the renderer can trust. Unknown or wrong values are dropped. */
class Document
{
    private const MAX_PAGES = 20;

    private const MAX_SECTIONS = 40;

    private const MAX_BLOCKS = 30;

    /** Folders that exist on every subdomain. */
    public const RESERVED_SLUGS = ['css', 'js', 'media', 'stock', 'storage', 'build', 'shop', 'cart', 'checkout', 'order'];

    /** @var array<string, true> */
    private array $ids = [];

    private function __construct(private int $siteId) {}

    /**
     * @param  array<mixed>  $input
     * @return array<string, mixed>
     */
    public static function clean(array $input, int $siteId): array
    {
        $self = new self($siteId);

        return [
            'theme' => $self->fields(Schema::theme(), $input['theme'] ?? null),
            'header' => $self->fields(Schema::header(), $input['header'] ?? null),
            'footer' => $self->fields(Schema::footer(), $input['footer'] ?? null),
            'settings' => $self->fields(Schema::settings(), $input['settings'] ?? null),
            'pages' => $self->pages($input['pages'] ?? null),
        ];
    }

    /** True for the website's own pictures and the ready ones. */
    public static function isPicture(string $url, int $siteId): bool
    {
        return preg_match("~\A/media/{$siteId}/[a-z0-9]+\.webp\z~", $url) || Stock::has($url);
    }

    /** True for the website's own videos and the ready ones. */
    public static function isVideo(string $url, int $siteId): bool
    {
        return preg_match("~\A/media/{$siteId}/[a-z0-9]+-\d{1,4}x\d{1,4}\.(?:mp4|webm)\z~", $url) || isset(Stock::videos()[$url]);
    }

    private function pages(mixed $input): array
    {
        $pages = [];
        $slugs = [];

        foreach ($this->list($input, self::MAX_PAGES) as $page) {
            // The first page is always the home page.
            $slug = $pages ? $this->slug($page['slug'] ?? null, $slugs) : '';
            $slugs[] = $slug;
            $pages[] = [
                'id' => $this->id($page),
                'slug' => $slug,
                ...$this->fields(Schema::page(), $page),
                'sections' => array_map($this->section(...), $this->list($page['sections'] ?? null, self::MAX_SECTIONS)),
            ];
        }

        return $pages ?: [['id' => $this->id([]), 'slug' => '', 'title' => 'Home', 'description' => '', 'sections' => []]];
    }

    /** @param  list<string>  $taken */
    private function slug(mixed $value, array $taken): string
    {
        $slug = Str::limit(Str::slug(is_string($value) ? $value : ''), 40, '') ?: 'page';
        $name = $slug;

        for ($number = 2; in_array($name, [...$taken, ...self::RESERVED_SLUGS], true); $number++) {
            $name = "{$slug}-{$number}";
        }

        return $name;
    }

    private function section(array $input): array
    {
        $section = ['id' => $this->id($input), ...$this->fields(Schema::section(), $input)];
        $section['anchor'] = Str::slug($section['anchor']);

        $count = Schema::LAYOUTS[$section['layout']];
        $columns = array_map($this->column(...), $this->list($input['columns'] ?? null, 4));
        while (count($columns) < $count) {
            $columns[] = $this->column([]);
        }

        // With fewer columns than before, the blocks of the extra ones move to the last column.
        foreach (array_splice($columns, $count) as $extra) {
            array_push($columns[$count - 1]['blocks'], ...$extra['blocks']);
        }

        return $section + ['columns' => $columns];
    }

    private function column(array $input): array
    {
        $types = Schema::blocks();
        $blocks = [];

        foreach ($this->list($input['blocks'] ?? null, self::MAX_BLOCKS) as $block) {
            $type = $block['type'] ?? null;
            if (is_string($type) && isset($types[$type])) {
                $blocks[] = ['id' => $this->id($block), 'type' => $type, ...$this->fields($types[$type]['fields'], $block)];
            }
        }

        return ['id' => $this->id($input), ...$this->fields(Schema::column(), $input), 'blocks' => $blocks];
    }

    private function fields(array $fields, mixed $input): array
    {
        $input = is_array($input) ? $input : [];
        $clean = [];

        foreach ($fields as $field) {
            $clean[$field['key']] = $this->value($field, array_key_exists($field['key'], $input) ? $input[$field['key']] : $field['default']);
        }

        return $clean;
    }

    private function value(array $field, mixed $value): mixed
    {
        // Laravel turns empty strings into null on the way in.
        $text = is_scalar($value) ? (string) $value : '';

        return match ($field['type']) {
            'text' => Str::limit(trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $text)), $field['max'], ''),
            'area' => Str::limit(trim(preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/', '', $text)), $field['max'], ''),
            'rich' => RichText::clean(mb_strcut($text, 0, $field['max'])),
            'link' => Link::clean($text),
            'image' => self::isPicture($text, $this->siteId) ? $text : '',
            'video' => self::isVideo($text, $this->siteId) ? $text : '',
            'category' => preg_match('/\A[a-z0-9-]{1,70}\z/', $text) ? $text : '',
            'pixel' => self::pixel($text),
            'moment' => preg_match('/\A20\d\d-[01]\d-[0-3]\dT[0-2]\d:[0-5]\dZ\z/', $text) && strtotime($text) ? $text : '',
            'hex' => preg_match('/\A#[0-9a-f]{6}\z/i', $text) ? strtolower($text) : $field['default'],
            'color' => preg_match('/\A(#[0-9a-f]{6}|\$(accent|background|surface|text))?\z/i', $text) ? strtolower($text) : '',
            'select', 'icon' => array_key_exists($text, $field['options']) ? $text : $field['default'],
            'toggle' => (bool) $value,
            'range' => max($field['min'], min($field['max'], (int) $text)),
            'items' => array_map(fn (array $item) => $this->fields($field['fields'], $item), $this->list($value, $field['max'])),
        };
    }

    /** The ID of a TikTok Pixel. Many people copy the whole code, so the ID is taken out of it and the code is dropped. */
    private static function pixel(string $text): string
    {
        $id = preg_match('/ttq\.load\(\s*[\'"]([a-z0-9]+)[\'"]/i', $text, $match) ? $match[1] : trim($text);

        return preg_match('/\A[a-z0-9]{20}\z/i', $id) ? strtoupper($id) : '';
    }

    /** @return list<array<mixed>> */
    private function list(mixed $value, int $max): array
    {
        return array_slice(array_values(array_filter(is_array($value) ? $value : [], is_array(...))), 0, $max);
    }

    private function id(array $input): string
    {
        $id = $input['id'] ?? null;

        if (! is_string($id) || ! preg_match('/\A[a-z0-9]{8}\z/', $id) || isset($this->ids[$id])) {
            $id = Str::lower(Str::random(8));
        }
        $this->ids[$id] = true;

        return $id;
    }
}
