<?php

namespace App\Services;

use App\Models\Product;

// "Search with Product Image": finds the products whose photo is, or looks most like, a picture the
// customer uploads. No AI service is needed: each photo gets a small fingerprint (its shape, and its
// colours with the plain background left out) and the fingerprints are compared. It works best with a
// clear photo of a single product.
// The fingerprints are kept in storage/app/product-photo-index.json. A search adds photos that are new
// since the last one, for a few seconds at most; "php artisan products:photo-index" does all of them.
class ImageMatch
{
    // How many of the closest products are shown
    private const SHOWN = 24;
    // Distances (0 = the same picture): up to SAME it is the same photo, above ALIKE it isn't worth showing
    private const SAME = 0.13;
    private const ALIKE = 0.24;
    // Longest time a search may spend on photos without a fingerprint
    private const SEARCH_SECONDS = 8;
    // Changes when fingerprint() does, so old fingerprints are made again
    private const VERSION = 2;

    /**
     * @return array|null ['ids' => product ids, closest first, 'same' => how many of them have this very photo],
     *                    or null when the picture can't be read
     */
    public function closest($uploadPath)
    {
        $wanted = $this->fingerprint($uploadPath);
        if (!$wanted) {
            return null;
        }

        $photos = $this->productPhotos();
        $index = $this->index($photos, self::SEARCH_SECONDS)['photos'];
        $best = [];
        foreach ($photos as $productId => $files) {
            foreach ($files as $file) {
                if (empty($index[$file]['print'])) {
                    continue;
                }
                $distance = $this->distance($wanted, $index[$file]['print']);
                if ($distance <= self::ALIKE && $distance < ($best[$productId] ?? 2)) {
                    $best[$productId] = $distance;
                }
            }
        }
        asort($best);

        return [
            'ids' => array_slice(array_keys($best), 0, self::SHOWN),
            'same' => min(self::SHOWN, count(array_filter($best, function ($distance) { return $distance <= self::SAME; }))),
        ];
    }

    /**
     * Makes the missing fingerprints and forgets those of deleted photos.
     *
     * @param array $photos from productPhotos()
     * @param int|null $seconds stop after this long; null does every photo
     * @return array ['photos' => [file => ['time', 'print']], 'made' => number made now, 'left' => number still missing]
     */
    public function index(array $photos, $seconds = null)
    {
        $path = storage_path('app/product-photo-index.json');
        $saved = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        $old = ($saved['version'] ?? null) === self::VERSION ? $saved['photos'] : [];

        // Every product's main photo first, then the second ones, and so on, so a search that runs out of time knows them all
        $order = [];
        foreach ($photos as $files) {
            foreach (array_values($files) as $place => $file) {
                $order[$file] = min($place, $order[$file] ?? $place);
            }
        }
        asort($order);

        $index = [];
        $made = 0;
        $left = 0;
        $start = microtime(true);
        foreach (array_keys($order) as $file) {
            $time = filemtime(public_path($file));
            if (isset($old[$file]) && $old[$file]['time'] === $time) {
                $index[$file] = $old[$file];
            } elseif ($seconds !== null && microtime(true) - $start > $seconds) {
                $left++;
            } else {
                $index[$file] = ['time' => $time, 'print' => $this->fingerprint(public_path($file))];
                $made++;
            }
        }
        if ($made || count($index) !== count($old)) {
            // Written beside the old file and swapped in, so another search never reads half a file
            $new = $path . '.' . getmypid();
            if (@file_put_contents($new, json_encode(['version' => self::VERSION, 'photos' => $index])) !== false) {
                @rename($new, $path);
            }
        }

        return ['photos' => $index, 'made' => $made, 'left' => $left];
    }

