<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Shrinks every upload and stores it as WebP, so pages stay light whatever sellers upload. */
class Images
{
    public static function store(UploadedFile $file, string $folder, int $max = 1000): string
    {
        $source = @imagecreatefromstring($file->getContent());

        if (! $source || ! function_exists('imagewebp')) {
            return $file->store($folder, 'public');
        }

        if ($file->getMimeType() === 'image/jpeg' && function_exists('exif_read_data')) {
            $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($file->getRealPath())['Orientation'] ?? 0] ?? 0;
            $source = $angle ? imagerotate($source, $angle, 0) : $source;
        }

        [$w, $h] = [imagesx($source), imagesy($source)];
        $scale = min(1, $max / max($w, $h));
        [$nw, $nh] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $target = imagecreatetruecolor($nw, $nh);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        imagewebp($target, null, 80);
        $path = $folder.'/'.Str::random(32).'.webp';
        Storage::disk('public')->put($path, ob_get_clean());

        return $path;
    }

    /** Store the new file and drop the old one. Returns the old path when nothing was uploaded. */
    public static function replace(?UploadedFile $file, ?string $old, string $folder, int $max = 1000): ?string
    {
        if (! $file) {
            return $old;
        }

        static::delete($old);

        return static::store($file, $folder, $max);
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
