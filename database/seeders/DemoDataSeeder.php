<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dummy data for a LOCAL copy of the admin panel: brands, child
 * subcategories, products (with tier prices), coupons, home sliders,
 * reviews, B2B enquiries and customers. Pictures are generated with GD
 * into public/upload/... (that folder is not in git).
 *
 * Every row is marked as demo (slugs/codes/emails contain "demo"), so
 * running it again replaces the old demo rows, and
 *   php artisan db:seed --class=DemoDataCleanupSeeder
 * removes all of them and their pictures.
 *
 * Run: php artisan db:seed --class=DemoDataSeeder
 * Never run this on the live server.
 */
class DemoDataSeeder extends Seeder
{
    private const PALETTE = [
        [17, 18, 20], [154, 106, 31], [36, 77, 64], [112, 42, 52], [38, 64, 112],
        [90, 70, 120], [180, 120, 60], [60, 60, 60], [20, 110, 120], [140, 30, 30],
    ];

    public function run()
    {
        if (app()->environment('production')) {
            $this->command->error('Refusing to add demo data in production.');
            return;
        }
        if (!function_exists('imagecreatetruecolor')) {
            $this->command->error('The PHP GD extension is needed to draw the demo pictures.');
            return;
        }

        (new DemoDataCleanupSeeder())->setCommand($this->command)->run();

        $brandIds = $this->brands();
        $childIds = $this->childSubcategories();
        $subcatPictures = $this->subcategoryPictures();
        $productIds = $this->products($brandIds, $childIds);
        $productPictures = $this->productPictures();
        $this->coupons();
        $this->sliders();
        $this->reviews($productIds);
        $this->customersAndEnquiries($productIds);

        $this->command->info('Demo data added: ' . count($brandIds) . ' brands, ' . count($childIds) . ' child subcategories, ' . $subcatPictures . ' subcategory pictures, '
            . count($productIds) . ' products, ' . $productPictures . ' pictures for real products, 5 coupons, 3 sliders, 12 reviews, 10 customers, 8 B2B enquiries.');
    }

    private function brands()
    {
        $names = ['Demo Aurora Living', 'Demo Falcon Tech', 'Demo Oasis Leather', 'Demo Cedar & Co', 'Demo Nova Drinkware', 'Demo Atlas Office'];
        $ids = [];
        foreach ($names as $i => $name) {
            $slug = Str::slug($name);
            $file = $this->picture('upload/brand', $slug . '.png', 600, 300, str_replace('Demo ', '', $name), 'BRAND', $i);
            $ids[] = DB::table('brands')->insertGetId([
                'brandname' => $name, 'is_active' => 'online', 'brand_description' => 'Dummy brand for testing the admin panel.',
                'image1' => $file, 'homethumbnail' => $file, 'slug' => $slug, 'ranking' => 100 + $i,
                'metatitle' => $name, 'metadesc' => 'Dummy brand', 'featured' => $i < 3 ? 'online' : 'offline',
            ]);
        }
        return $ids;
    }

    private function childSubcategories()
    {
        $subcats = DB::table('subcategories')->where('is_active', 'online')->orderBy('id')->limit(6)->pluck('id')->all();
        $names = ['Demo Engraved Pens', 'Demo Leather Diaries', 'Demo Steel Bottles', 'Demo Wireless Chargers', 'Demo Desk Organisers', 'Demo Gift Hampers'];
        $ids = [];
        foreach ($names as $i => $name) {
            if (empty($subcats)) {
                break;
            }
            $slug = Str::slug($name);
            $file = $this->picture('upload/childsubcategory', $slug . '.png', 600, 400, str_replace('Demo ', '', $name), 'CATEGORY', $i + 3);
            $ids[] = DB::table('childsubcategories')->insertGetId([
                'catid' => (string) $subcats[$i % count($subcats)], 'catname' => $name, 'is_active' => 'online',
                'catdescription' => 'Dummy child subcategory.', 'image1' => $file, 'slug' => $slug, 'ranking' => 100 + $i,
            ]);
        }
        return $ids;
    }

    /** A picture for every real subcategory that has none (or whose file is missing). The rows are kept; cleanup only clears the picture. */
    private function subcategoryPictures()
    {
        $n = 0;
        foreach (DB::table('subcategories')->orderBy('id')->get(['id', 'catname', 'slug', 'image1']) as $i => $sub) {
            if (!empty($sub->image1) && is_file(public_path('upload/subcategory/' . $sub->image1))) {
                continue;
            }
            $name = 'demo-' . (Str::slug($sub->slug ?: $sub->catname) ?: 'subcategory') . '-' . $sub->id . '.png';
            $file = $this->picture('upload/subcategory', $name, 600, 400, html_entity_decode($sub->catname), 'SUBCATEGORY', $i);
            DB::table('subcategories')->where('id', $sub->id)->update(['image1' => $file]);
            $n++;
        }
        return $n;
    }

