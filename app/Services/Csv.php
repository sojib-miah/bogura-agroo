<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /** A download that Excel opens correctly. The headings are translated here. */
    public static function download(string $name, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // lets Excel read Bangla names
            fputcsv($out, $headings, escape: '');
            foreach ($rows as $row) {
                // A leading = + - @ would run as a formula in Excel; a negative number is fine
                fputcsv($out, array_map(fn ($v) => is_string($v) && ! is_numeric($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, $row), escape: '');
            }
            fclose($out);
        }, "$name.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
