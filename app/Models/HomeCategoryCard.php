<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A card under Search by Category on the homepage (admin: Setup & Config > Home Category Cards). */
class HomeCategoryCard extends Model
{
    const UPLOAD_FOLDER = 'upload/home-category-cards';
    const MAX_LINKS = 4;
    const HOME_LIMIT = 5; // how many categories the homepage shows

    protected $fillable = ['category_id', 'title', 'image', 'subcategory_ids', 'is_active', 'ranking'];

    protected $casts = ['subcategory_ids' => 'array', 'is_active' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('ranking')->orderBy('id');
    }

    public function imageUrl()
    {
        return asset($this->image);
    }

    /** Deletes the picture, only if it is one the admin uploaded. */
    public function deleteUploadedImage()
    {
        if (strpos($this->image, self::UPLOAD_FOLDER . '/') === 0 && is_file(public_path($this->image))) {
            @unlink(public_path($this->image));
        }
    }

    /**
     * Picture for a category on the homepage: a picture uploaded on its Home Category Card first, then the
     * category's own image (Categories > Edit), then the card's built-in default picture, else none.
     */
    public static function pictureFor($card, $category)
    {
        if ($card && $card->image && strpos($card->image, self::UPLOAD_FOLDER . '/') === 0 && is_file(public_path($card->image))) {
            return $card->imageUrl();
        }
        if (!empty($category->image1) && is_file(public_path('upload/category/' . $category->image1))) {
            return asset('upload/category/' . rawurlencode($category->image1));
        }
        if ($card && $card->image) {
            return $card->imageUrl();
        }
        return null;
    }

    /**
     * Same as pictureFor, but when there is none it borrows one: a picture of one of the category's products,
     * then of one of its subcategories, then the category banner. Null only when none of those has a file.
     */
    public static function pictureOrFallback($card, $category)
    {
        if ($picture = self::pictureFor($card, $category)) {
            return $picture;
        }
        // The borrowed picture is looked up again after 5 minutes, not on every visit
        return \Illuminate\Support\Facades\Cache::remember('home_card_borrowed.' . md5(asset('') . '|' . $category->id), 300, function () use ($category) {
            return self::borrowedPicture($category) ?: '';
        }) ?: null;
    }

    private static function borrowedPicture($category)
    {
        $products = Product::where('category', $category->id)->where('is_active', 'online')->orderBy('ranking')->orderBy('id')
            ->take(10)->get(['id', 'brand', 'thumbnail', 'image1', 'bulk_image']);
        foreach ($products as $product) {
            if ($picture = $product->imageUrl()) {
                return $picture;
            }
        }
        $files = Subcategory::where('catid', $category->id)->where('is_active', 'online')->orderBy('ranking')->orderBy('id')
            ->pluck('image1')->filter()->map(function ($file) { return 'upload/subcategory/' . $file; });
        if (!empty($category->bannerimage)) {
            $files->push('upload/category/' . $category->bannerimage);
        }
        foreach ($files as $file) {
            if (is_file(public_path($file))) {
                return asset(dirname($file) . '/' . rawurlencode(basename($file)));
            }
        }
        return null;
    }

    /**
     * The first HOME_LIMIT online categories, for the homepage's Search by Category. Categories with a card come first
     * in the cards' order and use the card's picture, title and links; a card switched off hides its category.
     * The rest follow in the Categories order, with no picture (the page shows a plain panel) and their first
     * four subcategories. Links are the chosen subcategories that are still online, else the first four.
     * @return array of ['title', 'image' (or null), 'url', 'links' => [['label', 'url']]]
     */
    public static function forHome()
    {
        // Not only the Featured ones: the cards' order decides which are shown
        $categories = Category::where('is_active', 'online')->orderBy('ranking')->orderBy('id')->get(['id', 'catname', 'slug', 'image1', 'bannerimage']);
        $cards = self::ordered()->get()->keyBy('category_id');
        $subcategories = Subcategory::where('is_active', 'online')->whereIn('catid', $categories->pluck('id')->all())
            ->orderBy('ranking')->orderBy('id')->get(['id', 'catid', 'catname', 'slug'])->groupBy('catid');

        $withCard = $categories->filter(function ($category) use ($cards) { return $cards->has($category->id); })
            ->sortBy(function ($category) use ($cards) { return [$cards[$category->id]->ranking, $cards[$category->id]->id]; });
        $without = $categories->reject(function ($category) use ($cards) { return $cards->has($category->id); });

        return $withCard->concat($without)
            ->reject(function ($category) use ($cards) { return $cards->has($category->id) && !$cards[$category->id]->is_active; })
            ->take(self::HOME_LIMIT)
            ->map(function ($category) use ($cards, $subcategories) {
                $card = $cards->get($category->id);
                $own = $subcategories->get($category->id, collect());
                $chosen = $card ? array_map('intval', $card->subcategory_ids ?: []) : [];
                $links = $chosen
                    ? $own->whereIn('id', $chosen)->sortBy(function ($sub) use ($chosen) { return array_search($sub->id, $chosen); })
                    : $own;
                return [
                    'title' => ($card ? $card->title : null) ?: $category->catname,
                    'image' => \App\Support\LightImage::url(self::pictureOrFallback($card, $category)), // a light copy of a heavy picture
                    'url' => url('category/' . $category->slug),
                    'links' => $links->take(self::MAX_LINKS)->map(function ($sub) {
                        return ['label' => $sub->catname, 'url' => url('subcategory/' . $sub->slug)];
                    })->values()->all(),
                ];
            })->values()->all();
    }
}
