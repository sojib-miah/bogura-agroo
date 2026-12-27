<?php

namespace App\Services;

use Illuminate\Support\Str;

class Text
{
    /** Seller and admin text to safe HTML: Markdown is allowed, raw HTML and script links are not. */
    public static function html(?string $text): string
    {
        $text = trim((string) $text);

        if (str_starts_with($text, '<')) {
            $text = trim(html_entity_decode(strip_tags($text)));
        }

        return $text === '' ? '' : Str::markdown($text, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }
}
