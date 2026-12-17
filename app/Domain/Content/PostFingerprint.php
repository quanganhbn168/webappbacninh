<?php

namespace App\Domain\Content;

use App\Models\Post;

/**
 * Fingerprint of what an SEO Factory update replaces: words, headings, emphasis, links, pictures and
 * SEO fields. The admin editor rewrites the markup of a text nobody touched (line breaks, figure,
 * table parts, extra attributes), so markup that only wraps the text does not count. Splitting a
 * paragraph in two is therefore not seen as an edit. Publishing is not an edit either.
 */
final class PostFingerprint
{
    private const TAGS = ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'a', 'img', 'strong', 'em', 'u', 's', 'ul', 'ol', 'li', 'blockquote', 'table', 'tr', 'th', 'td', 'pre', 'code', 'hr'];

    private const ATTRIBUTES = ['href', 'src', 'alt'];

    public static function of(Post $post): string
    {
        return hash('sha256', (string) json_encode([
            self::text($post->title),
            self::text($post->summary),
            self::html($post->content),
            array_map(
                fn (array $faq): array => [self::text($faq['q'] ?? ''), self::html($faq['a'] ?? '')],
                array_values($post->faqs ?? []),
            ),
            (int) $post->featured_media_id,
            (int) $post->og_media_id,
            self::text($post->meta_title),
            self::text($post->meta_description),
            self::text($post->meta_keywords),
        ], JSON_INVALID_UTF8_SUBSTITUTE));
    }

    private static function text(?string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', (string) $text));
    }

    private static function html(?string $html): string
    {
        $html = (string) preg_replace_callback('~<(/?)([a-z][a-z0-9]*)\b((?:[^>"\']|"[^"]*"|\'[^\']*\')*)>~i', function (array $tag): string {
            $name = strtolower($tag[2]);

            if (! in_array($name, self::TAGS, true)) {
                return '';
            }

            $attributes = '';
            foreach (self::ATTRIBUTES as $attribute) {
                if (preg_match('~\s'.$attribute.'\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $tag[3], $value)) {
                    $attributes .= " {$attribute}=".($value[2] ?? $value[1]);
                }
            }

            return "<{$tag[1]}{$name}{$attributes}>";
        }, (string) $html);

        return (string) preg_replace('/[\s\x{00A0}]+/u', '', html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }
}