    /** List of picture files drawn for real products, so cleanup can delete exactly those. */
    public const PRODUCT_PICTURES_LIST = 'upload/product/thumbnail/.demo-pictures.json';

    /**
     * A picture for every real product whose picture files are missing on this computer
     * (they are usually only on the live server). The file is drawn under the name the
     * product already points to, so the product rows are not changed.
     */
    public function productPictures()
    {
        $folder = 'upload/product/thumbnail';
        $listFile = public_path(self::PRODUCT_PICTURES_LIST);
        $drawn = is_file($listFile) ? (array) json_decode(file_get_contents($listFile), true) : [];
        $n = 0;
        foreach (\App\Models\Product::orderBy('id')->get() as $i => $product) {
            if ($product->imageUrl()) {
                continue;
            }
            $names = array_filter(array_map('trim', array_merge([(string) $product->thumbnail, (string) $product->image1], explode(',', (string) $product->bulk_image))));
            $name = collect($names)->first(function ($file) {
                return !preg_match('#^https?://#i', $file) && strpos($file, '/') === false && strpos($file, '\\') === false;
            });
            if (!$name) { // no picture name at all: give it a demo one (cleanup clears it again)
                $name = 'demo-product-' . $product->id . '.png';
                DB::table('products')->where('id', $product->id)->update(['thumbnail' => $name]);
            }
            $this->picture($folder, $name, 600, 600, html_entity_decode($product->name), 'PRODUCT', $i);
            $drawn[] = $name;
            $n++;
        }
        File::put($listFile, json_encode(array_values(array_unique($drawn))));
        return $n;
    }

