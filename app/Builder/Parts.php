<?php

namespace App\Builder;

/** Short ways to write sections and blocks for Presets and Templates. */
class Parts
{
    /** @param  list<array<mixed>>  $columns  Lists of blocks, or columns with settings and "blocks" */
    public static function section(array $columns, array $settings = []): array
    {
        $layout = ['1', '1-1', '1-1-1', '1-1-1-1'][count($columns) - 1] ?? '1';

        return $settings + ['layout' => $layout, 'columns' => array_map(fn (array $column) => array_is_list($column) ? ['blocks' => $column] : $column, $columns)];
    }

    public static function centered(array $blocks, array $settings = []): array
    {
        return self::section([['align' => 'center', 'blocks' => $blocks]], $settings + ['width' => 's']);
    }

    public static function heading(string $text, string $size = 'l', string $level = 'h2'): array
    {
        return ['type' => 'heading'] + compact('text', 'size', 'level');
    }

    /** The few words in the main color above a heading. */
    public static function label(string $text, string $color = '$accent'): array
    {
        return ['type' => 'text', 'html' => '<p><strong>'.e($text).'</strong></p>', 'size' => 's', 'color' => $color];
    }

    /** A few words with a dot in front, in a small frame. */
    public static function badge(string $text): array
    {
        return ['type' => 'badge', 'text' => $text, 'dot' => true];
    }

    /** A ready video that plays by itself. */
    public static function film(string $name, array $settings = []): array
    {
        return $settings + ['type' => 'video', 'file' => Stock::video($name), 'title' => Stock::VIDEOS[$name], 'auto' => true, 'glow' => true];
    }

    /** Small words and a moving arrow that lead the eye to the button below. */
    public static function lead(string $words, string $text, string $link): array
    {
        return [
            ['type' => 'badge', 'text' => $words, 'look' => 'plain', 'dot' => false],
            ['type' => 'icon', 'icon' => 'down', 'size' => 's', 'filled' => false, 'move' => true],
            ['wide' => true, 'glow' => true] + self::button($text, $link, 'l'),
        ];
    }

    public static function text(string $text, string $size = 'm'): array
    {
        return ['type' => 'text', 'html' => '<p>'.e($text).'</p>', 'size' => $size];
    }

    public static function button(string $text, string $link, string $size = 'm'): array
    {
        return ['type' => 'button'] + compact('text', 'link', 'size');
    }

    /** @param  array<string, string>  $buttons  Text => link. The first one is filled, the others have an outline. */
    public static function buttons(array $buttons, string $size = 'l', array $settings = []): array
    {
        $items = [];
        foreach ($buttons as $text => $link) {
            $items[] = ['text' => (string) $text, 'link' => $link, 'look' => $items ? 'line' : 'solid'];
        }

        return $settings + ['type' => 'buttons', 'items' => $items, 'size' => $size];
    }

    public static function picture(string $name, string $ratio = '', array $settings = []): array
    {
        return $settings + ['type' => 'image', 'src' => Stock::url($name), 'alt' => Stock::PICTURES[$name], 'ratio' => $ratio];
    }

    /** @param  list<string>  $names */
    public static function gallery(array $names, string $columns = '3', string $ratio = '1-1'): array
    {
        return ['type' => 'gallery', 'columns' => $columns, 'ratio' => $ratio,
            'items' => array_map(fn (string $name) => ['src' => Stock::url($name), 'alt' => Stock::PICTURES[$name]], $names)];
    }

    /** @param  list<string>  $lines */
    public static function points(array $lines, string $icon = 'check'): array
    {
        return ['type' => 'list', 'icon' => $icon, 'items' => array_map(fn (string $text) => compact('text'), $lines)];
    }

    /** @param  array<string, string>  $steps  Title => text */
    public static function steps(array $steps): array
    {
        return ['type' => 'steps', 'items' => array_map(fn (string $title, string $text) => compact('title', 'text'), array_keys($steps), $steps)];
    }

    /** @param  array<string, string>  $questions  Question => answer */
    public static function questions(array $questions): array
    {
        return ['type' => 'faq', 'items' => array_map(fn (string $question, string $answer) => compact('question', 'answer'), array_keys($questions), $questions)];
    }

    /** @param  array<string, string>  $numbers  Label => number */
    public static function numbers(array $numbers): array
    {
        return ['type' => 'numbers', 'items' => array_map(fn (string $label, string $value) => compact('value', 'label'), array_keys($numbers), $numbers)];
    }

    public static function countdown(int $days): array
    {
        return ['type' => 'countdown', 'until' => now()->addDays($days)->startOfHour()->utc()->format('Y-m-d\TH:i\Z')];
    }

    public static function feature(string $icon, string $title, string $text, array $settings = []): array
    {
        return $settings + ['blocks' => [['type' => 'icon', 'icon' => $icon], self::heading($title, 'm', 'h3'), self::text($text)]];
    }

    /** A picture with a title and a text below it. */
    public static function card(string $picture, string $title, string $text, array $settings = [], ?array $button = null): array
    {
        return $settings + ['blocks' => array_values(array_filter([self::picture($picture, '4-3'), self::heading($title, 'm', 'h3'), self::text($text), $button]))];
    }

    /** @param  list<string>  $points */
    public static function price(string $title, string $price, array $points, bool $main = false, string $button = 'Choose', string $link = '#contact'): array
    {
        return ['background' => $main ? '$accent' : '$surface', 'space' => 'm', 'blocks' => [
            self::heading($title, 's', 'h3'),
            self::heading($price, 'l', 'h3'),
            self::points($points),
            self::button($button, $link) + ['wide' => true],
        ]];
    }

    /** @param  array<string, string>  $lines  What it is => price or short text */
    public static function menu(string $title, array $lines, array $settings = []): array
    {
        $blocks = [self::heading($title, 'm', 'h3')];
        foreach ($lines as $name => $price) {
            $blocks[] = ['type' => 'text', 'html' => '<p><strong>'.e($name).'</strong><br>'.e($price).'</p>'];
        }

        return $settings + ['background' => '$surface', 'space' => 'm', 'blocks' => $blocks];
    }

    public static function review(string $hint = 'Put a real sentence from a customer here.'): array
    {
        return [['type' => 'quote', 'text' => $hint]];
    }
}
