<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Removes everything DemoDataSeeder added (rows marked "demo" and the
 * generated pictures). Real data is not touched.
 * Run: php artisan db:seed --class=DemoDataCleanupSeeder
 */
class DemoDataCleanupSeeder extends Seeder
{
    public function run()
    {
        $productIds = DB::table('products')->where('old_modelno', 'like', 'DEMO-%')->orWhere('modelno', 'like', 'DEMO-%')->pluck('id');
        DB::table('product_tier_prices')->whereIn('product_id', $productIds)->delete();
        DB::table('reviews')->where('email', 'like', '%@demo.example.test')->delete();
        DB::table('b2enquiries')->where('email', 'like', '%@demo.example.test')->delete();
        DB::table('products')->whereIn('id', $productIds)->delete();
        DB::table('brands')->where('slug', 'like', 'demo-%')->delete();
        DB::table('childsubcategories')->where('slug', 'like', 'demo-%')->delete();
        DB::table('subcategories')->where('image1', 'like', 'demo-%')->update(['image1' => null]); // real subcategories: only the demo picture goes
        DB::table('coupons')->where('coupon_code', 'like', 'DEMO%')->delete();
        DB::table('sliders')->where('slug', 'like', 'demo-%')->delete();
        DB::table('storeusers')->where('email', 'like', '%@demo.example.test')->delete();

        // Pictures drawn for real products under the names those products expect
        $list = public_path(DemoDataSeeder::PRODUCT_PICTURES_LIST);
        if (is_file($list)) {
            foreach ((array) json_decode(File::get($list), true) as $name) {
                if (is_string($name) && $name !== '' && basename($name) === $name) {
                    File::delete(public_path('upload/product/thumbnail/' . $name));
                }
            }
            File::delete($list);
        }
        DB::table('products')->where('thumbnail', 'like', 'demo-product-%')->update(['thumbnail' => null]);

        File::deleteDirectory(public_path('upload/product/demo')); // used by the first version of the demo seeder
        foreach (['upload/product', 'upload/product/thumbnail', 'upload/brand', 'upload/childsubcategory', 'upload/subcategory', 'upload/slider'] as $folder) {
            foreach (File::glob(public_path($folder . '/demo-*.png')) as $file) {
                File::delete($file);
            }
        }

        if ($this->command) {
            $this->command->info('Old demo data removed.');
        }
    }
}
