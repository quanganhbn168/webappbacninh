<?php

namespace App\Support;

use Illuminate\Support\Str;

final class Words
{
    /** A name after other words: "website du lịch", but "SEO website" and "VPS" stay as they are. */
    public static function inSentence(string $name): string
    {
        return preg_match('/^\p{Lu}\p{Ll}/u', $name) ? Str::lcfirst($name) : $name;
    }
}
