<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Cache;

// "Search with Product Image": finds the products whose photo looks most like a picture
// the customer uploads. No AI service is needed: each photo gets a small fingerprint
// (its rough shape, and its colours with the white background left out) and the
// fingerprints are compared. It works best with a clear photo of a single product.
class ImageMatch
{
    // How many of the closest products are shown
    private const SHOWN = 24;

    /**
     * @return \Illuminate\Support\Collection products, closest first
     */
    public function closest($uploadPath)
    {
        $wanted = $this->fingerprint(@file_get_contents($uploadPath));
        if (!$wanted) {
            return collect();
        }

        $scored = [];
        foreach (Product::where('is_active', 'online')->get() as $product) {
            $file = $this->localFile($product->imageUrl());
            if (!$file) {
                continue;
            }
            $print = Cache::rememberForever('image-match:' . md5($file . '|' . filemtime($file)), function () use ($file) {
                return $this->fingerprint(@file_get_contents($file)) ?: false;
            });
            if ($print) {
                $scored[] = [$this->distance($wanted, $print), $product];
            }
        }
        usort($scored, function ($a, $b) { return $a[0] <=> $b[0]; });

        return collect(array_slice($scored, 0, self::SHOWN))->map(function ($row) { return $row[1]; });
    }

    // The photo's file on this server, or null for a photo kept somewhere else
    private function localFile($url)
    {
        $base = rtrim(asset('/'), '/') . '/';
        if (!$url || strpos($url, $base) !== 0) {
            return null;
        }
        $file = public_path(rawurldecode(substr($url, strlen($base))));

        return is_file($file) ? $file : null;
    }

    /**
     * @return array|null ['hash' => 64 bits as a string of 0/1, 'colors' => 64 shares adding up to 1]
     */
    private function fingerprint($bytes)
    {
        if (!$bytes) {
            return null;
        }
        $image = @imagecreatefromstring($bytes);
        if (!$image) {
            return null;
        }

        // Shape: brighter or darker than the next pixel, on a 9 x 8 grey copy
        $small = imagecreatetruecolor(9, 8);
        imagecopyresampled($small, $image, 0, 0, 0, 0, 9, 8, imagesx($image), imagesy($image));
        $hash = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $hash .= $this->grey($small, $x, $y) > $this->grey($small, $x + 1, $y) ? '1' : '0';
            }
        }

        // Colours: 4 levels of red, green and blue on a 24 x 24 copy, skipping the near-white background
        $thumb = imagecreatetruecolor(24, 24);
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, 24, 24, imagesx($image), imagesy($image));
        $colors = array_fill(0, 64, 0);
        $counted = 0;
        for ($y = 0; $y < 24; $y++) {
            for ($x = 0; $x < 24; $x++) {
                $rgb = imagecolorat($thumb, $x, $y);
                $r = ($rgb >> 16) & 255; $g = ($rgb >> 8) & 255; $b = $rgb & 255;
                if ($r > 235 && $g > 235 && $b > 235) {
                    continue;
                }
                $colors[intdiv($r, 64) * 16 + intdiv($g, 64) * 4 + intdiv($b, 64)]++;
                $counted++;
            }
        }
        if ($counted) {
            $colors = array_map(function ($n) use ($counted) { return $n / $counted; }, $colors);
        }

        return ['hash' => $hash, 'colors' => $colors];
    }

    private function grey($image, $x, $y)
    {
        $rgb = imagecolorat($image, $x, $y);

        return (($rgb >> 16) & 255) * 0.299 + (($rgb >> 8) & 255) * 0.587 + ($rgb & 255) * 0.114;
    }

    // 0 for the same picture, up to 1 for nothing alike; shape and colour count half each
    private function distance(array $a, array $b)
    {
        $bits = 0;
        for ($i = 0; $i < 64; $i++) {
            $bits += $a['hash'][$i] !== $b['hash'][$i] ? 1 : 0;
        }
        $colors = 0;
        for ($i = 0; $i < 64; $i++) {
            $colors += abs($a['colors'][$i] - $b['colors'][$i]);
        }

        return 0.5 * ($bits / 64) + 0.5 * ($colors / 2);
    }
}
