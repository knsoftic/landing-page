<?php

namespace App\Builder;

/** Ready sections and whole websites to start from. The texts tell people what to write there. */
class Presets
{
    /** Colors and fonts that fit together: name => theme values. */
    public const PALETTES = [
        'Indigo' => ['accent' => '#4338ca', 'background' => '#ffffff', 'surface' => '#f3f3fb', 'text' => '#1a1a2e'],
        'Forest' => ['accent' => '#1f6b4a', 'background' => '#ffffff', 'surface' => '#eef4ef', 'text' => '#17261f'],
        'Ocean' => ['accent' => '#0b6bcb', 'background' => '#ffffff', 'surface' => '#eef5fc', 'text' => '#10233a'],
        'Chili' => ['accent' => '#c2321f', 'background' => '#fffdfb', 'surface' => '#faeeea', 'text' => '#2b1512'],
        'Berry' => ['accent' => '#a21c62', 'background' => '#ffffff', 'surface' => '#fbeff5', 'text' => '#2a1220'],
        'Mustard' => ['accent' => '#a05c00', 'background' => '#ffffff', 'surface' => '#f7f2e8', 'text' => '#2a2113'],
        'Ink' => ['accent' => '#1c1c22', 'background' => '#ffffff', 'surface' => '#f2f2f3', 'text' => '#1c1c22'],
        'Night' => ['accent' => '#7cc4ff', 'background' => '#11151d', 'surface' => '#1b212d', 'text' => '#eef2f8'],
    ];

    /** @return array<string, array{label: string, section: array<string, mixed>}> */
    public static function sections(): array
    {
        $card = ['background' => '$surface', 'space' => 'm'];

        return [
            'blank-1' => ['label' => '1 empty column', 'section' => self::section([[]])],
            'blank-2' => ['label' => '2 empty columns', 'section' => self::section([[], []], ['layout' => '1-1'])],
            'blank-3' => ['label' => '3 empty columns', 'section' => self::section([[], [], []], ['layout' => '1-1-1'])],
            'hero-picture' => ['label' => 'Opening with picture', 'section' => self::section([
                [
                    self::heading('Say in one line what you offer', 'xl', 'h1'),
                    self::text('Two short sentences for a new visitor: who it is for, and why they should choose you.', 'l'),
                    self::button('Contact us', '#contact', 'l'),
                ],
                [['type' => 'image', 'ratio' => '4-3']],
            ], ['layout' => '1-1', 'space' => 'l', 'vertical' => 'center'])],
            'hero-color' => ['label' => 'Opening on color', 'section' => self::section([
                ['blocks' => [
                    self::heading('Say in one line what you offer', 'xl', 'h1'),
                    self::text('Two short sentences for a new visitor: who it is for, and why they should choose you.', 'l'),
                    self::button('See our work', '#work', 'l'),
                ], 'align' => 'center'],
            ], ['background' => '$accent', 'space' => 'xl', 'width' => 's'])],
            'features' => ['label' => '3 advantages', 'section' => self::section([
                self::feature('truck', 'First advantage', 'What the customer gets from it, in one or two sentences.'),
                self::feature('shield', 'Second advantage', 'What the customer gets from it, in one or two sentences.'),
                self::feature('clock', 'Third advantage', 'What the customer gets from it, in one or two sentences.'),
            ], ['layout' => '1-1-1'])],
            'picture-text' => ['label' => 'Picture and text', 'section' => self::section([
                [['type' => 'image', 'ratio' => '4-3']],
                [
                    self::heading('About us'),
                    self::text('Tell your story here: when you started, what you do, and what matters to you.'),
                    ['type' => 'list', 'items' => [['text' => 'Something you are good at'], ['text' => 'Something customers like'], ['text' => 'Something others do not have']]],
                ],
            ], ['layout' => '1-1', 'vertical' => 'center', 'gap' => 'l', 'anchor' => 'about'])],
            'gallery' => ['label' => 'Gallery', 'section' => self::section([[self::heading('Our work'), ['type' => 'gallery']]], ['anchor' => 'work'])],
            'prices' => ['label' => 'Price list', 'section' => self::section([
                self::price('Basic', ['What is included', 'One more thing'], $card),
                self::price('Standard', ['Everything in Basic', 'What comes on top'], ['background' => '$accent', 'space' => 'm']),
                self::price('Complete', ['Everything in Standard', 'What comes on top'], $card),
            ], ['layout' => '1-1-1', 'vertical' => 'stretch', 'gap' => 's', 'anchor' => 'prices'])],
            'reviews' => ['label' => 'Reviews', 'section' => self::section([
                [['type' => 'quote', 'text' => 'Put a real sentence from a customer here.']],
                [['type' => 'quote', 'text' => 'Put a real sentence from another customer here.']],
            ], ['layout' => '1-1', 'background' => '$surface', 'gap' => 'l'])],
            'faq' => ['label' => 'Questions and answers', 'section' => self::section([[
                self::heading('Common questions'),
                ['type' => 'faq', 'items' => [
                    ['question' => 'How can I order?', 'answer' => 'Explain the steps here.'],
                    ['question' => 'How long does it take?', 'answer' => 'Write the usual time here.'],
                    ['question' => 'How can I pay?', 'answer' => 'List the ways to pay here.'],
                ]],
            ]], ['width' => 's', 'anchor' => 'questions'])],
            'video' => ['label' => 'Video', 'section' => self::section([[self::heading('See how it works'), ['type' => 'video']]], ['width' => 's'])],
            'action' => ['label' => 'Call to action', 'section' => self::section([
                ['blocks' => [self::heading('Ready to start?'), self::text('Send us a message. We are happy to help.', 'l'), self::button('Contact us', '#contact', 'l')], 'align' => 'center'],
            ], ['background' => '$accent', 'space' => 'l', 'width' => 's'])],
            'contact' => ['label' => 'Contact and map', 'section' => self::section([
                [self::heading('Contact'), self::text('Write when and how people can reach you.'), ['type' => 'contact']],
                [['type' => 'map']],
            ], ['layout' => '1-1', 'gap' => 'l', 'anchor' => 'contact'])],
        ];
    }

