<?php

namespace App\Builder;

use App\Models\Product;
use App\Models\Site;
use App\Models\SiteImage;
use App\Store\Samples;
use App\Support\Money;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/** Makes the HTML of one page. The builder, the preview and the published website all use it. */
class Renderer
{
    /** What stands for the color behind the text when that is a picture. */
    private const DARK_PICTURE = '#222230';

    private const LIGHT_PICTURE = '#f3efe9';

    /** The settings of the shop, or null when nothing can be bought here. */
    public ?array $shop = null;

    /** A page that is not made of sections, such as a product: its view, and what the view needs. */
    public string $view = '';

    public array $data = [];

    /** The picture other apps show next to a link to this page. */
    public string $picture = '';

    private ?Site $site = null;

    /** Products to show when there is no website yet. */
    private ?Collection $samples = null;

    /**
     * @param  array<string, mixed>  $doc  A document from Document::clean()
     * @param  array<string, mixed>  $page
     * @param  string  $base  What comes before the links between pages
     */
    public function __construct(
        public readonly array $doc,
        public readonly array $page,
        public readonly bool $editing = false,
        private readonly string $base = '',
    ) {}

    public static function find(array $doc, string $slug, string $base = ''): ?self
    {
        $page = collect($doc['pages'])->firstWhere('slug', $slug);

        return $page ? new self($doc, $page, base: $base) : null;
    }

    /** Connects the page with the shop of the website. */
    public function for(Site $site): self
    {
        $this->site = $site;
        $this->shop = $site->shop();

        return $this;
    }

    public function withSamples(?string $set): self
    {
        $this->samples = $set ? Samples::show($set) : null;
        $this->shop = $set ? Site::STORE : null;

        return $this;
    }

    /** @return Collection<int, Product> The newest products, of one category or of all */
    public function products(string $category, int $count): Collection
    {
        if ($this->samples) {
            return $this->samples->take($count);
        }

        return ! $this->shop ? collect() : $this->site->products()->visible()
            ->when($category !== '', fn ($query) => $query->whereRelation('category', 'slug', $category))
            ->latest('id')->limit($count)->get();
    }

    public function price(int $amount): string
    {
        return Money::format($amount, $this->shop['currency']);
    }

    /** @return array<string, string> */
    public function payments(): array
    {
        return $this->site?->payments() ?? [];
    }

    /** The words of the shop in the language of the website. */
    public function say(string $text, array $values = []): string
    {
        return __($text, $values, $this->language());
    }

    public function siteId(): int
    {
        return $this->site?->id ?? 0;
    }

    public function whatsapp(string $text): string
    {
        return 'https://wa.me/'.self::digits($this->shop['whatsapp']).'?text='.rawurlencode($text);
    }

    /** The document for a page that does not exist, in the design of the website. */
    public static function missing(array $doc): self
    {
        $page = Document::clean(['pages' => [Presets::missingPage()]], 0)['pages'][0];

        return new self($doc, $page);
    }

    public function name(): string
    {
        return $this->doc['settings']['title'] ?: ($this->doc['header']['name'] ?: $this->doc['pages'][0]['title']);
    }

    public function title(): string
    {
        return $this->page['slug'] === '' ? $this->name() : $this->page['title'].' · '.$this->name();
    }

    public function description(): string
    {
        return $this->page['description'] ?: $this->doc['settings']['description'];
    }

    public function language(): string
    {
        return $this->doc['settings']['language'];
    }

    public function direction(): string
    {
        return in_array($this->language(), ['ur', 'ar'], true) ? 'rtl' : 'ltr';
    }

    /** The ID of the owner's TikTok Pixel, or an empty string. */
    public function pixel(): string
    {
        return $this->doc['settings']['tiktok'] ?? '';
    }

    // Marks for the builder ------------------------------------------------------------------

    public function mark(array $node, string $kind): HtmlString
    {
        return new HtmlString($this->editing ? 'data-id="'.e($node['id']).'" data-kind="'.$kind.'"' : '');
    }