    private function products(array $brandIds, array $childIds)
    {
        $subcats = DB::table('subcategories')->where('is_active', 'online')->orderBy('id')->limit(12)->get(['id', 'catid']);
        $items = [
            ['Executive Steel Water Bottle', 'Double wall | 500 ml | Laser engraving', 45],
            ['Premium Leather Notebook A5', 'PU leather | 160 pages | Debossing', 38],
            ['Wireless Charging Desk Pad', '15W fast charge | Vegan leather', 120],
            ['Bamboo Desk Organiser Set', 'Eco bamboo | 4 compartments', 65],
            ['Metal Ball Pen Gift Box', 'Brass body | Blue ink | Gift box', 25],
            ['Insulated Coffee Tumbler', '350 ml | Leak proof lid', 42],
            ['Anti-theft Laptop Backpack', '15.6 inch | USB port | Water resistant', 185],
            ['Power Bank 10000 mAh', 'Type-C | Slim aluminium body', 95],
            ['Ceramic Mug with Spoon', '330 ml | Matte finish', 22],
            ['Corporate Welcome Hamper', 'Bottle, notebook, pen and box', 240],
            ['Bluetooth Speaker Mini', '5W | 8 hour battery', 110],
            ['Leather Card Holder', 'RFID safe | 6 card slots', 35],
            ['Sports Duffel Bag', '35 L | Shoe pocket', 150],
            ['Glass Tea Infuser Bottle', '450 ml | Bamboo lid', 55],
            ['Smart LED Temperature Bottle', 'Touch display | 500 ml', 70],
            ['Desk Plant in Ceramic Pot', 'Succulent | Branded pot', 48],
            ['Travel Tech Organiser Pouch', 'Cables, chargers and drives', 60],
            ['Engraved Wooden Pen Stand', 'Walnut wood | Name engraving', 40],
            ['Recycled Cotton Tote Bag', '140 gsm | Screen print', 18],
            ['Umbrella Auto Open 23 inch', 'Windproof | Wooden handle', 75],
            ['Wireless Earbuds Case Print', 'Bluetooth 5.3 | 24 h case', 160],
            ['Executive Diary and Pen Set', 'A5 diary | Metal pen | Box', 85],
            ['Vacuum Flask 1 Litre', 'Stainless steel | 24 h hot', 90],
            ['Branded Cap Cotton Twill', 'Adjustable | Embroidery', 28],
        ];
        $ids = [];
        foreach ($items as $i => [$name, $sub, $price]) {
            $slug = Str::slug('demo ' . $name);
            // Admin lists read thumbnails from upload/product/thumbnail/, the site also looks in upload/product/
            $main = $this->picture('upload/product/thumbnail', $slug . '.png', 800, 800, $name, 'PRODUCT', $i);
            File::copy(public_path('upload/product/thumbnail/' . $main), public_path('upload/product/' . $main));
            $alt = $this->picture('upload/product', $slug . '-2.png', 800, 800, $name, 'VIEW 2', $i + 4);
            $sc = $subcats->count() ? $subcats[$i % $subcats->count()] : null;
            $moq = [25, 50, 100][$i % 3];
            $ids[] = $id = DB::table('products')->insertGetId([
                'name' => $name, 'subheading' => $sub, 'modelno' => 'DEMO-' . str_pad($i + 1, 3, '0', STR_PAD_LEFT),
                'sku' => 'DEMO-SKU-' . ($i + 1), 'brand' => (string) ($brandIds[$i % max(1, count($brandIds))] ?? ''),
                'category' => $sc ? (string) $sc->catid : null, 'subcategory' => $sc ? (string) $sc->id : null,
                'childsubcategory' => $childIds ? (string) $childIds[$i % count($childIds)] : null,
                'shortdescription' => '<p>' . e($sub) . '. Dummy product for testing.</p>',
                'description' => '<p>This is dummy text for ' . e($name) . '. Available with your company logo.</p>',
                'specification' => '<ul><li>Material: mixed</li><li>Branding: logo print</li></ul>',
                'price' => (string) $price, 'base_price' => number_format($price * 0.7, 2, '.', ''),
                'sprice' => $i % 4 === 0 ? (string) round($price * 0.9) : null,
                'quantity' => '500', 'stock' => '500', 'low_stock' => '20', 'weight' => '0.5', 'ranking' => (string) (100 + $i),
                'is_active' => 'online', 'newarrival' => $i % 3 === 0 ? 'online' : null, 'featured' => $i % 4 === 1 ? 'online' : null,
                'sale' => $i % 4 === 0 ? 'online' : null, 'most_selling' => $i % 5 === 2 ? 'online' : null,
                'thumbnail' => $main, 'image1' => $main, 'image2' => $alt,
                'slug' => $slug, 'colors' => json_encode(['#111214', '#c78113', '#244d40']),
                'min_order_quantity' => (string) $moq, 'estimated_delivery_time' => '7-10 working days',
                'country_origin' => 'China', 'tier_pricing_enabled' => 'yes', 'reviews_enabled' => 'yes',
                'metatitle' => $name, 'metadesc' => $sub, 'created_at' => now()->subDays(30 - $i), 'updated_at' => now(),
            ]);
            foreach ([[$moq, 99, 1.0], [100, 499, 0.9], [500, 999, 0.8], [1000, null, 0.72]] as $s => [$min, $max, $factor]) {
                if ($max !== null && $max < $min) {
                    continue;
                }
                DB::table('product_tier_prices')->insert([
                    'product_id' => $id, 'min_qty' => $min, 'max_qty' => $max, 'price' => round($price * $factor, 2),
                    'sort_order' => $s + 1, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        return $ids;
    }

    private function coupons()
    {
        $rows = [
            ['DEMO10', 'per', '10', '200', 'none', '0'], ['DEMO50AED', 'fixed', '50', '50', 'none', '0'],
            ['DEMOSHIP', 'fixed', '0', '0', 'none', '1'], ['DEMO15CAT', 'per', '15', '300', 'category', '0'],
            ['DEMO25BIG', 'per', '25', '1000', 'none', '0'],
        ];
        foreach ($rows as $i => [$code, $type, $amount, $max, $based, $free]) {
            DB::table('coupons')->insert([
                'coupon_code' => $code, 'coupon_type' => $type, 'coupon_amount' => $amount, 'coupon_max_amount' => $max,
                'limits' => (string) (10 * ($i + 1)), 'expiry_date' => now()->addMonths($i + 1)->format('Y-m-d'),
                'coupon_based' => $based, 'free_delivery' => $free, 'is_active' => 'online', 'slug' => Str::slug($code),
            ]);
        }
    }

    private function sliders()
    {
        foreach (['Demo Corporate Gifting Made Easy', 'Demo New Year Hampers', 'Demo Eco Friendly Range'] as $i => $name) {
            $slug = Str::slug($name);
            $desk = $this->picture('upload/slider', $slug . '.png', 1600, 500, str_replace('Demo ', '', $name), 'SLIDER', $i + 1);
            $mob = $this->picture('upload/slider', $slug . '-mobile.png', 600, 700, str_replace('Demo ', '', $name), 'SLIDER', $i + 1);
            DB::table('sliders')->insert([
                'slidername' => $name, 'sliderimage' => $desk, 'mob_image' => $mob, 'pagelink' => url('/'), 'ranking' => (string) ($i + 1), 'slug' => $slug,
            ]);
        }
    }

    private function reviews(array $productIds)
    {
        $names = ['Aisha K.', 'Rahul M.', 'Fatima S.', 'Omar H.', 'Priya N.', 'John D.'];
        $texts = ['Great quality, our team loved it.', 'Logo print was sharp and delivery on time.', 'Good value for bulk orders.',
            'Packaging looked premium.', 'Will order again for Eid gifting.', 'Sample matched the final product.'];
        for ($i = 0; $i < 12; $i++) {
            DB::table('reviews')->insert([
                'name' => $names[$i % 6], 'email' => 'reviewer' . ($i + 1) . '@demo.example.test',
                'review' => $texts[$i % 6], 'product' => (string) $productIds[$i % count($productIds)],
            ]);
        }
    }

    private function customersAndEnquiries(array $productIds)
    {
        $people = [['Aisha', 'Khan', 'Gulf Tech LLC', 'Dubai'], ['Rahul', 'Mehta', 'Bright Finance', 'Abu Dhabi'], ['Fatima', 'Saeed', 'Oasis Hotels', 'Sharjah'],
            ['Omar', 'Hassan', 'Desert Motors', 'Dubai'], ['Priya', 'Nair', 'Nova Pharma', 'Ajman'], ['John', 'Doe', 'Atlas Logistics', 'Dubai'],
            ['Sara', 'Ali', 'Blue Wave Media', 'Abu Dhabi'], ['Vikram', 'Rao', 'Peak Consulting', 'Dubai'], ['Noor', 'Ahmed', 'Green Build', 'Sharjah'],
            ['Daniel', 'Smith', 'Harbor Shipping', 'Dubai']];
        foreach ($people as $i => [$first, $last, $company, $city]) {
            DB::table('storeusers')->insert([
                'fname' => $first, 'lname' => $last, 'company' => $company, 'city' => $city, 'country' => 'United Arab Emirates',
                'email' => strtolower($first . '.' . $last) . '@demo.example.test', 'mobile' => '05' . str_pad((string) (10000000 + $i * 1111), 8, '0'),
                'password' => Hash::make(Str::random(24)), 'register' => 'yes', 'couponcount' => 0,
                'created_at' => now()->subDays(20 - $i), 'updated_at' => now(),
            ]);
        }
        for ($i = 0; $i < 8; $i++) {
            [$first, $last] = $people[$i];
            DB::table('b2enquiries')->insert([
                'name' => "$first $last", 'email' => strtolower($first . '.' . $last) . '@demo.example.test',
                'phone' => '05' . (20000000 + $i * 37), 'quantity' => (string) ([100, 250, 500, 1000][$i % 4]),
                'product' => (string) $productIds[$i % count($productIds)],
            ]);
        }
    }

    /** Draws a simple placeholder picture into public/$folder and returns its file name. */
    private function picture($folder, $name, $w, $h, $title, $tag, $colorIndex)
    {
        File::ensureDirectoryExists(public_path($folder));
        [$r, $g, $b] = self::PALETTE[$colorIndex % count(self::PALETTE)];
        $img = imagecreatetruecolor($w, $h);
        for ($y = 0; $y < $h; $y++) { // vertical gradient
            $f = $y / max(1, $h - 1);
            $c = imagecolorallocate($img, (int) ($r + (245 - $r) * $f * 0.35), (int) ($g + (235 - $g) * $f * 0.35), (int) ($b + (220 - $b) * $f * 0.35));
            imageline($img, 0, $y, $w, $y, $c);
        }
        $white = imagecolorallocate($img, 255, 255, 255);
        $gold = imagecolorallocate($img, 214, 179, 122);
        $box = (int) (min($w, $h) * 0.32); // gift box shape
        $cx = (int) ($w / 2); $cy = (int) ($h * 0.42);
        imagefilledrectangle($img, $cx - $box, $cy - (int) ($box * 0.7), $cx + $box, $cy + (int) ($box * 0.7), imagecolorallocatealpha($img, 255, 255, 255, 100));
        imagefilledrectangle($img, $cx - 6, $cy - (int) ($box * 0.7), $cx + 6, $cy + (int) ($box * 0.7), $gold);
        imagefilledrectangle($img, $cx - $box, $cy - 6, $cx + $box, $cy + 6, $gold);
        $font = 5;
        $lines = explode("\n", wordwrap($title, (int) floor(($w - 40) / imagefontwidth($font)), "\n", true));
        $y = (int) ($h * 0.78) - (count($lines) - 1) * 9;
        foreach ($lines as $line) {
            imagestring($img, $font, (int) (($w - strlen($line) * imagefontwidth($font)) / 2), $y, $line, $white);
            $y += 18;
        }
        imagestring($img, 3, 16, 14, 'DEMO ' . $tag, $gold);
        $path = public_path($folder . '/' . $name);
        switch (strtolower(pathinfo($name, PATHINFO_EXTENSION))) { // match the file name the row expects
            case 'jpg': case 'jpeg': imagejpeg($img, $path, 88); break;
            case 'webp': imagewebp($img, $path, 88); break;
            default: imagepng($img, $path);
        }
        imagedestroy($img);

        return $name;
    }
}
