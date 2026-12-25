<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Several CSS files from public/ as one short text, to put inside a page's <style>: the browser can then draw
 * the page without asking for them first. The files stay the place to make changes: a changed file has a new
 * change time, so the text is made again by itself.
 */
class InlineCss
{
    /** @param array $files paths under public/, in the order they apply */
    public static function of(array $files)
    {
        $key = 'inline_css.' . md5(asset('') . '|' . implode('|', array_map(function ($file) {
            return $file . '@' . filemtime(public_path($file));
        }, $files)));

        return Cache::remember($key, now()->addDays(30), function () use ($files) {
            return implode('', array_map([self::class, 'read'], $files));
        });
    }

    private static function read($file)
    {
        return self::shorten(file_get_contents(public_path($file)), $file);
    }

    /** CSS text of a file under public/, shorter and usable from any address */
    public static function shorten($css, $file)
    {
        // Picture addresses are written from the CSS file's folder; in a page they need the full address
        $folder = dirname($file);
        $css = preg_replace_callback('#url\(\s*([\'"]?)(?!data:|https?:|/)([^\'")]+)\1\s*\)#i', function ($m) use ($folder) {
            $path = $folder . '/' . $m[2];
            while (preg_match('#[^/.][^/]*/\.\./#', $path)) {
                $path = preg_replace('#[^/.][^/]*/\.\./#', '', $path, 1);
            }
            return "url('" . asset($path) . "')";
        }, $css);
        // Without comments and spare spaces
        $css = preg_replace('#/\*.*?\*/#s', '', $css);
        $css = preg_replace('/\s+/', ' ', $css);
        $css = preg_replace('/\s*([{};])\s*/', '$1', $css);

        return trim(str_replace(';}', '}', $css));
    }
}