    /** Lets a person type straight into the page. */
    public function edit(string $path, string $placeholder = 'Type here', bool $rich = false): HtmlString
    {
        return new HtmlString($this->editing
            ? 'data-edit="'.e($path).'" data-placeholder="'.e($placeholder).'" spellcheck="true"'.($rich ? ' data-rich' : '')
            : '');
    }

    // Colors ---------------------------------------------------------------------------------

    public function css(string $color): ?string
    {
        return match (true) {
            $color === '' => null,
            $color[0] === '$' => 'var(--'.substr($color, 1).')',
            default => $color,
        };
    }

    public function hex(string $color): string
    {
        return $color !== '' && $color[0] === '$' ? $this->doc['theme'][substr($color, 1)] : $color;
    }

    /** Black or white, whichever is easier to read on this color. */
    public static function on(string $hex): string
    {
        return self::contrast($hex, '#ffffff') >= 3.6 ? '#ffffff' : '#15151f';
    }

    public static function contrast(string $one, string $two): float
    {
        $light = function (string $hex) {
            [$r, $g, $b] = array_map(function (string $part) {
                $value = hexdec($part) / 255;

                return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
            }, str_split(substr($hex, 1), 2));

            return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
        };
        $a = $light($one);
        $b = $light($two);

        return (max($a, $b) + 0.05) / (min($a, $b) + 0.05);
    }

    /** The color behind the content of a section or column. */
    public function ground(array $node, string $outer): string
    {
        // A picture counts as dark, because white text is the automatic choice on it. Dark text means a light picture.
        if (! empty($node['image'])) {
            return $this->isLightPicture($node) ? self::LIGHT_PICTURE : self::DARK_PICTURE;
        }
        if (! empty($node['glass'])) {
            return $node['background'] === '' ? $outer : self::mix($this->hex($node['background']), $outer, 0.55);
        }

        return $node['background'] === '' ? $outer : $this->hex($node['background']);
    }

    /** True when dark text was chosen on a picture. */
    public function isLightPicture(array $section): bool
    {
        return $section['color'] !== '' && self::on($this->hex($section['color'])) === '#ffffff';
    }

    private static function mix(string $one, string $two, float $part): string
    {
        $values = array_map(fn (string $a, string $b) => (int) round(hexdec($a) * $part + hexdec($b) * (1 - $part)), str_split(substr($one, 1), 2), str_split(substr($two, 1), 2));

        return vsprintf('#%02x%02x%02x', $values);
    }

    /** The first section, when the header is supposed to lie on top of it. */
    public function sectionBelowHeader(): ?array
    {
        $first = $this->page['sections'][0] ?? null;

        return ($this->doc['header']['overlay'] ?? false) && $first && ($first['image'] || $first['background'] !== '') ? $first : null;
    }

    /** @param  array{color: string, background: string, image?: string}  $node */
    public function box(array $node, string $ground): string
    {
        $own = $node['background'] !== '' || ! empty($node['image']);

        $background = $this->css($node['background']);
        if (! empty($node['glass'])) {
            $light = self::on($ground) === '#15151f';
            $background = $background ? "color-mix(in srgb, {$background} 55%, transparent)" : ($light ? 'rgb(255 255 255 / 0.45)' : 'rgb(16 16 24 / 0.34)');
        }

        return $this->style([
            'background-color' => $background,
            'color' => $this->css($node['color']) ?? ($own ? self::on($ground) : null),
        ]);
    }

    /** The main color, or the text color where the main color would be invisible. */
    public function accent(string $ground, string $own = ''): string
    {
        $color = $own === '' ? '$accent' : $own;

        return self::contrast($this->hex($color), $ground) < 1.9 ? 'currentColor' : $this->css($color);
    }

