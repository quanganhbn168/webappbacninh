<?php

namespace App\Domain\Pricing;

use Illuminate\Support\Str;

/** The terms on a quote as one block of text, "Thanh toán: chia 2 đợt" on each line, and back. */
final class QuoteTerms
{
    /** @param  array<int, array{title: string, text: string}>|null  $terms */
    public static function write(?array $terms): string
    {
        return implode("\n", array_map(fn (array $term): string => $term['title'].': '.$term['text'], $terms ?? []));
    }

    /** @return array{terms: array<int, array{title: string, text: string}>, problems: array<int, string>} */
    public static function read(?string $text): array
    {
        $terms = $problems = [];

        foreach (array_filter(array_map(Str::squish(...), preg_split('/\R/u', (string) $text))) as $line) {
            [$title, $rest] = array_map(trim(...), explode(':', $line, 2)) + [1 => ''];

            if ($title === '' || $rest === '') {
                $problems[] = 'Dòng "'.Str::limit($line, 60).'" cần có dạng "Tên mục: nội dung".';
            } else {
                $terms[] = ['title' => $title, 'text' => $rest];
            }
        }

        return ['terms' => $terms, 'problems' => $problems];
    }
}
