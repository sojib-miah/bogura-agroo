<?php

namespace App\Services;

use App\Models\SiteSetting;

/** Long texts split at their "## " headings, so a page can show a table of contents. */
class Guide
{
    /** A how-to guide from docs/en or docs/bn. */
    public static function read(string $name): array
    {
        $text = str_replace("\r", '', file_get_contents(base_path('docs/'.app()->getLocale()."/$name.md")));
        $title = preg_match('/^# (.+)$/m', $text, $m) ? trim($m[1]) : $name;

        return ['title' => $title, ...static::split(static::labels(preg_replace('/^# .+$/m', '', $text, 1)))];
    }

    /** An information page (about, returns, terms or privacy): the admin's own text, or the ready one until there is any. */
    public static function page(string $name): array
    {
        $own = trim((string) SiteSetting::get("page_$name"));

        return ['ready' => $own === '', ...static::split($own === '' ? static::ready($name) : $own)];
    }

    /** The ready text of an information page, in the language of the site. */
    public static function ready(string $name): string
    {
        $text = file_get_contents(resource_path('pages/'.app()->getLocale()."/$name.md"));

        return trim(static::labels(str_replace(["\r", '{site}'], ['', SiteSetting::get('name')], $text)));
    }

    private static function split(string $text): array
    {
        $parts = preg_split('/^## /m', str_replace("\r", '', $text));

        return [
            'intro' => Text::html(array_shift($parts)),
            'sections' => array_map(function ($part) {
                [$title, $body] = explode("\n", $part, 2) + [1 => ''];

                return ['title' => trim($title), 'html' => Text::html($body)];
            }, $parts),
        ];
    }

    /** Button and menu names are written in English and bold, like **Orders > Cancel**, and shown the way the page shows them. */
    private static function labels(string $text): string
    {
        return preg_replace_callback('/\*\*(.+?)(:?)\*\*/u', fn ($m) => '**'.implode(' > ', array_map('__', explode(' > ', $m[1]))).$m[2].'**', $text);
    }
}