    public function buttonStyle(array $button, string $ground): string
    {
        $color = $button['color'] === '' ? '$accent' : $button['color'];
        $hex = $this->hex($color);
        $visible = self::contrast($hex, $ground) >= 1.5;
        // Words without a filled shape need more contrast, and on a picture nobody knows the color behind them.
        $onPicture = in_array($ground, [self::DARK_PICTURE, self::LIGHT_PICTURE], true);
        $line = $onPicture && $button['color'] === '' || self::contrast($hex, $ground) < 3 ? 'currentColor' : $this->css($color);

        return $this->style([
            '--button' => $visible ? $this->css($color) : self::on($ground),
            '--on-button' => $visible ? self::on($hex) : $ground,
            '--button-line' => $line,
        ]);
    }

    // Output ---------------------------------------------------------------------------------

    /** @param  array<string, string|int|null>  $rules */
    public function style(array $rules): string
    {
        return collect($rules)
            ->reject(fn ($value) => $value === null || $value === '')
            ->map(fn ($value, string $name) => "{$name}:{$value}")
            ->implode(';');
    }

    public function href(string $link): string
    {
        if ($link === '') {
            return '#';
        }

        return $link[0] === '/' ? $this->base.$link : ($link[0] === '#' ? $this->anchor($link) : $link);
    }

    /** A link such as #contact also works on the pages that do not have that section themselves. */
    private function anchor(string $link): string
    {
        $has = fn (array $page) => in_array(substr($link, 1), array_column($page['sections'], 'anchor'), true);
        if ($has($this->page)) {
            return $link;
        }
        $page = collect($this->doc['pages'])->first($has);

        return $page ? $this->base.'/'.$page['slug'].$link : $link;
    }

    public function isCurrent(string $link): bool
    {
        return $link === '/'.$this->page['slug'];
    }

    public function srcset(string $src): string
    {
        return SiteImage::small($src).' 800w, '.$src.' 1800w';
    }

    public function themeStyle(): string
    {
        $theme = $this->doc['theme'];
        $font = fn (string $key) => "'".Schema::FONTS[$key][0]."', ".Schema::FONTS[$key][1];

        return $this->style([
            '--accent' => $theme['accent'],
            '--on-accent' => self::on($theme['accent']),
            '--background' => $theme['background'],
            '--surface' => $theme['surface'],
            '--text' => $theme['text'],
            '--heading-font' => $font($theme['headingFont']),
            '--body-font' => $font($theme['bodyFont']),
            '--base' => ['s' => '1rem', 'm' => '1.0625rem', 'l' => '1.1875rem'][$theme['size']],
            '--corner' => ['none' => '0px', 's' => '10px', 'l' => '24px'][$theme['corners']],
            '--button-corner' => ['none' => '0px', 's' => '8px', 'pill' => '999px'][$theme['buttons']],
        ]);
    }

    /** Days, hours, minutes and seconds that are left. JavaScript keeps them going. */
    public static function left(string $until): array
    {
        $seconds = max(0, (int) strtotime($until) - now()->timestamp);

        return ['Days' => intdiv($seconds, 86400), 'Hours' => intdiv($seconds, 3600) % 24, 'Minutes' => intdiv($seconds, 60) % 60, 'Seconds' => $seconds % 60];
    }

    public function fontsUrl(): string
    {
        $theme = $this->doc['theme'];
        $families = array_unique([$theme['headingFont'].':600,700', $theme['bodyFont'].':400,500,600,700']);

        return 'https://fonts.bunny.net/css?family='.implode('|', $families).'&display=swap';
    }

    /** Turns a YouTube or Vimeo link into its player, or null for anything else. */
    public static function player(string $url): ?string
    {
        if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/))([\w-]{11})~', $url, $match)) {
            return "https://www.youtube-nocookie.com/embed/{$match[1]}";
        }

        return preg_match('~vimeo\.com/(?:video/)?(\d{6,12})~', $url, $match) ? "https://player.vimeo.com/video/{$match[1]}" : null;
    }

    public static function digits(string $phone): string
    {
        return preg_replace('/\D/', '', $phone);
    }

    public function phone(string $phone): string
    {
        return 'tel:'.(Str::startsWith(trim($phone), '+') ? '+' : '').self::digits($phone);
    }
}