    /** @return array<string, array{label: string, about: string}> */
    public static function templates(): array
    {
        return [
            'business' => ['label' => 'Business', 'about' => 'Services, reviews and contact on one page.'],
            'food' => ['label' => 'Food and cafe', 'about' => 'Menu with prices, pictures and opening hours.'],
            'shop' => ['label' => 'Shop', 'about' => 'Products with prices and a WhatsApp order button.'],
            'portfolio' => ['label' => 'Portfolio', 'about' => 'Your work, about you and contact, on 3 pages.'],
            'blank' => ['label' => 'Empty page', 'about' => 'Header and footer only. You add the rest.'],
        ];
    }

    /** @return array<string, mixed> A document that still has to go through Document::clean() */
    public static function template(string $key, string $name): array
    {
        $sections = array_map(fn (array $preset) => $preset['section'], self::sections());
        $home = ['title' => 'Home', 'sections' => []];
        $links = [['text' => 'About', 'link' => '#about'], ['text' => 'Contact', 'link' => '#contact']];
        $theme = self::PALETTES['Indigo'];
        $pages = [$home];

        switch ($key) {
            case 'business':
                $theme = self::PALETTES['Forest'] + ['headingFont' => 'archivo', 'bodyFont' => 'inter'];
                $pages[0]['sections'] = [$sections['hero-picture'], $sections['features'], $sections['picture-text'], $sections['reviews'], $sections['faq'], $sections['action'], $sections['contact']];
                $links = [['text' => 'About', 'link' => '#about'], ['text' => 'Questions', 'link' => '#questions'], ['text' => 'Contact', 'link' => '#contact']];
                break;

            case 'food':
                $theme = self::PALETTES['Chili'] + ['headingFont' => 'fraunces', 'bodyFont' => 'dm-sans', 'buttons' => 'pill'];
                $pages[0]['sections'] = [
                    self::section([['blocks' => [
                        self::heading($name, 'xl', 'h1'),
                        self::text('Say what you cook and where people can eat it.', 'l'),
                        self::button('See the menu', '#menu', 'l'),
                    ], 'align' => 'center']], ['background' => '$accent', 'space' => 'xl', 'width' => 's']),
                    self::section([
                        self::menu('Main dishes', ['First dish', 'Second dish', 'Third dish']),
                        self::menu('Drinks and sweets', ['First drink', 'Second drink', 'A sweet']),
                    ], ['layout' => '1-1', 'gap' => 'l', 'anchor' => 'menu']),
                    self::section([[self::heading('A look inside'), ['type' => 'gallery', 'columns' => '3']]], ['background' => '$surface', 'anchor' => 'pictures']),
                    $sections['contact'],
                ];
                $links = [['text' => 'Menu', 'link' => '#menu'], ['text' => 'Pictures', 'link' => '#pictures'], ['text' => 'Contact', 'link' => '#contact']];
                break;

            case 'shop':
                $theme = self::PALETTES['Ocean'] + ['headingFont' => 'poppins', 'bodyFont' => 'inter', 'corners' => 'l', 'buttons' => 'pill'];
                $pages[0]['sections'] = [
                    $sections['hero-picture'],
                    self::section([self::product('First product'), self::product('Second product'), self::product('Third product')], ['layout' => '1-1-1', 'vertical' => 'stretch', 'anchor' => 'products']),
                    $sections['features'],
                    $sections['faq'],
                    $sections['contact'],
                ];
                $pages[0]['sections'][0]['columns'][0]['blocks'][2] = self::button('See the products', '#products', 'l');
                $links = [['text' => 'Products', 'link' => '#products'], ['text' => 'Questions', 'link' => '#questions'], ['text' => 'Contact', 'link' => '#contact']];
                break;

            case 'portfolio':
                $theme = self::PALETTES['Ink'] + ['headingFont' => 'space-grotesk', 'bodyFont' => 'dm-sans', 'corners' => 'none', 'buttons' => 'none'];
                $pages = [
                    ['title' => 'Home', 'sections' => [
                        self::section([[
                            self::heading("I am {$name}. Say what you make.", 'xl', 'h1'),
                            self::text('One sentence about who you work for.', 'l'),
                        ]], ['space' => 'xl']),
                        self::section([[['type' => 'gallery', 'columns' => '2', 'ratio' => '4-3']]], ['space' => 's', 'anchor' => 'work']),
                        self::section([[self::heading('Do you have a project?'), self::button('Write to me', '/contact')]], ['space' => 'l']),
                    ]],
                    ['title' => 'About', 'slug' => 'about', 'sections' => [$sections['picture-text']]],
                    ['title' => 'Contact', 'slug' => 'contact', 'sections' => [$sections['contact']]],
                ];
                $links = [['text' => 'Work', 'link' => '/'], ['text' => 'About', 'link' => '/about'], ['text' => 'Contact', 'link' => '/contact']];
                break;

            default:
                $links = [];
        }

        return [
            'theme' => $theme,
            'header' => ['name' => $name, 'links' => $links],
            'footer' => ['name' => $name, 'links' => $links, 'copyright' => '© '.date('Y').' '.$name],
            'settings' => ['title' => $name],
            'pages' => $pages,
        ];
    }

