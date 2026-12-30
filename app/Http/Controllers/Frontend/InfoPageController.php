<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Branding_option;

/**
 * Information pages: Branding Methods, FAQs, Privacy Policy, Brands, Sustainability and Location.
 * Wording from the client's "Content Addition in Website" brief; styles in web_frontend/assets/css/info-pages.css.
 */
class InfoPageController extends Controller
{
    /** Office address and the Google Maps link from the brief. */
    public const ADDRESS = 'Office 201, Al Safa Commercial Building, Bur Dubai, Dubai, UAE';
    public const MAP_LINK = 'https://share.google/aWEzDb67rSRRnBm50';

    public function brandingMethods()
    {
        return view('web_frontend.info.branding-methods', ['pictures' => $this->brandingPictures()]);
    }

    public function faqs()
    {
        return view('web_frontend.info.faqs');
    }

    public function privacy()
    {
        return view('web_frontend.info.privacy-policy');
    }

    /** Terms, cookies, how to order, shipping and returns: the page of config/policy_pages.php at this address. */
    public function policy(\Illuminate\Http\Request $request)
    {
        return view('web_frontend.info.policy', ['page' => config('policy_pages')[$request->path()] ?? abort(404)]);
    }

    /** Brands: the names on the admin Branding Options page (/branding-options), each linking to its products. */
    public function brands()
    {
        $brands = Branding_option::orderBy('name')->get()
            ->filter(function ($brand) { return trim((string) $brand->name) !== ''; })
            ->unique(function ($brand) { return mb_strtolower(trim($brand->name)); })
            ->values();

        // How many online products carry each brand (products store the names, in any case, comma separated)
        $counts = [];
        foreach (\App\Models\Product::where('is_active', 'online')->whereNotNull('branding_options')->where('branding_options', '!=', '')->get(['id', 'branding_options']) as $product) {
            foreach (array_unique(array_map(function ($name) { return mb_strtolower(trim($name)); }, $product->brandingOptionList())) as $name) {
                $counts[$name] = ($counts[$name] ?? 0) + 1;
            }
        }

        return view('web_frontend.info.brands', compact('brands', 'counts'));
    }

    public function sustainability()
    {
        return view('web_frontend.info.sustainability', ['materials' => array_keys(StoreCategoryController::MATERIALS)]);
    }

    public function location()
    {
        return view('web_frontend.info.location');
    }

    /** Branding Options pictures by lower-case name, for the methods that have one. */
    private function brandingPictures()
    {
        $pictures = [];
        foreach (Branding_option::all() as $option) {
            if (trim((string) $option->name) !== '' && $option->image && is_file(public_path('upload/branding_options/' . $option->image))) {
                $pictures[mb_strtolower(trim($option->name))] = asset('upload/branding_options/' . $option->image);
            }
        }

        return $pictures;
    }
}
