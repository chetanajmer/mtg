<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    public $timestamps=false;

    /**
     * The picture the homepage shows for a category, for the admin pages: same order as the homepage
     * (see HomeCategoryCard::pictureFor), or null when there is none.
     */
    public static function pictureUrl($id, $image1)
    {
        // All cards in one query, not one per row of the list
        $cards = once(function () { return HomeCategoryCard::orderByDesc('id')->get()->keyBy('category_id'); });
        return HomeCategoryCard::pictureFor($cards->get($id), (object) ['image1' => $image1]);
    }
}
