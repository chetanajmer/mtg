<?php

namespace App\Services;

/**
 * Smaller WebP copies of the site's pictures, so pages don't download a 2000px photo for a 180px box.
 *
 * url() turns a picture's address into /upload/_r/{width}/{version}/{path}.webp. The first visit to that
 * address runs ResizedImageController, which makes the copy and saves it at exactly that place in public/;
 * from then on the web server sends the saved file itself, without Laravel. The version is the original's
 * change time, so a replaced picture gets a new address. Originals are never changed.
 */
class ResizedImage
{
    /** The only widths made, so the copies can't multiply */
    public const WIDTHS = [160, 240, 320, 400, 480, 640, 800, 1200, 1600];

    /** Squares, cut from the middle of the picture: "400x400" in the address */
    public const SQUARES = [400];

    /** Folders under public/ whose pictures may be copied */
    private const FOLDERS = ['upload/', 'uploads/exhibition_events/', 'web_frontend/assets/images/'];

    private const TYPES = ['jpg', 'jpeg', 'png', 'webp'];

    /** Where the copies are kept, under public/ (inside upload/, so deploys never touch it) */
    public const CACHE = 'upload/_r';

    /** Larger pictures are left as they are (GD would need too much memory) */
    private const MAX_PIXELS = 40000000;

    /**
     * Address of a copy at most $width pixels wide, or exactly $width x $width with $square; any other address (another site, a missing file) comes back as it was.
     */
    public static function url($url, $width, $square = false)
    {
        if (empty($url) || !in_array((int) $width, $square ? self::SQUARES : self::WIDTHS, true)) {
            return $url;
        }
        $relative = self::relativePath($url);
        $source = $relative === null ? null : self::sourcePath($relative);
        if ($source === null) {
            return $url;
        }
        $segments = array_map('rawurlencode', explode('/', $relative));

        return asset(self::CACHE . '/' . (int) $width . ($square ? 'x' . (int) $width : '') . '/' . self::version($source) . '/' . implode('/', $segments) . '.webp');
    }

    /**
     * Path under public/ of an address on this site, or null for another site.
     */
    private static function relativePath($url)
    {
        $url = (string) $url;
        if (preg_match('#^(https?:)?//#i', $url)) {
            $base = rtrim(asset(''), '/');
            // asset() and the address may differ only in http/https
            $strip = function ($u) { return preg_replace('#^(https?:)?//#i', '//', $u); };
            if (stripos($strip($url), $strip($base) . '/') !== 0) {
                return null;
            }
            $url = substr($strip($url), strlen($strip($base)));
        }
        $path = parse_url($url, PHP_URL_PATH);

        return $path ? rawurldecode(ltrim($path, '/')) : null;
    }

    /**
     * Full path of a picture that may be copied, or null.
     */
    public static function sourcePath($relative)
    {
        $relative = (string) $relative;
        if ($relative === '' || strpos($relative, "\0") !== false || strpos($relative, '\\') !== false
            || preg_match('#(^|/)\.\.?(/|$)#', $relative) || strpos($relative, self::CACHE . '/') === 0) {
            return null;
        }
        $allowed = false;
        foreach (self::FOLDERS as $folder) {
            if (strpos($relative, $folder) === 0) {
                $allowed = true;
            }
        }
        if (!$allowed || !in_array(strtolower(pathinfo($relative, PATHINFO_EXTENSION)), self::TYPES, true)) {
            return null;
        }
        $file = realpath(public_path($relative));
        $public = realpath(public_path());
        if ($file === false || $public === false || strpos($file, $public . DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) {
            return null;
        }

        return $file;
    }

    public static function version($source)
    {
        return base_convert((string) filemtime($source), 10, 36);
    }

    /**
     * Makes the copy at $destination. False when the picture can't be read.
     */
    public static function make($source, $destination, $width, $square = false)
    {
        $info = @getimagesize($source);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return false;
        }
        @ini_set('memory_limit', '512M');
        switch ($info[2]) {
            case IMAGETYPE_JPEG: $image = @imagecreatefromjpeg($source); break;
            case IMAGETYPE_PNG: $image = @imagecreatefrompng($source); break;
            case IMAGETYPE_WEBP: $image = function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false; break;
            default: $image = false;
        }
        if (!$image) {
            return false;
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $image = self::turnUpright($image, $source);
        }
        if (!imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }

        $w = imagesx($image);
        $h = imagesy($image);
        if ($square || $w > $width) {
            // A square is cut from the middle; otherwise the whole picture is kept
            $x = $y = 0;
            $newH = $width;
            if ($square) {
                $side = min($w, $h);
                $x = intdiv($w - $side, 2);
                $y = intdiv($h - $side, 2);
                $w = $h = $side;
            } else {
                $newH = max(1, (int) round($h * $width / $w));
            }
            $small = imagecreatetruecolor($width, $newH);
            imagealphablending($small, false);
            imagesavealpha($small, true);
            imagefill($small, 0, 0, imagecolorallocatealpha($small, 0, 0, 0, 127));
            imagecopyresampled($small, $image, 0, 0, $x, $y, $width, $newH, $w, $h);
            imagedestroy($image);
            $image = $small;
        } else {
            imagealphablending($image, false);
            imagesavealpha($image, true);
        }

        $folder = dirname($destination);
        if (!is_dir($folder) && !@mkdir($folder, 0755, true) && !is_dir($folder)) {
            imagedestroy($image);
            return false;
        }
        // Written beside the final name first, so a visitor never gets a half-written file
        $temp = $destination . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $ok = imagewebp($image, $temp, 80);
        imagedestroy($image);
        if (!$ok || !@rename($temp, $destination)) {
            @unlink($temp);
            return is_file($destination);
        }
        @chmod($destination, 0644);

        return true;
    }

    /** Phone photos are stored sideways with a note saying which way is up; GD ignores the note */
    private static function turnUpright($image, $source)
    {
        if (!function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($source);
        $angle = [3 => 180, 6 => -90, 8 => 90][(int) ($exif['Orientation'] ?? 1)] ?? 0;
        if ($angle) {
            $turned = imagerotate($image, $angle, 0);
            if ($turned) {
                imagedestroy($image);
                return $turned;
            }
        }

        return $image;
    }
}
