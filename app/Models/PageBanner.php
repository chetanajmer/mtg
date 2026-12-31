<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A banner strip under the header for one page (admin: Banners > Page Banners). */
class PageBanner extends Model
{
    const UPLOAD_FOLDER = 'upload/page-banners';

    /** A 1 x 1 clear picture: what phones get when a banner has no mobile picture. */
    const EMPTY_PICTURE = 'data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==';

    protected $fillable = ['page', 'image', 'mobile_image', 'alt', 'link', 'is_active', 'ranking'];

    protected $casts = ['is_active' => 'boolean'];

    public function scopeOrdered($query)
    {
        return $query->orderBy('ranking')->orderBy('id');
    }

    public function imageUrl()
    {
        return asset($this->image);
    }

    /** Its real [width, height], so the page keeps the right space for it while it loads. */
    public function imageSize()
    {
        $size = is_file(public_path($this->image)) ? @getimagesize(public_path($this->image)) : false;
        return $size ? [$size[0], $size[1]] : [1920, 250];
    }

    /** The picture for phones, or null when the banner has none (phones then show no banner). */
    public function mobileImageUrl()
    {
        return $this->mobile_image ? asset($this->mobile_image) : null;
    }

    public function deleteUploadedImage()
    {
        self::deleteFile($this->image);
    }

    public function deleteMobileImage()
    {
        self::deleteFile($this->mobile_image);
    }

    /** Deletes a picture, only if it is one the admin uploaded. */
    private static function deleteFile($path)
    {
        if ($path && strpos($path, self::UPLOAD_FOLDER . '/') === 0 && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }

    /** Which page the current address is, from config/page_banners.php; 'default' when none matches. */
    public static function pageFor($request)
    {
        foreach (config('page_banners.pages') as $key => $page) {
            if ($page['paths'] && $request->is(...$page['paths'])) {
                return $key;
            }
        }
        return 'default';
    }

    /** The customer portal's one banner: the newest one switched on. Null when the admin has added none. */
    public static function portal()
    {
        return self::where('page', 'portal')->where('is_active', true)->latest('id')->first();
    }

    /**
     * The banner for this visit: one of the page's switched-on banners (or the Default ones), never the same
     * one twice in a row for this visitor when there is more than one. Null shows no strip.
     */
    public static function pick($request)
    {
        $noBanner = config('page_banners.no_banner', []);
        if ($noBanner && $request->is(...$noBanner)) {
            return null;
        }
        $page = self::pageFor($request);
        if (config('page_banners.pages.' . $page . '.strip') === false) {
            return null; // its banner is part of the page itself
        }
        $banners = self::where('page', $page)->where('is_active', true)->get();
        if ($banners->isEmpty() && $page !== 'default') {
            $page = 'default';
            $banners = self::where('page', $page)->where('is_active', true)->get();
        }
        if ($banners->isEmpty()) {
            return null;
        }

        $sessionKey = 'page_banner_last.' . $page;
        $last = $request->hasSession() ? $request->session()->get($sessionKey) : null;
        $choices = $banners->count() > 1 ? $banners->where('id', '!=', $last) : $banners;
        $banner = $choices->random();
        if ($request->hasSession()) {
            $request->session()->put($sessionKey, $banner->id);
        }
        return $banner;
    }
}
