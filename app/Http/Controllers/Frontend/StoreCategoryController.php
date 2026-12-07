<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\Subcategory;
use App\Services\ProductListing;
use Illuminate\Http\Request;

class StoreCategoryController extends Controller
{
    public function category(Request $request, ProductListing $listing, $slug)
    {
        $category = Category::where('slug', $slug)->where('is_active', 'online')->first();
        if (!$category) {
            abort(404);
        }

        $currentSubcategory = null;
        if (is_string($request->query('sub'))) {
            $currentSubcategory = Subcategory::where('catid', $category->id)->where('is_active', 'online')->where('slug', $request->query('sub'))->first();
        }

        $query = Product::where('is_active', 'online')->where('category', $category->id);
        if ($currentSubcategory) {
            $query->where('subcategory', $currentSubcategory->id);
        }
        // Popular: most liked first, then best sellers, then the admin's ranking, then the latest
        $all = $query->orderByDesc('likes_count')->orderByRaw("most_selling='online' desc")->orderByRaw('ranking IS NULL, ranking')->orderByDesc('id')->get();

        $pages = config('category_pages');
        $design = $pages[$category->slug] ?? $pages['default'];

        return view('web_frontend.category', [
            'category' => $category,
            'currentSubcategory' => $currentSubcategory,
            'design' => $design,
            'banner' => $this->bannerUrl($category, $design),
        ] + $listing->build($request, $all, $category->id));
    }

    // The old list view address now opens the same page
    public function listview($slug)
    {
        return redirect('category/' . $slug, 301);
    }

    // Subcategories open their category page with that subcategory selected
    public function subcategory($slug)
    {
        $subcategory = Subcategory::where('slug', $slug)->where('is_active', 'online')->first();
        $category = $subcategory ? Category::where('id', $subcategory->catid)->where('is_active', 'online')->first() : null;
        if (!$category) {
            abort(404);
        }

        return redirect('category/' . $category->slug . '?sub=' . urlencode($subcategory->slug), 301);
    }

    public function subcategorylist($slug)
    {
        return $this->subcategory($slug);
    }

    // A banner uploaded in the admin panel comes first, then the owner's banner for this category
    private function bannerUrl($category, $design)
    {
        if ($category->bannerimage && is_file(public_path('upload/category/' . $category->bannerimage))) {
            return asset('upload/category/' . $category->bannerimage);
        }
        if (!empty($design['banner']) && is_file(public_path('web_frontend/assets/images/categories/' . $design['banner']))) {
            return asset('web_frontend/assets/images/categories/' . $design['banner']);
        }

        return null;
    }
}
