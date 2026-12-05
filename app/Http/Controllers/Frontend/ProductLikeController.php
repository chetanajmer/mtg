<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductLikeController extends Controller
{
    /** Cookie that tells a visitor's browser apart, so a visitor likes a product only once */
    const COOKIE = 'mtg_liker';

    /**
     * Like or unlike a product. Returns whether it is now liked and the new count.
     */
    public function toggle(Request $request, $id)
    {
        $product = Product::where('id', $id)->where('is_active', 'online')->first();
        if (!$product) {
            return response()->json(['message' => 'Product not found.'], 404);
        }

        $token = $request->cookie(self::COOKIE);
        if (!session()->has('userid') && !self::validToken($token)) {
            $token = Str::random(40);
        }
        $liker = self::likerFor($token);

        $where = ['product_id' => $product->id, 'liker' => $liker];
        $liked = !DB::table('product_likes')->where($where)->exists();
        if ($liked) {
            DB::table('product_likes')->insertOrIgnore($where + ['created_at' => now()]);
        } else {
            DB::table('product_likes')->where($where)->delete();
        }

        $count = DB::table('product_likes')->where('product_id', $product->id)->count();
        DB::table('products')->where('id', $product->id)->update(['likes_count' => $count]);

        $response = response()->json(['liked' => $liked, 'count' => $count]);
        if (!session()->has('userid')) {
            $response->cookie(self::COOKIE, $token, 60 * 24 * 365 * 2);
        }
        return $response;
    }

    /**
     * Whether the current customer or visitor has liked this product.
     */
    public static function likedByCurrent(Product $product)
    {
        $token = request()->cookie(self::COOKIE);
        if (!session()->has('userid') && !self::validToken($token)) {
            return false;
        }
        return DB::table('product_likes')->where('product_id', $product->id)->where('liker', self::likerFor($token))->exists();
    }

    private static function likerFor($token)
    {
        return session()->has('userid') ? 'user:' . session()->get('userid') : 'guest:' . $token;
    }

    private static function validToken($token)
    {
        return is_string($token) && preg_match('/^[A-Za-z0-9]{40}$/', $token);
    }
}