    /** @return array product id => its photos on this server, as paths under public/ */
    public function productPhotos()
    {
        $columns = ['thumbnail', 'image1', 'image2', 'image3', 'image4', 'image5', 'image6', 'image7', 'image8', 'bulk_image'];
        $photos = [];
        foreach (Product::where('is_active', 'online')->toBase()->get(array_merge(['id'], $columns)) as $product) {
            $files = [];
            foreach ($columns as $column) {
                foreach (explode(',', (string) $product->$column) as $name) {
                    $file = $this->localFile(trim($name));
                    if ($file) {
                        $files[$file] = $file;
                    }
                }
            }
            $photos[$product->id] = array_values($files);
        }

        return $photos;
    }

    // Where Product::imageUrl() looks for a photo; null for one kept on another website
    private function localFile($name)
    {
        if ($name === '' || preg_match('#^https?://|\.\.#i', $name)) {
            return null;
        }
        $places = strpos($name, '/') !== false ? [ltrim($name, '/')] : ['upload/product/thumbnail/' . $name, 'upload/product/' . $name];
        foreach ($places as $file) {
            if (is_file(public_path($file))) {
                return $file;
            }
        }

        return null;
    }

    /**
     * @return array|null ['shape' => 256 grey values as hex, 'colors' => [colour => share], the shares adding up to 1]
     */
    private function fingerprint($path)
    {
        $size = @getimagesize($path);
        if (!$size || $size[0] < 8 || $size[1] < 8 || $size[0] * $size[1] > 40000000) {
            return null; // not a picture, or so big that opening it could use up the memory
        }
        $image = @imagecreatefromstring((string) @file_get_contents($path));
        if (!$image) {
            return null;
        }

        // A small copy on white (some photos have a see-through background)
        $scale = 160 / max($size[0], $size[1]);
        $w = max(8, (int) round($size[0] * $scale));
        $h = max(8, (int) round($size[1] * $scale));
        $small = imagecreatetruecolor($w, $h);
        imagefill($small, 0, 0, 0xFFFFFF);
        imagecopyresampled($small, $image, 0, 0, 0, 0, $w, $h, $size[0], $size[1]);

        // Only the product itself, without the plain space around it. Twice, as a screenshot can have
        // a white edge around a photo that has a plain background of its own
        [$left, $top, $right, $bottom] = [0, 0, $w - 1, $h - 1];
        $background = null;
        for ($round = 0; $round < 2; $round++) {
            $plain = $this->plainBackground($small, $left, $top, $right, $bottom);
            if (!$plain) {
                break;
            }
            [$l, $t, $r, $b] = [$right, $bottom, $left, $top];
            for ($y = $top; $y <= $bottom; $y++) {
                for ($x = $left; $x <= $right; $x++) {
                    if ($this->apart($this->rgb($small, $x, $y), $plain) > 30) {
                        $l = min($l, $x); $r = max($r, $x);
                        $t = min($t, $y); $b = max($b, $y);
                    }
                }
            }
            if ($r - $l < 8 || $b - $t < 8) {
                break;
            }
            $background = $plain;
            [$left, $top, $right, $bottom] = [$l, $t, $r, $b];
        }
        $cw = $right - $left + 1;
        $ch = $bottom - $top + 1;

        // Shape: how light each part is, on a 16 x 16 grey copy
        $grid = imagecreatetruecolor(16, 16);
        imagecopyresampled($grid, $small, 0, 0, $left, $top, 16, 16, $cw, $ch);
        $shape = '';
        for ($y = 0; $y < 16; $y++) {
            for ($x = 0; $x < 16; $x++) {
                $shape .= chr((int) round($this->grey($grid, $x, $y)));
            }
        }
        $shape = bin2hex($shape);

        // Colours: 4 levels of red, green and blue on a 32 x 32 copy, skipping the background
        $thumb = imagecreatetruecolor(32, 32);
        imagecopyresampled($thumb, $small, 0, 0, $left, $top, 32, 32, $cw, $ch);
        $colors = [];
        for ($y = 0; $y < 32; $y++) {
            for ($x = 0; $x < 32; $x++) {
                $rgb = $this->rgb($thumb, $x, $y);
                if ($background && $this->apart($rgb, $background) <= 30) {
                    continue;
                }
                // Shared between the nearest levels, so a slightly lighter copy of a photo still counts as the same colour
                foreach ($this->levels($rgb[0]) as $r => $rs) {
                    foreach ($this->levels($rgb[1]) as $g => $gs) {
                        foreach ($this->levels($rgb[2]) as $b => $bs) {
                            $key = 'c' . ($r * 16 + $g * 4 + $b);
                            $colors[$key] = ($colors[$key] ?? 0) + $rs * $gs * $bs;
                        }
                    }
                }
            }
        }
        $total = array_sum($colors);
        $colors = $total ? array_filter(array_map(function ($n) use ($total) { return round($n / $total, 4); }, $colors)) : [];

        return ['shape' => $shape, 'colors' => $colors, 'ratio' => round($cw / $ch, 3)];
    }

