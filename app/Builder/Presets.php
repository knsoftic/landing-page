<?php

namespace App\Builder;

/** Ready colors and ready sections. The texts tell people what to write there. */
class Presets extends Parts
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
        'Sand' => ['accent' => '#8a5232', 'background' => '#fbf8f3', 'surface' => '#f1e9dd', 'text' => '#2b2118'],
        'Rose' => ['accent' => '#a04a58', 'background' => '#fffaf9', 'surface' => '#f8ebe8', 'text' => '#33191d'],
        'Gold' => ['accent' => '#d3ab62', 'background' => '#13110e', 'surface' => '#1f1b16', 'text' => '#f5efe3'],
        'Violet' => ['accent' => '#a996ff', 'background' => '#0f0c1c', 'surface' => '#1b1630', 'text' => '#f1effc'],
        'Emerald' => ['accent' => '#3ddc84', 'background' => '#07130d', 'surface' => '#0f2318', 'text' => '#eafaf1'],
        'Amber' => ['accent' => '#ffb45e', 'background' => '#120e18', 'surface' => '#1f182a', 'text' => '#f8f1ea'],
        'Teal' => ['accent' => '#5ee0b5', 'background' => '#07191c', 'surface' => '#0f282c', 'text' => '#e8f7f3'],
        'Night' => ['accent' => '#7cc4ff', 'background' => '#11151d', 'surface' => '#1b212d', 'text' => '#eef2f8'],
    ];

    /** @return array<string, array{label: string, section: array<string, mixed>}> */
    public static function sections(): array
    {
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
            'hero-photo' => ['label' => 'Opening over a picture', 'section' => self::centered([
                self::heading('Say in one line what you offer', 'xl', 'h1'),
                self::text('Two short sentences for a new visitor: who it is for, and why they should choose you.', 'l'),
                self::buttons(['Contact us' => '#contact', 'Learn more' => '#about']),
            ], ['image' => Stock::url('view-dawn'), 'shade' => 45, 'height' => 'full', 'space' => 'l'])],
            'glass' => ['label' => 'Glass cards on a picture', 'section' => self::section([
                self::feature('spark', 'First point', 'What the customer gets from it.', ['glass' => true, 'space' => 'm']),
                self::feature('shield', 'Second point', 'What the customer gets from it.', ['glass' => true, 'space' => 'm']),
                self::feature('heart', 'Third point', 'What the customer gets from it.', ['glass' => true, 'space' => 'm']),
            ], ['image' => Stock::url('glow-sunset'), 'shade' => 10, 'vertical' => 'stretch', 'gap' => 's', 'space' => 'l'])],
            'cards' => ['label' => '3 picture cards', 'section' => self::section([
                self::card('vase', 'First card', 'One or two sentences about it.'),
                self::card('lamp', 'Second card', 'One or two sentences about it.'),
                self::card('plant', 'Third card', 'One or two sentences about it.'),
            ])],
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
            'steps' => ['label' => 'How it works', 'section' => self::section([
                [self::heading('How it works'), self::text('Explain in one sentence what happens after somebody contacts you.', 'l')],
                [self::steps(['First step' => 'What the customer does first.', 'Second step' => 'What you do then.', 'Third step' => 'What the customer gets at the end.'])],
            ], ['gap' => 'l'])],
            'numbers' => ['label' => 'Numbers', 'section' => self::section([['align' => 'center', 'blocks' => [['type' => 'numbers']]]], ['space' => 's', 'background' => '$surface'])],
            'countdown' => ['label' => 'Countdown', 'section' => self::centered([
                self::heading('Something begins soon'), self::countdown(14), self::button('Tell me more', '#contact', 'l'),
            ], ['background' => '$text', 'space' => 'l'])],
            'products' => ['label' => 'Products', 'section' => self::section([[
                self::heading('Our products'), ['type' => 'products', 'count' => 4], self::button('See everything', '/shop'),
            ]])],
            'gallery' => ['label' => 'Gallery', 'section' => self::section([[self::heading('Our work'), ['type' => 'gallery']]], ['anchor' => 'work'])],
            'prices' => ['label' => 'Price list', 'section' => self::section([
                self::price('Basic', 'Rs 0', ['What is included', 'One more thing']),
                self::price('Standard', 'Rs 0', ['Everything in Basic', 'What comes on top'], true),
                self::price('Complete', 'Rs 0', ['Everything in Standard', 'What comes on top']),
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
            'video-card' => ['label' => 'Video with a big button', 'section' => self::section([['align' => 'center', 'glass' => true, 'shadow' => true, 'space' => 'l', 'blocks' => [
                self::badge('New'),
                ['caps' => true, 'shine' => true] + self::heading('Name of your product', 'l', 'h1'),
                self::film('film-phone'),
                ...self::lead('Get it here', 'Order now', '#contact'),
            ]]], ['image' => Stock::url('glow-teal'), 'shade' => 45, 'width' => 'xs', 'space' => 'm'])],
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

    /** @return array<string, mixed> */
    public static function missingPage(): array
    {
        return ['title' => 'Page not found', 'sections' => [self::section([['blocks' => [
            self::heading('This page does not exist', 'l', 'h1'),
            self::button('Go to the first page', '/'),
        ], 'align' => 'center']], ['space' => 'xl', 'width' => 's'])]];
    }
}
