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
        $card = HomeCategoryCard::where('category_id', $id)->first();
        return HomeCategoryCard::pictureFor($card, (object) ['image1' => $image1]);
    }
}
