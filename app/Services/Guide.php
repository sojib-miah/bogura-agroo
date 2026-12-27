<?php

namespace App\Services;

/** The how-to guides in docs/, split at their "## " headings so the page can show a table of contents. */
class Guide
{
    public static function read(string $name): array
    {
        $parts = preg_split('/^## /m', str_replace("\r", '', file_get_contents(base_path("docs/$name.md"))));
        $intro = array_shift($parts);

        return [
            'title' => trim(preg_match('/^# (.+)$/m', $intro, $m) ? $m[1] : $name),
            'intro' => Text::html(preg_replace('/^# .+$/m', '', $intro)),
            'sections' => array_map(function ($part) {
                [$title, $body] = explode("\n", $part, 2) + [1 => ''];

                return ['title' => trim($title), 'html' => Text::html($body)];
            }, $parts),
        ];
    }
}