    /** @return array<string, mixed> */
    public static function missingPage(): array
    {
        return ['title' => 'Page not found', 'sections' => [self::section([['blocks' => [
            self::heading('This page does not exist', 'l', 'h1'),
            self::button('Go to the first page', '/'),
        ], 'align' => 'center']], ['space' => 'xl', 'width' => 's'])]];
    }

    /** @param  list<array<mixed>>  $columns  Lists of blocks, or columns with settings and "blocks" */
    private static function section(array $columns, array $settings = []): array
    {
        return $settings + ['columns' => array_map(fn (array $column) => array_is_list($column) ? ['blocks' => $column] : $column, $columns)];
    }

    private static function heading(string $text, string $size = 'l', string $level = 'h2'): array
    {
        return ['type' => 'heading'] + compact('text', 'size', 'level');
    }

    private static function text(string $text, string $size = 'm'): array
    {
        return ['type' => 'text', 'html' => '<p>'.e($text).'</p>', 'size' => $size];
    }

    private static function button(string $text, string $link, string $size = 'm'): array
    {
        return ['type' => 'button'] + compact('text', 'link', 'size');
    }

    private static function feature(string $icon, string $title, string $text): array
    {
        return ['blocks' => [['type' => 'icon', 'icon' => $icon], self::heading($title, 'm', 'h3'), self::text($text)]];
    }

    private static function price(string $title, array $points, array $settings): array
    {
        return $settings + ['blocks' => [
            self::heading($title, 's', 'h3'),
            self::heading('Rs 0', 'l', 'h3'),
            ['type' => 'list', 'items' => array_map(fn (string $text) => compact('text'), $points)],
            self::button('Choose', '#contact') + ['wide' => true],
        ]];
    }

    private static function menu(string $title, array $dishes): array
    {
        $blocks = [self::heading($title, 'm')];
        foreach ($dishes as $dish) {
            $blocks[] = ['type' => 'text', 'html' => '<p><strong>'.e($dish).'</strong><br>Rs 0</p>'];
        }

        return ['background' => '$surface', 'space' => 'm', 'blocks' => $blocks];
    }

    private static function product(string $title): array
    {
        return ['background' => '$surface', 'space' => 's', 'blocks' => [
            ['type' => 'image', 'ratio' => '1-1'],
            self::heading($title, 's', 'h3'),
            self::text('Rs 0'),
            self::button('Order', '#contact', 's') + ['wide' => true],
        ]];
    }
}
