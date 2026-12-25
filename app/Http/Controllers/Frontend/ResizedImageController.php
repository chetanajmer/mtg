<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\ResizedImage;

/**
 * Makes a smaller WebP copy of a picture the first time it is asked for (see App\Services\ResizedImage).
 * Later visits get the saved file straight from the web server.
 */
class ResizedImageController extends Controller
{
    public function show($width, $version, $path)
    {
        // "400" is a width, "400x400" a square
        $size = $width;
        $width = (int) $width;
        $square = $size === $width . 'x' . $width;
        abort_unless(($square ? in_array($width, ResizedImage::SQUARES, true) : in_array($width, ResizedImage::WIDTHS, true) && $size === (string) $width) && substr($path, -5) === '.webp', 404);
        $relative = substr($path, 0, -5);
        $source = ResizedImage::sourcePath($relative);
        // Only the current version of a picture is made, so made-up addresses can't fill the disk
        abort_unless($source !== null && ResizedImage::version($source) === $version, 404);

        $destination = public_path(ResizedImage::CACHE . '/' . $size . '/' . $version . '/' . $relative . '.webp');
        if (!is_file($destination) && !ResizedImage::make($source, $destination, $width, $square)) {
            // Can't be made smaller: the original picture instead
            return redirect(asset(implode('/', array_map('rawurlencode', explode('/', $relative)))));
        }

        return response()->file($destination, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
