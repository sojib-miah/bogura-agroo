<?php

namespace App\Services;

use Illuminate\Support\Str;

class Text
{
    /** Bangla digits when the page is in Bangla. */
    public static function num(int|float|string $value): string
    {
        return app()->getLocale() === 'bn'
            ? strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯'])
            : (string) $value;
    }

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
