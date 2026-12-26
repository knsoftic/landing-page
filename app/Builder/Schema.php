<?php

namespace App\Builder;

/**
 * Everything a person can change in the builder, in one place.
 *
 * The builder screen draws its controls from these fields, and Document uses the same fields
 * to check what comes back.
 */
class Schema
{
    /** Font key on fonts.bunny.net => [name, fallback]. */
    public const FONTS = [
        'inter' => ['Inter', 'sans-serif'],
        'dm-sans' => ['DM Sans', 'sans-serif'],
        'poppins' => ['Poppins', 'sans-serif'],
        'montserrat' => ['Montserrat', 'sans-serif'],
        'nunito' => ['Nunito', 'sans-serif'],
        'space-grotesk' => ['Space Grotesk', 'sans-serif'],
        'archivo' => ['Archivo', 'sans-serif'],
        'outfit' => ['Outfit', 'sans-serif'],
        'manrope' => ['Manrope', 'sans-serif'],
        'sora' => ['Sora', 'sans-serif'],
        'syne' => ['Syne', 'sans-serif'],
        'jost' => ['Jost', 'sans-serif'],
        'cormorant-garamond' => ['Cormorant Garamond', 'serif'],
        'playfair-display' => ['Playfair Display', 'serif'],
        'lora' => ['Lora', 'serif'],
        'fraunces' => ['Fraunces', 'serif'],
        'merriweather' => ['Merriweather', 'serif'],
        'noto-nastaliq-urdu' => ['Noto Nastaliq Urdu', 'serif'],
        'noto-naskh-arabic' => ['Noto Naskh Arabic', 'serif'],
    ];

    /** Column layout => number of columns. */
    public const LAYOUTS = ['1' => 1, '1-1' => 2, '1-2' => 2, '2-1' => 2, '1-1-1' => 3, '1-1-1-1' => 4];

    private const SIZES = ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large', 'xl' => 'Extra large'];

    private const ALIGN = ['' => 'Auto', 'left' => 'Left', 'center' => 'Center', 'right' => 'Right'];

    private const HIDE = ['' => 'Everywhere', 'phone' => 'Not on phones', 'desktop' => 'Only on phones'];

    private const RATIOS = ['' => 'Original', '1-1' => 'Square', '4-3' => 'Landscape', '16-9' => 'Wide', '3-4' => 'Portrait'];

