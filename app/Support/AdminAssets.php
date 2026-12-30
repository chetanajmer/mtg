<?php

namespace App\Support;

/**
 * The admin panel's CSS and JavaScript (config/admin_assets.php), joined into a few files so a page doesn't ask
 * for a hundred. The joined files are kept in public/upload/_b/ (deploys never touch it); their name changes when
 * one of the originals does, so changes show at once. When they can't be saved, the originals are linked instead.
 */
class AdminAssets
{
    private const FOLDER = 'upload/_b';

    /** Names of the plugin groups a page uses, from its HTML and scripts */
    public static function groupsIn($html)
    {
        preg_match_all('#data-late-plugins="([^"]+)"#', $html, $late);
        $late = explode(' ', implode(' ', $late[1]));

        return array_values(array_diff(array_keys(array_filter(config('admin_assets.groups'), function ($group) use ($html) {
            return preg_match('#' . $group['find'] . '#i', $html) === 1;
        })), $late));
    }

    /** The page's own part, with its main area marked for screen readers */
    public static function content($html)
    {
        return preg_replace('#<div class="content-page"#', '<div role="main" class="content-page"', (string) $html, 1);
    }

    /** The page's heading, for the browser tab */
    public static function pageName($html)
    {
        $found = preg_match('#<h[1-6][^>]*class="[^"]*page-title[^>]*>(.*?)</h[1-6]>#s', $html, $m) ? $m[1]
            : (preg_match('#<h[1-6][^>]*>(.*?)</h[1-6]>#s', $html, $m) ? $m[1] : '');
        $found = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($found), ENT_QUOTES)));

        return $found !== '' ? mb_substr($found, 0, 60) : 'Admin panel';
    }

    /** A page's scripts without the <style> blocks among them, and those blocks */
    public static function liftStyles($html)
    {
        $styles = [];
        // Scripts are matched first and left alone, as they may hold the text <style>
        $html = preg_replace_callback('#<script\b.*?</script>|<!--.*?-->|<style\b.*?</style>#si', function ($m) use (&$styles) {
            if (stripos($m[0], '<style') !== 0) {
                return $m[0];
            }
            $styles[] = $m[0];

            return '';
        }, (string) $html);

        return [$html, $styles];
    }

    /** Addresses to link for a list of files, joined into one when possible */
    public static function urls($name, array $files, $type = 'js', $base = 'assets/')
    {
        $key = '';
        foreach ($files as $file) {
            $key .= $file . '@' . @filemtime(public_path($base . $file)) . '|';
        }
        $path = self::FOLDER . '/' . $name . '-' . substr(md5($key . '4'), 0, 12) . '.' . $type;
        if (is_file(public_path($path)) || self::join($files, public_path($path), $type, $base)) {
            return [asset($path)];
        }

        return array_map(function ($file) use ($base) { return asset($base . $file) . '?v=' . @filemtime(public_path($base . $file)); }, $files);
    }

    /** The website's own styles (web_frontend/assets/css), joined and shortened: one file instead of several */
    public static function siteCss($name, array $files)
    {
        return self::urls($name, $files, 'css', 'web_frontend/assets/css/');
    }

    public static function cssUrls()
    {
        return self::urls('admin', config('admin_assets.css'), 'css');
    }

    /** What admin-plugins.js needs to load a group a page turns out to use */
    public static function lazyGroups(array $loaded)
    {
        $lazy = [];
        foreach (config('admin_assets.groups') as $name => $group) {
            if (!in_array($name, $loaded, true)) {
                $lazy[] = ['name' => $name, 'urls' => self::urls($name, $group['files']), 'fn' => $group['fn'] ?? [], 'globals' => $group['globals'] ?? []];
            }
        }

        return $lazy;
    }

    /**
     * What pages add to the <head> themselves: Cropper is used only after a picture is chosen, so it no longer
     * holds back the page, and popper.js is dropped (only Bootstrap 4 needs it, the admin has 3).
     */
    public static function headerScripts($html)
    {
        $html = preg_replace('#<script[^>]+popper(\.min)?\.js[^>]*>\s*</script>#i', '', (string) $html);
        $html = preg_replace('#<script(?![^>]*\bdefer\b)([^>]+cropper(?:\.min)?\.js[^>]*)>#i', '<script defer$1>', $html);

        return preg_replace_callback('#<link\b[^>]*https://[^>]*>#i', function ($m) {
            return stripos($m[0], 'stylesheet') === false || stripos($m[0], 'media=') !== false ? $m[0]
                : preg_replace('#\s*/?>$#', ' media="print" onload="this.onload=null;this.media=\'all\'">', $m[0]);
        }, $html);
    }

    private static function join(array $files, $destination, $type, $base = 'assets/')
    {
        $text = '';
        foreach ($files as $file) {
            $source = @file_get_contents(public_path($base . $file));
            if ($source === false) {
                return false;
            }
            $source = preg_replace('/^\xEF\xBB\xBF/', '', $source);
            if ($type === 'css') {
                // Written from this file's own folder, so it works under any address of the site
                $source = str_replace(rtrim(asset(''), '/') . '/', '../../', InlineCss::shorten($source, $base . $file));
                // Google's fonts are linked in the layout: an @import only works at the top of a file, and is slow.
                // Icon fonts are declared in admin-first.css: declared again here, the browser would set out the whole page anew.
                $text .= preg_replace('/@import\s+url\([^)]*\);?|@charset\s+[^;]+;|@font-face\s*\{[^}]*\}/i', '', $source) . "\n";
            } else {
                $text .= preg_replace('#^//[\#@]\s*sourceMappingURL=.*$#m', '', $source) . "\n;\n";
            }
        }
        if (!is_dir(dirname($destination)) && !@mkdir(dirname($destination), 0755, true) && !is_dir(dirname($destination))) {
            return false;
        }
        // Written aside first, so nobody gets half a file
        $part = $destination . '.' . getmypid() . '.part';
        if (@file_put_contents($part, $text) === false) {
            return false;
        }
        if (!@rename($part, $destination)) {
            @unlink($part);
            return is_file($destination);
        }
        // Older versions of this file, a month after they were made
        foreach (glob(preg_replace('/-[0-9a-f]{12}\.(css|js)$/', '-????????????.$1', $destination)) ?: [] as $old) {
            if ($old !== $destination && filemtime($old) < time() - 30 * 86400) {
                @unlink($old);
            }
        }

        return true;
    }
}
