<?php

namespace App\Support;

/**
 * A lighter copy of a large picture from public/, for places that show it small (category cards).
 * The copy is a WebP no larger than $maxSide pixels, made once and kept in public/upload/light/
 * (made again when the original changes). Small pictures, pictures from other sites, and servers
 * without GD WebP support get the original URL back, so a page never loses its picture.
 */
class LightImage
{
    /** Pictures smaller than this are already light enough */
    const MIN_BYTES = 200 * 1024;

    public static function url($url, $maxSide = 1200)
    {
        if (!$url || !function_exists('imagewebp')) {
            return $url;
        }
        $base = rtrim(asset(''), '/') . '/';
        if (strpos($url, $base) !== 0) {
            return $url; // another site's picture
        }
        $relative = rawurldecode(strtok(substr($url, strlen($base)), '?'));
        $source = public_path($relative);
        if (strpos($relative, '..') !== false || !is_file($source) || filesize($source) < self::MIN_BYTES) {
            return $url;
        }

        $name = 'upload/light/' . md5($relative) . '-' . $maxSide . '.webp';
        $target = public_path($name);
        if (!is_file($target) || filemtime($target) < filemtime($source)) {
            if (!self::make($source, $target, $maxSide)) {
                return $url;
            }
        }

        return asset($name) . '?v=' . filemtime($target);
    }

    private static function make($source, $target, $maxSide)
    {
        try {
            $info = @getimagesize($source);
            if (!$info || $info[0] < 1 || $info[1] < 1) {
                return false;
            }
            $image = @imagecreatefromstring(file_get_contents($source));
            if (!$image) {
                return false;
            }
            $scale = min(1, $maxSide / max($info[0], $info[1]));
            $width = max(1, (int) round($info[0] * $scale));
            $height = max(1, (int) round($info[1] * $scale));
            $copy = imagecreatetruecolor($width, $height);
            imagealphablending($copy, false);
            imagesavealpha($copy, true);
            imagefill($copy, 0, 0, imagecolorallocatealpha($copy, 0, 0, 0, 127));
            imagecopyresampled($copy, $image, 0, 0, 0, 0, $width, $height, $info[0], $info[1]);
            if (!is_dir(dirname($target))) {
                @mkdir(dirname($target), 0755, true);
            }
            // Written beside the target first, so a visitor never gets a half-written file
            $temp = $target . '.' . getmypid() . '.tmp';
            $ok = imagewebp($copy, $temp, 80) && @rename($temp, $target);
            @unlink($temp);
            imagedestroy($image);
            imagedestroy($copy);

            return $ok && is_file($target);
        } catch (\Throwable $e) {
            return false;
        }
    }
}
