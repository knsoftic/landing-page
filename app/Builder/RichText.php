<?php

namespace App\Builder;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/** Writes formatted text again from a short list of allowed tags, so nothing else can get into a page. */
class RichText
{
    private const INLINE = ['b' => 'strong', 'strong' => 'strong', 'i' => 'em', 'em' => 'em', 'u' => 'u', 's' => 's'];

    private const BLOCKS = ['p', 'div', 'ul', 'ol', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote', 'pre', 'section', 'article'];

    private const DROPPED = ['script', 'style', 'template', 'iframe', 'object', 'svg', 'math', 'title', 'head'];

    public static function clean(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><body>'.$html.'</body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $document->getElementsByTagName('body')->item(0);

        return $body ? self::blocks($body) : '';
    }

    private static function blocks(DOMNode $parent): string
    {
        $out = '';
        $line = '';
        $flush = function () use (&$out, &$line) {
            if (trim(strip_tags($line)) !== '') {
                $out .= '<p>'.trim($line).'</p>';
            }
            $line = '';
        };

        foreach ($parent->childNodes as $node) {
            $tag = strtolower($node->nodeName);

            if (! in_array($tag, self::BLOCKS, true)) {
                $line .= self::inline($node);

                continue;
            }

            $flush();
            if ($tag === 'ul' || $tag === 'ol') {
                $items = '';
                foreach ($node->childNodes as $item) {
                    if (strtolower($item->nodeName) === 'li') {
                        $items .= '<li>'.trim(self::children($item)).'</li>';
                    }
                }
                $out .= $items === '' ? '' : "<{$tag}>{$items}</{$tag}>";
            } else {
                $out .= self::blocks($node);
            }
        }
        $flush();

        return $out;
    }

    private static function inline(DOMNode $node): string
    {
        if ($node instanceof DOMText) {
            return e($node->data);
        }

        $tag = strtolower($node->nodeName);
        if (! $node instanceof DOMElement || in_array($tag, self::DROPPED, true)) {
            return '';
        }

        if ($tag === 'br') {
            return '<br>';
        }

        $inner = self::children($node);

        if ($tag === 'a' && $link = Link::clean($node->getAttribute('href'))) {
            return '<a href="'.e($link).'">'.$inner.'</a>';
        }

        return isset(self::INLINE[$tag]) ? '<'.self::INLINE[$tag].'>'.$inner.'</'.self::INLINE[$tag].'>' : $inner;
    }

    private static function children(DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $child) {
            $out .= self::inline($child);
        }

        return $out;
    }
}
