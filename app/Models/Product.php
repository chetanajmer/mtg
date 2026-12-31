<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Product extends Model
{
    use HasFactory;

   /** Customers can't order fewer pieces than this of any product */
   const MIN_QUANTITY = 20;

   protected $fillable = ['id','name','subheading','modelno','suppliercode','sku','brand','parentcategory','category','subcategory' ,'childsubcategory','shortdescription' ,'description' ,'specification' ,'price' ,'sprice' ,'quantity' ,'stock' ,'low_stock' ,'weight' ,'ranking' ,'is_active' ,'newarrival' ,'sale' ,'most_selling' ,'video' ,'pdf' ,'thumbnail' ,'thumbnail2' ,'image1' ,'image2' ,'image3', 'image4' ,'image5' ,'image6' ,'image7' ,'image8' ,'bulk_image' ,'metatitle','metakey' ,'metadesc' ,'title' ,'og_type' ,'og_url' ,'twitter_card' ,'twitter_url' ,'tax' ,'slug','choice_options' ,'colors' ,'variations' ,'support_heading1' ,'support_pdf1' ,'support_heading2' ,'support_pdf2' ,'support_heading3' ,'support_pdf3' ,'filters' ,'product_availability' ,'country_origin' ,'unit_size' ,'no_of_pack' ,'packaging_length' ,'packaging_width' ,'packaging_height' ,'packaging_weight' ,'packaging_cbm' ,'min_order_quantity' ,'estimated_delivery_time' ,'services' ,'master_product' ,'variant_name','product_warranty' ,'date_sale_price_start' ,'date_sale_price_ends' ,'installation_title' ,'installation_opt_title' ,'installation_opt_price' ,'related_product','refurbished_product','catlogue_no','rating','review_count','reviews_enabled','specifications','moq_unit','tier_pricing_enabled','branding_options','materials','new_brands','occasion_tags','preferences','ai_tags','base_price','exhibition_events','discount_percent'
    ];


    

        public $timestamps=false;

    /**
     * The code (modelno) for the next new product: the prefix from the admin's settings (MTG) and the number after
     * the highest one used, so a code is never given twice.
     */
    public static function nextCode()
    {
        $prefix = trim((string) optional(Product_setting::find(1))->startsfrom) ?: 'MTG';
        $highest = (int) optional(Counter::orderByDesc('id')->first())->counterstartsfrom;
        foreach (self::where('modelno', 'like', addcslashes($prefix, '%_\\') . '%')->pluck('modelno') as $code) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '(\d{1,9})$/', trim($code), $match)) {
                $highest = max($highest, (int) $match[1]);
            }
        }

        return $prefix . ($highest + 1);
    }

    /**
     * The words to search for in what was typed. Plurals become singular, so "bottles" also finds
     * products that only say "bottle" (the LIKE match still finds "bottles" from "bottle").
     */
    public static function searchWords($text)
    {
        $words = explode(' ', trim(preg_replace('/\s+/u', ' ', mb_substr((string) $text, 0, 100))));
        // Without the full stop, question mark or quotes around a word (voice search writes "Water bottle.")
        $words = array_filter(array_map(function ($word) { return preg_replace('/^[.,;:!?"\'()]+|[.,;:!?"\'()]+$/u', '', $word); }, $words), 'strlen');

        return array_values(array_map(function ($word) {
            if (mb_strlen($word) <= 3 || !preg_match('/s$/iu', $word) || preg_match('/ss$/iu', $word)) {
                return $word;
            }
            if (preg_match('/ies$/iu', $word)) {
                return mb_substr($word, 0, -3); // accessories -> accessor(y)
            }
            if (preg_match('/(x|ch|sh|ss)es$/iu', $word)) {
                return mb_substr($word, 0, -2); // boxes -> box, glasses -> glass
            }
            return mb_substr($word, 0, -1); // bottles -> bottle
        }, $words));
    }

    /** The search words that name a gift: "show me a blue bottle for my team" -> blue, bottle, team. */
    public static function giftWords(array $words)
    {
        $small = ['a', 'an', 'the', 'i', 'we', 'me', 'my', 'our', 'us', 'you', 'your', 'is', 'are', 'am', 'do', 'have', 'can', 'could', 'would', 'like',
            'some', 'any', 'all', 'of', 'to', 'in', 'on', 'for', 'with', 'and', 'or', 'that', 'this', 'it', 'please', 'show', 'find', 'search', 'give', 'get',
            'want', 'need', 'looking', 'look', 'buy', 'what', 'which', 'where', 'product', 'item', 'hi', 'hello',
            'mujhe', 'mujhko', 'chahiye', 'dikhao', 'dikha', 'do', 'ka', 'ke', 'ki', 'hai', 'liye', 'koi', 'karo', 'aur'];

        return array_values(array_filter($words, function ($word) use ($small) { return !in_array(mb_strtolower($word), $small, true); }));
    }

    /**
     * Products with every word (or any word) in the name, code or tags, and with $withDescription
     * also in the short description. The description often names other things ("a side pocket for
     * your water bottle" on a backpack), so searches use it only when nothing else matches.
     */
    public function scopeMatchingWords($query, array $words, $withDescription, $everyWord = true)
    {
        $columns = ['name', 'modelno', 'ai_tags', 'occasion_tags', 'preferences'];
        if (Schema::hasColumn('products', 'old_modelno')) {
            $columns[] = 'old_modelno'; // the code before all codes became MTG…, as on older orders and quotes
        }
        if ($withDescription) {
            $columns[] = 'shortdescription';
        }

        return $query->where(function ($all) use ($words, $columns, $everyWord) {
            foreach ($words as $word) {
                $like = '%' . addcslashes($word, '%_\\') . '%';
                $match = function ($q) use ($columns, $like) {
                    foreach ($columns as $column) {
                        $q->orWhere($column, 'like', $like);
                    }
                };
                $everyWord ? $all->where($match) : $all->orWhere($match);
            }
        });
    }

    /**
     * Unit price for a given order quantity. When tier pricing is enabled,
     * uses the matching quantity slab (product_tier_prices); otherwise the
     * sale price when it is lower, otherwise the normal price. This matches
     * what the product page shows.
     */
    public function priceForQuantity($quantity)
    {
        $quantity = max(1, (int) $quantity);

        if ($this->tier_pricing_enabled === 'yes') {
            // Tiers are largest min_qty first, so the first one that contains the quantity is the slab
            foreach ($this->tierPriceRows() as $tier) {
                if ($tier->min_qty <= $quantity && ($tier->max_qty === null || $tier->max_qty >= $quantity)) {
                    return (float) $tier->price;
                }
            }
        }

        return $this->priceWithoutTier();
    }

    /**
     * Unit price for a quantity no tier covers, such as fewer pieces than the first tier: the normal price,
     * but never less than the first tier's, so a small order can't be cheaper per piece than a bigger one.
     */
    public function priceWithoutTier()
    {
        $tiers = $this->tier_pricing_enabled === 'yes' ? $this->tierPriceRows() : [];

        return $tiers ? max($this->displayPrice(), (float) end($tiers)->price) : $this->displayPrice();
    }

    /** Tier rows already read in this request, by product id */
    protected static $tierPriceCache = [];

    /** Products read from the database whose tiers are not read yet, by id */
    protected static $tierPricePending = [];

    protected static function booted()
    {
        // Every product read is noted, so its tiers are read together with the others in one query
        // (a page of 25 product cards makes 1 query, not 25). A product read again gets fresh tiers.
        static::retrieved(function ($product) {
            if ($product->id) {
                unset(static::$tierPriceCache[$product->id]);
                static::$tierPricePending[$product->id] = true;
            }
        });
    }

    /**
     * This product's tier rows with a real price, largest min_qty first. Read for every product noted
     * so far in one query, and kept for the rest of the request.
     */
    protected function tierPriceRows()
    {
        if (!array_key_exists($this->id, static::$tierPriceCache)) {
            $ids = array_keys(static::$tierPricePending + [$this->id => true]);
            static::$tierPricePending = [];
            foreach (array_chunk($ids, 500) as $chunk) {
                $rows = \DB::table('product_tier_prices')
                    ->whereIn('product_id', $chunk)
                    ->where('price', '>', 0) // a tier without a real price never applies
                    ->orderByDesc('min_qty')
                    ->get(['product_id', 'min_qty', 'max_qty', 'price'])
                    ->groupBy('product_id');
                foreach ($chunk as $id) {
                    static::$tierPriceCache[$id] = isset($rows[$id]) ? $rows[$id]->all() : [];
                }
            }
        }

        return static::$tierPriceCache[$this->id];
    }

    /**
     * URL of the product's main image, or null when no image file exists.
     * MidOcean products (brand 42) store full image URLs; others store file
     * names under public/upload/product (same rules as the product page).
     */
    public function imageUrl()
    {
        $candidates = array_filter(array_map('trim', array_merge(
            [(string) $this->thumbnail, (string) $this->image1],
            explode(',', (string) $this->bulk_image)
        )));

        foreach ($candidates as $file) {
            if (preg_match('#^https?://#i', $file)) {
                return $file;
            }
            // Path already relative to public/ (e.g. "web_frontend/assets/images/x.jpg")
            if (strpos($file, '/') !== false &&is_file(public_path(ltrim($file, '/')))) {
                return asset(ltrim($file, '/'));
            }
            foreach (['upload/product/thumbnail/', 'upload/product/'] as $folder) {
                if (is_file(public_path($folder . $file))) {
                    return asset($folder . rawurlencode($file));
                }
            }
        }

        return null;
    }

    /**
     * Smallest quantity a customer may order: MIN_QUANTITY, or more when the admin set a higher one on the product.
     */
    public function minOrderQuantity()
    {
        return max(self::MIN_QUANTITY, (int) $this->min_order_quantity);
    }

    /**
     * Discount % the admin set on this product (0 to 100), taken off its line total in the cart
     */
    public function discountPercent()
    {
        return min(100, max(0, (float) ($this->discount_percent ?? 0)));
    }

    /**
     * Price shown to customers when no tier applies: the Base Price, or for
     * products without one, the sale price when lower, else the price field.
     */
    public function displayPrice()
    {
        if (!empty($this->base_price) && $this->base_price > 0) {
            return (float) $this->base_price;
        }

        if (!empty($this->sprice) && $this->sprice > 0 && $this->sprice < $this->price) {
            return (float) $this->sprice;
        }

        return (float) ($this->price ?? 0);
    }

    /**
     * Product Details tab: the supplier's details table inside the description (Product, Packing ...),
     * read into ['groups' => [['title' => 'Packing', 'rows' => [[label, value], ...]], ...], 'text' => the rest of the description as HTML].
     * Without a table: no groups and the whole description as the text.
     */
    public function detailsFromDescription()
    {
        $html = (string) $this->description;
        if (stripos($html, '<table') === false || !class_exists(\DOMDocument::class)) {
            return ['groups' => [], 'text' => $html];
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div id="mtg-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $clean = function ($node) {
            return trim(preg_replace('/\s+/u', ' ', $node->textContent));
        };
        $groups = [];
        $tables = [];
        foreach ($dom->getElementsByTagName('table') as $table) {
            $tables[] = $table;
            foreach ($table->getElementsByTagName('tr') as $tr) {
                $cells = [];
                foreach ($tr->childNodes as $cell) {
                    if (in_array(strtolower($cell->nodeName), ['td', 'th'], true)) {
                        $cells[] = $clean($cell);
                    }
                }
                $cells = array_values(array_filter($cells, 'strlen'));
                if (count($cells) === 1) {
                    $groups[] = ['title' => $cells[0], 'rows' => []];
                } elseif (count($cells) >= 2) {
                    if (!$groups) {
                        $groups[] = ['title' => '', 'rows' => []];
                    }
                    $groups[count($groups) - 1]['rows'][] = [$cells[0], implode(' ', array_slice($cells, 1))];
                }
            }
        }
        $groups = array_values(array_filter($groups, function ($group) { return $group['rows']; }));
        if (!$groups) {
            return ['groups' => [], 'text' => $html];
        }

        // What's left of the description once the tables are taken out
        foreach ($tables as $table) {
            $table->parentNode->removeChild($table);
        }
        $text = '';
        foreach ($dom->getElementById('mtg-root')->childNodes as $child) {
            $text .= $dom->saveHTML($child);
        }
        return ['groups' => $groups, 'text' => trim(strip_tags($text)) === '' ? '' : $text];
    }

    /**
     * The product's printing / branding techniques. Stored either as a JSON list or as "A,B,C".
     */
    public function brandingOptionList()
    {
        $value = (string) $this->branding_options;
        $list = json_decode($value, true);
        if (!is_array($list)) {
            $list = explode(',', $value);
        }

        return array_values(array_unique(array_filter(array_map(function ($option) {
            return is_string($option) ? trim($option) : '';
        }, $list), 'strlen')));
    }

    /**
     * The product's colours as [hex => name]; a colour missing from the Colors list is named by its hex code.
     */
    public function colorList()
    {
        $codes = json_decode((string) $this->colors, true);
        $codes = is_array($codes) ? array_filter($codes, function ($code) {
            return is_string($code) && preg_match('/^#[0-9a-f]{3,8}$/i', $code);
        }) : [];
        if (!$codes) {
            return [];
        }

        $list = [];
        foreach ($codes as $code) {
            $list[strtolower($code)] = self::colorName($code);
        }

        return $list;
    }

    // Common colour names, used for a code that is not in the admin's Colors list
    private const COLOR_NAMES = [
        'Black' => '#000000', 'Charcoal' => '#36454f', 'Dark Grey' => '#555555', 'Grey' => '#9a9a9a', 'Light Grey' => '#d3d3d3',
        'Silver' => '#c0c0c0', 'White' => '#ffffff', 'Off White' => '#f5f1e6', 'Beige' => '#e8d9b5', 'Cream' => '#fffdd0',
        'Natural' => '#d5bda3', 'Brown' => '#6b4226', 'Dark Brown' => '#3e2415', 'Tan' => '#c19a6b', 'Gold' => '#c78113',
        'Mustard' => '#d4a017', 'Yellow' => '#ffd700', 'Orange' => '#f28c28', 'Red' => '#d32f2f', 'Maroon' => '#800000',
        'Burgundy' => '#800020', 'Pink' => '#f06ea9', 'Light Pink' => '#f8c8dc', 'Purple' => '#800080', 'Lavender' => '#b57edc',
        'Navy Blue' => '#1f2a55', 'Blue' => '#1e5bc6', 'Royal Blue' => '#4169e1', 'Sky Blue' => '#87ceeb', 'Light Blue' => '#add8e6',
        'Teal' => '#008080', 'Turquoise' => '#40e0d0', 'Dark Green' => '#1f4d3a', 'Green' => '#2e8b57', 'Olive' => '#6b8e23',
        'Light Green' => '#8dc63f', 'Lime' => '#bfff00', 'Mint' => '#98ff98',
    ];

    /**
     * Name of a colour code: the name in the admin's Colors list (/color), else the nearest common colour name,
     * so customers never see a bare code like #244D40.
     */
    public static function colorName($code)
    {
        static $listed = null;
        if ($listed === null) {
            $listed = [];
            foreach (\Illuminate\Support\Facades\DB::table('colors')->get(['name', 'code']) as $row) {
                if (trim((string) $row->name) !== '' && $row->code) {
                    $listed[strtolower($row->code)] = trim($row->name);
                }
            }
        }
        $code = strtolower(trim((string) $code));
        if (isset($listed[$code])) {
            return $listed[$code];
        }
        if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})([0-9a-f]{2})?$/', $code, $m)) {
            return strtoupper($code);
        }
        if (isset($m[2]) && $m[2] === '00') {
            return 'Transparent';
        }
        $rgb = function ($hex) {
            $hex = ltrim($hex, '#');
            if (strlen($hex) === 3) {
                $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
            }
            return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
        };
        [$r, $g, $b] = $rgb($m[1]);
        $best = null;
        $bestDistance = INF;
        foreach (self::COLOR_NAMES as $name => $hex) {
            [$r2, $g2, $b2] = $rgb($hex);
            // Weighted distance: closer to how the eye judges colours than plain RGB
            $mean = ($r + $r2) / 2;
            $distance = (2 + $mean / 256) * ($r - $r2) ** 2 + 4 * ($g - $g2) ** 2 + (2 + (255 - $mean) / 256) * ($b - $b2) ** 2;
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = $name;
            }
        }

        return $best;
    }


    /** Materials chosen in the admin (names from the category Materials filter). */
    public function materialList()
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->materials)), 'strlen'));
    }

    /** Brands chosen in the admin (names from the New Brand page, /newbrand). */
    public function newBrandList()
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->new_brands)), 'strlen'));
    }
}