    // The colour of the four corners of this part of the picture, or null when they differ
    private function plainBackground($image, $left, $top, $right, $bottom)
    {
        $first = $this->rgb($image, $left + 1, $top + 1);
        foreach ([[$right - 1, $top + 1], [$left + 1, $bottom - 1], [$right - 1, $bottom - 1]] as [$x, $y]) {
            if ($this->apart($this->rgb($image, $x, $y), $first) > 24) {
                return null;
            }
        }

        return $first;
    }

    // How much a value of 0 to 255 belongs to each of 4 levels, e.g. [1 => 0.7, 2 => 0.3]
    private function levels($value)
    {
        $at = $value / 85;
        $low = min(2, (int) $at);
        $share = $at - $low;

        return array_filter([$low => 1 - $share, $low + 1 => $share]);
    }

    private function rgb($image, $x, $y)
    {
        $rgb = imagecolorat($image, $x, $y);

        return [($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255];
    }

    private function apart(array $a, array $b)
    {
        return max(abs($a[0] - $b[0]), abs($a[1] - $b[1]), abs($a[2] - $b[2]));
    }

    private function grey($image, $x, $y)
    {
        [$r, $g, $b] = $this->rgb($image, $x, $y);

        return $r * 0.299 + $g * 0.587 + $b * 0.114;
    }

    // 0 for the same picture, up to 1 for nothing alike: shape and colour half each, then more for other proportions
    private function distance(array $a, array $b)
    {
        $colors = 0;
        foreach ($a['colors'] + $b['colors'] as $key => $share) {
            $colors += abs(($a['colors'][$key] ?? 0) - ($b['colors'][$key] ?? 0));
        }
        $rest = 0.5 * ($colors / 2) + 0.15 * min(1, abs(log($a['ratio'] / $b['ratio'])));
        if ($rest > self::ALIKE) {
            return min(1, $rest); // too far already, whatever its shape
        }

        return min(1, $rest + 0.5 * $this->shapeDistance($a['shape'], $b['shape']));
    }

    // Compared in place and moved one step each way, as the same photo is often cut a little differently.
    // Only light against dark counts, not how bright the whole photo is
    private function shapeDistance($a, $b)
    {
        $a = array_values(unpack('C*', (string) hex2bin($a)));
        $b = array_values(unpack('C*', (string) hex2bin($b)));
        $best = 0;
        for ($dy = -1; $dy <= 1; $dy++) {
            for ($dx = -1; $dx <= 1; $dx++) {
                $n = $sa = $sb = $aa = $bb = $ab = 0;
                for ($y = max(0, -$dy); $y < min(16, 16 - $dy); $y++) {
                    for ($x = max(0, -$dx); $x < min(16, 16 - $dx); $x++) {
                        $p = $a[$y * 16 + $x];
                        $q = $b[($y + $dy) * 16 + $x + $dx];
                        $n++; $sa += $p; $sb += $q; $aa += $p * $p; $bb += $q * $q; $ab += $p * $q;
                    }
                }
                $spread = ($n * $aa - $sa * $sa) * ($n * $bb - $sb * $sb);
                if ($spread > 0) {
                    $best = max($best, ($n * $ab - $sa * $sb) / sqrt($spread));
                }
            }
        }

        return 1 - $best;
    }
}
