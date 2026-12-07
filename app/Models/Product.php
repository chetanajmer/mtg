<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

   protected $fillable = ['id','name','subheading','modelno','suppliercode','sku','brand','parentcategory','category','subcategory' ,'childsubcategory','shortdescription' ,'description' ,'specification' ,'price' ,'sprice' ,'quantity' ,'stock' ,'low_stock' ,'weight' ,'ranking' ,'is_active' ,'newarrival' ,'sale' ,'most_selling' ,'video' ,'pdf' ,'thumbnail' ,'thumbnail2' ,'image1' ,'image2' ,'image3', 'image4' ,'image5' ,'image6' ,'image7' ,'image8' ,'bulk_image' ,'metatitle','metakey' ,'metadesc' ,'title' ,'og_type' ,'og_url' ,'twitter_card' ,'twitter_url' ,'tax' ,'slug','choice_options' ,'colors' ,'variations' ,'support_heading1' ,'support_pdf1' ,'support_heading2' ,'support_pdf2' ,'support_heading3' ,'support_pdf3' ,'filters' ,'product_availability' ,'country_origin' ,'unit_size' ,'no_of_pack' ,'packaging_length' ,'packaging_width' ,'packaging_height' ,'packaging_weight' ,'packaging_cbm' ,'min_order_quantity' ,'estimated_delivery_time' ,'services' ,'master_product' ,'variant_name','product_warranty' ,'date_sale_price_start' ,'date_sale_price_ends' ,'installation_title' ,'installation_opt_title' ,'installation_opt_price' ,'related_product','refurbished_product','catlogue_no','rating','review_count','reviews_enabled','specifications','moq_unit','tier_pricing_enabled','branding_options','occasion_tags','preferences','ai_tags','base_price','exhibition_events'
    ];


    

        public $timestamps=false;

    /**
     * The words to search for in what was typed. Plurals become singular, so "bottles" also finds
     * products that only say "bottle" (the LIKE match still finds "bottles" from "bottle").
     */
    public static function searchWords($text)
    {
        $words = array_filter(explode(' ', trim(preg_replace('/\s+/u', ' ', mb_substr((string) $text, 0, 100)))));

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

    /**
     * Products with every word (or any word) in the name, code or tags, and with $withDescription
     * also in the short description. The description often names other things ("a side pocket for
     * your water bottle" on a backpack), so searches use it only when nothing else matches.
     */
    public function scopeMatchingWords($query, array $words, $withDescription, $everyWord = true)
    {
        $columns = ['name', 'modelno', 'ai_tags', 'occasion_tags', 'preferences'];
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

        $tier = $this->tier_pricing_enabled !== 'yes' ? null : \DB::table('product_tier_prices')
            ->where('product_id', $this->id)
            ->where('price', '>', 0) // a tier without a real price never applies
            ->where('min_qty', '<=', $quantity)
            ->where(function ($query) use ($quantity) {
                $query->whereNull('max_qty')->orWhere('max_qty', '>=', $quantity);
            })
            ->orderByDesc('min_qty')
            ->first();

        if ($tier) {
            return (float) $tier->price;
        }

        return $this->displayPrice();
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
     * Smallest quantity a customer may order (at least 1).
     */
    public function minOrderQuantity()
    {
        return max(1, (int) $this->min_order_quantity);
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

        $names = \Illuminate\Support\Facades\DB::table('colors')->pluck('name', 'code')
            ->mapWithKeys(function ($name, $code) { return [strtolower($code) => $name]; });

        $list = [];
        foreach ($codes as $code) {
            $list[strtolower($code)] = $names[strtolower($code)] ?? strtoupper($code);
        }

        return $list;
    }

}