    private const VIDEO_RATIOS = ['' => 'Original', '16-9' => 'Wide', '1-1' => 'Square', '4-5' => 'Portrait', '9-16' => 'Phone'];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        return [
            'theme' => self::theme(),
            'header' => self::header(),
            'footer' => self::footer(),
            'settings' => self::settings(),
            'page' => self::page(),
            'section' => self::section(),
            'column' => self::column(),
            'blocks' => self::blocks(),
        ];
    }

    public static function theme(): array
    {
        $fonts = array_map(fn (array $font) => $font[0], self::FONTS);

        return [
            self::hex('accent', 'Main color', '#4338ca', 'Buttons, icons and links.'),
            self::hex('background', 'Background', '#ffffff'),
            self::hex('surface', 'Cards and light sections', '#f4f4f8'),
            self::hex('text', 'Text', '#1b1b29'),
            self::select('headingFont', 'Heading font', $fonts, 'dm-sans'),
            self::select('bodyFont', 'Text font', $fonts, 'inter'),
            self::select('size', 'Text size', ['s' => 'Small', 'm' => 'Normal', 'l' => 'Large'], 'm'),
            self::select('corners', 'Corners', ['none' => 'Square', 's' => 'Soft', 'l' => 'Round'], 's'),
            self::select('buttons', 'Button shape', ['none' => 'Square', 's' => 'Soft', 'pill' => 'Pill'], 's'),
        ];
    }

    public static function header(): array
    {
        return [
            self::toggle('show', 'Show the header', true),
            self::image('logo', 'Logo'),
            self::text('name', 'Name', 60, 'Shown when there is no logo.'),
            self::items('links', 'Menu', [self::text('text', 'Text', 40), self::link('link', 'Link')], 10),
            self::text('buttonText', 'Button text', 40, 'Leave empty for no button.'),
            self::link('buttonLink', 'Button link'),
            self::select('layout', 'Layout', ['left' => 'Logo left', 'center' => 'Logo on top'], 'left'),
            self::color('background', 'Background'),
            self::color('color', 'Text color'),
            self::toggle('sticky', 'Stay at the top while scrolling'),
            self::toggle('line', 'Line below', true),
            self::toggle('overlay', 'Lie on top of the first section', false, 'Works when that section has a picture or a color.'),
        ];
    }

    public static function footer(): array
    {
        return [
            self::toggle('show', 'Show the footer', true),
            self::text('name', 'Name', 60),
            self::area('about', 'Text', 400),
            self::items('links', 'Links', [self::text('text', 'Text', 40), self::link('link', 'Link')], 12),
            self::items('social', 'Social links', self::socialFields(), 8),
            self::text('copyright', 'Last line', 120),
            self::select('layout', 'Layout', ['columns' => 'Columns', 'center' => 'Centered'], 'columns'),
            self::color('background', 'Background', '$text'),
            self::color('color', 'Text color'),
        ];
    }

    public static function settings(): array
    {
        return [
            self::text('title', 'Website name', 70, 'Shown in the browser tab and in Google.'),
            self::area('description', 'Description', 200, 'One or two sentences for Google and for shared links.'),
            self::image('icon', 'Tab icon', 'A small square picture.'),
            self::image('share', 'Picture for shared links', 'WhatsApp and Facebook show it next to your link.'),
            self::select('language', 'Language', ['en' => 'English', 'ur' => 'Urdu (right to left)', 'ar' => 'Arabic (right to left)', 'hi' => 'Hindi'], 'en'),
            ['key' => 'tiktok', 'label' => 'TikTok Pixel ID', 'type' => 'pixel', 'default' => '', 'hint' => 'You find it in TikTok Ads Manager under Events Manager. The whole code from TikTok works here too. It counts visitors on the published website, not in the preview.'],
        ];
    }

    public static function page(): array
    {
        return [
            self::text('title', 'Page name', 60),
            self::area('description', 'Description for Google', 200),
        ];
    }

    public static function section(): array
    {
        return [
            self::select('layout', 'Columns', ['1' => '1', '1-1' => '2 equal', '1-2' => 'Small + large', '2-1' => 'Large + small', '1-1-1' => '3', '1-1-1-1' => '4'], '1'),
            self::color('background', 'Background'),
            self::image('image', 'Background picture'),
            self::range('shade', 'Calm the picture', 0, 90, 50, '%', ['image'], 'Darker behind light text, lighter behind dark text.'),
            self::color('color', 'Text color'),
            self::select('space', 'Space above and below', ['none' => 'None'] + self::SIZES, 'm'),
            self::select('width', 'Content width', ['xs' => 'Card', 's' => 'Narrow', 'm' => 'Normal', 'full' => 'Full'], 'm'),
            self::select('height', 'Height', ['' => 'As needed', 'half' => 'Half screen', 'full' => 'Full screen'], ''),
            self::select('gap', 'Space between columns', ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'], 'm'),
            self::select('vertical', 'Columns line up', ['start' => 'Top', 'center' => 'Middle', 'stretch' => 'Same height'], 'start'),
            self::toggle('reverse', 'Show the last column first on phones'),
            self::text('anchor', 'Name for links', 30, 'Letters and hyphens, for example prices. Then link to #prices.'),
            self::select('hide', 'Show on', self::HIDE, ''),
        ];
    }

    public static function column(): array
    {
        return [
            self::color('background', 'Background'),
            self::color('color', 'Text color'),
            self::select('space', 'Space inside', ['none' => 'None', 's' => 'Small', 'm' => 'Medium', 'l' => 'Large'], 'none'),
            self::toggle('border', 'Border'),
            self::toggle('shadow', 'Shadow'),
            self::toggle('glass', 'Glass look', false, 'For a section with a picture behind it.'),
            self::select('align', 'Align', ['left' => 'Left', 'center' => 'Center', 'right' => 'Right'], 'left'),
        ];
    }

    /** @return array<string, array{label: string, icon: string, fields: list<array<string, mixed>>}> */
    public static function blocks(): array
    {
        $icons = array_combine(Icons::PICKABLE, array_map(ucfirst(...), Icons::PICKABLE));

        $blocks = [
            'heading' => ['Heading', 'type', [
                self::area('text', 'Text', 200, null, 'Your heading'),
                self::select('level', 'Kind', ['h1' => 'Page title', 'h2' => 'Section title', 'h3' => 'Small title'], 'h2'),
                self::select('size', 'Size', self::SIZES, 'l'),
                self::color('color', 'Color'),
                self::toggle('caps', 'CAPITAL LETTERS'),
                self::toggle('shine', 'Shine'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'text' => ['Text', 'lines', [
                ['key' => 'html', 'label' => 'Text', 'type' => 'rich', 'max' => 12000, 'default' => '<p>Write your text here.</p>'],
                self::select('size', 'Size', ['s' => 'Small', 'm' => 'Normal', 'l' => 'Large'], 'm'),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'button' => ['Button', 'press', [
                self::text('text', 'Text', 60, null, 'Click here'),
                self::link('link', 'Link'),
                self::select('look', 'Look', ['solid' => 'Filled', 'line' => 'Outline', 'plain' => 'Text only'], 'solid'),
                self::select('size', 'Size', ['s' => 'Small', 'm' => 'Normal', 'l' => 'Large'], 'm'),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
                self::toggle('wide', 'Full width'),
                self::toggle('glow', 'Glow around it'),
                self::toggle('newTab', 'Open in a new tab'),
            ]],
            'badge' => ['Badge', 'badge', [
                self::text('text', 'Text', 60, null, 'New'),
                self::select('look', 'Look', ['frame' => 'In a frame', 'plain' => 'Words only'], 'frame'),
                self::toggle('dot', 'Dot in front', true),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'buttons' => ['Button row', 'buttons', [
                self::items('items', 'Buttons', [
                    self::text('text', 'Text', 60, null, 'Button'),
                    self::link('link', 'Link'),
                    self::select('look', 'Look', ['solid' => 'Filled', 'line' => 'Outline', 'plain' => 'Text only'], 'solid'),
                ], 6, [['text' => 'First button', 'link' => '', 'look' => 'solid'], ['text' => 'Second button', 'link' => '', 'look' => 'line']]),
                self::select('size', 'Size', ['s' => 'Small', 'm' => 'Normal', 'l' => 'Large'], 'm'),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
                self::toggle('stack', 'One below the other'),
            ]],
            'image' => ['Picture', 'picture', [
                self::image('src', 'Picture'),
                self::text('alt', 'What the picture shows', 150, 'For people who cannot see it, and for Google.'),
                self::select('ratio', 'Shape', self::RATIOS, ''),
                self::range('width', 'Width', 20, 100, 100, '%'),
                self::select('corners', 'Corners', ['' => 'Like the design', 'none' => 'Square', 'circle' => 'Circle'], ''),
                self::link('link', 'Link'),
                self::text('caption', 'Text below', 200),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'gallery' => ['Gallery', 'grid', [
                self::items('items', 'Pictures', [self::image('src', 'Picture'), self::text('alt', 'What it shows', 150)], 40),
                self::select('columns', 'In a row', ['2' => '2', '3' => '3', '4' => '4', '5' => '5'], '3'),
                self::select('ratio', 'Shape', self::RATIOS, '1-1'),
            ]],
            'icon' => ['Icon', 'star', [
                ['key' => 'icon', 'label' => 'Icon', 'type' => 'icon', 'options' => $icons, 'default' => 'star'],
                self::select('size', 'Size', ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'], 'm'),
                self::color('color', 'Color'),
                self::toggle('filled', 'Round background', true),
                self::toggle('move', 'Move gently'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'list' => ['List', 'bullets', [
                self::items('items', 'Lines', [self::text('text', 'Text', 200)], 30, [['text' => 'First point'], ['text' => 'Second point']]),
                self::select('icon', 'Sign', ['check' => 'Tick', 'dot' => 'Dot', 'arrow' => 'Arrow', 'star' => 'Star'], 'check'),
                self::color('color', 'Color of the sign'),
            ]],
            'quote' => ['Review', 'quote', [
                self::area('text', 'What they said', 600, null, 'Great service. I will come back.'),
                self::text('name', 'Name', 60, null, 'Customer name'),
                self::text('role', 'Below the name', 80),
                self::image('src', 'Picture'),
                self::range('stars', 'Stars', 0, 5, 5),
            ]],
            'faq' => ['Questions', 'question', [
                self::items('items', 'Questions', [self::text('question', 'Question', 200), self::area('answer', 'Answer', 1500)], 30, [['question' => 'Your first question?', 'answer' => 'The answer.']]),
            ]],
            'steps' => ['Steps', 'steps', [
                self::items('items', 'Steps', [self::text('title', 'Title', 80), self::area('text', 'Text', 400)], 12, [['title' => 'First step', 'text' => 'What happens here.'], ['title' => 'Second step', 'text' => 'What happens next.']]),
                self::color('color', 'Color of the numbers'),
            ]],
            'numbers' => ['Numbers', 'numbers', [
                self::items('items', 'Numbers', [self::text('value', 'Number', 14), self::text('label', 'Below it', 60)], 6, [['value' => '0', 'label' => 'Write what you count'], ['value' => '0', 'label' => 'Write what you count'], ['value' => '0', 'label' => 'Write what you count']]),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'countdown' => ['Countdown', 'timer', [
                ['key' => 'until', 'label' => 'Counts down to', 'type' => 'moment', 'default' => ''],
                self::text('done', 'Text when it is over', 100, null, 'It has started.'),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'products' => ['Products', 'cart', [
                ['key' => 'category', 'label' => 'From', 'type' => 'category', 'default' => '', 'hint' => 'You add products under My services, Store.'],
                self::range('count', 'How many', 1, 24, 8),
                self::select('columns', 'Next to each other', ['2' => '2', '3' => '3', '4' => '4'], '4'),
            ]],
            'contact' => ['Contact', 'phone', [
                self::text('phone', 'Phone', 30),
                self::text('whatsapp', 'WhatsApp number', 30, 'With country code, for example +92 300 1234567.'),
                self::text('email', 'Email', 120),
                self::area('address', 'Address', 300),
                self::area('hours', 'Opening hours', 300),
            ]],
            'social' => ['Social links', 'share', [
                self::items('items', 'Links', self::socialFields(), 8, [['network' => 'facebook', 'link' => ''], ['network' => 'instagram', 'link' => '']]),
                self::color('color', 'Color'),
                self::select('align', 'Align', self::ALIGN, ''),
            ]],
            'video' => ['Video', 'youtube', [
                ['key' => 'file', 'label' => 'Your own video', 'type' => 'video', 'default' => ''],
                self::toggle('auto', 'Play by itself, silent and on repeat', true, 'Visitors can stop it and switch the sound on.', ['file']),
                self::select('ratio', 'Shape', self::VIDEO_RATIOS, '', ['file']),
                self::toggle('glow', 'Glow around it', false, null, ['file']),
                self::text('url', 'Or a YouTube or Vimeo link', 300, 'Used when there is no own video.'),
                self::text('title', 'What the video shows', 150),
            ]],
            'map' => ['Map', 'pin', [
                self::text('address', 'Address or place', 200),
                self::select('height', 'Height', ['s' => 'Small', 'm' => 'Medium', 'l' => 'Large'], 'm'),
            ]],
            'divider' => ['Line', 'divider', [
                self::color('color', 'Color'),
                self::range('width', 'Width', 10, 100, 100, '%'),
                self::range('thickness', 'Thickness', 1, 8, 1, 'px'),
            ]],
            'spacer' => ['Empty space', 'space', [
                self::range('height', 'Height', 8, 240, 40, 'px'),
            ]],
        ];

        return array_map(fn (array $block) => [
            'label' => $block[0],
            'icon' => Icons::PATHS[$block[1]],
            'fields' => [...$block[2], self::select('hide', 'Show on', self::HIDE, '')],
        ], $blocks);
    }

    private static function socialFields(): array
    {
        return [self::select('network', 'Where', Icons::SOCIAL, 'facebook'), self::link('link', 'Link')];
    }

    private static function text(string $key, string $label, int $max, ?string $hint = null, string $default = ''): array
    {
        return ['type' => 'text'] + compact('key', 'label', 'max', 'hint', 'default');
    }

    private static function area(string $key, string $label, int $max, ?string $hint = null, string $default = ''): array
    {
        return ['type' => 'area'] + compact('key', 'label', 'max', 'hint', 'default');
    }

    private static function link(string $key, string $label): array
    {
        return ['type' => 'link', 'default' => ''] + compact('key', 'label');
    }

    private static function image(string $key, string $label, ?string $hint = null): array
    {
        return ['type' => 'image', 'default' => ''] + compact('key', 'label', 'hint');
    }

    /** A color from the design ("$accent"), an own color ("#1a2b3c"), or empty for automatic. */
    private static function color(string $key, string $label, string $default = ''): array
    {
        return ['type' => 'color'] + compact('key', 'label', 'default');
    }

    private static function hex(string $key, string $label, string $default, ?string $hint = null): array
    {
        return ['type' => 'hex'] + compact('key', 'label', 'default', 'hint');
    }

    private static function toggle(string $key, string $label, bool $default = false, ?string $hint = null, array $needs = []): array
    {
        return ['type' => 'toggle'] + compact('key', 'label', 'default', 'hint', 'needs');
    }

    /** @param  array<string, string>  $options */
    private static function select(string $key, string $label, array $options, string $default, array $needs = []): array
    {
        return ['type' => 'select'] + compact('key', 'label', 'options', 'default', 'needs');
    }

    /** @param  list<string>  $needs  Fields that must be filled before this one matters. */
    private static function range(string $key, string $label, int $min, int $max, int $default, string $unit = '', array $needs = [], ?string $hint = null): array
    {
        return ['type' => 'range'] + compact('key', 'label', 'min', 'max', 'default', 'unit', 'needs', 'hint');
    }

    private static function items(string $key, string $label, array $fields, int $max, array $default = []): array
    {
        return ['type' => 'items'] + compact('key', 'label', 'fields', 'max', 'default');
    }
}
