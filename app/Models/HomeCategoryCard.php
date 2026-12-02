<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A card under Search by Category on the homepage (admin: Setup & Config > Home Category Cards). */
class HomeCategoryCard extends Model
{
    const UPLOAD_FOLDER = 'upload/home-category-cards';
    const MAX_LINKS = 4;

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
     * Every online category, for the homepage's Search by Category slider. Categories with a card come first
     * in the cards' order and use the card's picture, title and links; a card switched off hides its category.
     * The rest follow in the Categories order, with no picture (the page shows a plain panel) and their first
     * four subcategories. Links are the chosen subcategories that are still online, else the first four.
     * @return array of ['title', 'image' (or null), 'url', 'links' => [['label', 'url']]]
     */
    public static function forHome()
    {
        $categories = Category::where('is_active', 'online')->orderBy('ranking')->orderBy('id')->get(['id', 'catname', 'slug']);
        $cards = self::ordered()->get()->keyBy('category_id');
        $subcategories = Subcategory::where('is_active', 'online')->whereIn('catid', $categories->pluck('id')->all())
            ->orderBy('ranking')->orderBy('id')->get(['id', 'catid', 'catname', 'slug'])->groupBy('catid');

        $withCard = $categories->filter(function ($category) use ($cards) { return $cards->has($category->id); })
            ->sortBy(function ($category) use ($cards) { return [$cards[$category->id]->ranking, $cards[$category->id]->id]; });
        $without = $categories->reject(function ($category) use ($cards) { return $cards->has($category->id); });

        return $withCard->concat($without)
            ->reject(function ($category) use ($cards) { return $cards->has($category->id) && !$cards[$category->id]->is_active; })
            ->map(function ($category) use ($cards, $subcategories) {
                $card = $cards->get($category->id);
                $own = $subcategories->get($category->id, collect());
                $chosen = $card ? array_map('intval', $card->subcategory_ids ?: []) : [];
                $links = $chosen
                    ? $own->whereIn('id', $chosen)->sortBy(function ($sub) use ($chosen) { return array_search($sub->id, $chosen); })
                    : $own;
                return [
                    'title' => ($card ? $card->title : null) ?: $category->catname,
                    'image' => $card ? $card->imageUrl() : null,
                    'url' => url('category/' . $category->slug),
                    'links' => $links->take(self::MAX_LINKS)->map(function ($sub) {
                        return ['label' => $sub->catname, 'url' => url('subcategory/' . $sub->slug)];
                    })->values()->all(),
                ];
            })->values()->all();
    }
}
