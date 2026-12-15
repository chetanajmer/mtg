<?php

namespace App\Services;

use App\Models\Branding_option;
use App\Models\Category;
use App\Models\Color;
use App\Models\FilterSetting;
use Illuminate\Http\Request;

/**
 * Filters for the search results, built from the products the search found:
 * category, price (the admin's price ranges), brand (Branding Options) and colour.
 */
class SearchFilters
{
    /**
     * @param \Illuminate\Support\Collection $all every product the search found, in order
     * @return array filters (key => [label, options value => [name, count], multiple]), chosen (key => values), listed (the products that pass)
     */
    public function apply(Request $request, $all)
    {
        $bands = [];
        foreach (FilterSetting::where('filter_key', 'price')->value('options') ?: [] as $band) {
            $bands[FilterSetting::bandKey($band)] = $band;
        }

        $filters = [
            'category' => ['Category', $this->options($all, function ($product) { return [(string) $product->category]; }, Category::whereIn('id', $all->pluck('category')->filter()->unique())->pluck('catname', 'id')->all()), true],
            'price' => ['Price', $this->options($all, function ($product) use ($bands) { return array_keys(array_filter($bands, function ($band) use ($product) { return $this->inBand($product, $band); })); }, array_map(function ($band) { return $band['label']; }, $bands)), false],
            'brand' => ['Brand', $this->options($all, function ($product) { return $this->brands($product); }, $this->brandNames()), true],
            'color' => ['Colour', $this->options($all, function ($product) { return $this->colors($product); }, $this->colorNames($all)), true],
        ];

        $chosen = [];
        foreach ($filters as $key => [$label, $options, $multiple]) {
            $values = array_map('strval', (array) $request->query($key, []));
            $chosen[$key] = array_values(array_filter($values, function ($value) use ($options) {
                return isset($options[$value]);
            }));
            if (!$multiple) {
                $chosen[$key] = array_slice($chosen[$key], 0, 1);
            }
        }

        $listed = $all->filter(function ($product) use ($chosen, $bands) {
            return (!$chosen['category'] || in_array((string) $product->category, $chosen['category'], true))
                && (!$chosen['price'] || $this->inBand($product, $bands[$chosen['price'][0]]))
                && (!$chosen['brand'] || array_intersect($this->brands($product), $chosen['brand']))
                && (!$chosen['color'] || array_intersect($this->colors($product), $chosen['color']));
        })->values();

        return compact('filters', 'chosen', 'listed');
    }

    /**
     * The options these products offer, by name, with how many products have each.
     * @param callable $valuesOf a product's values for this filter
     * @param array $names value => name; values without a name are left out
     */
    private function options($products, callable $valuesOf, array $names)
    {
        $counts = [];
        foreach ($products as $product) {
            foreach (array_unique($valuesOf($product)) as $value) {
                if (isset($names[$value])) {
                    $counts[$value] = ($counts[$value] ?? 0) + 1;
                }
            }
        }
        $options = [];
        foreach ($names as $value => $name) {
            if (isset($counts[$value])) {
                $options[(string) $value] = [$name, $counts[$value]];
            }
        }

        return $options;
    }

    // The price the customer sees at the minimum order, inside the band (from inclusive, to exclusive)
    private function inBand($product, $band)
    {
        $price = (float) $product->priceForQuantity($product->minOrderQuantity());

        return $price > 0 && $price >= $band['from'] && ($band['to'] === null || $price < $band['to']);
    }

    /** Brand names (the admin's Branding Options), name => name. */
    private function brandNames()
    {
        if ($this->brandNames === null) {
            $this->brandNames = Branding_option::orderBy('name')->pluck('name')->map(function ($name) { return trim((string) $name); })
                ->filter()->unique()->mapWithKeys(function ($name) { return [$name => $name]; })->all();
        }

        return $this->brandNames;
    }

    // A product's brands, spelled as in the Branding Options list (the product may store them in another case)
    private function brands($product)
    {
        $byLower = [];
        foreach ($this->brandNames() as $name) {
            $byLower[mb_strtolower($name)] = $name;
        }

        return array_values(array_filter(array_map(function ($name) use ($byLower) { return $byLower[mb_strtolower(trim($name))] ?? null; }, $product->brandingOptionList())));
    }

    private $brandNames = null;

    private function colors($product)
    {
        $colors = json_decode((string) $product->colors, true);

        return array_values(array_filter(is_array($colors) ? $colors : [], function ($color) {
            return is_string($color) && preg_match('/^#[0-9a-f]{3,8}$/i', $color);
        }));
    }

    // Colour codes found on these products, named from the admin's colour list (or shown as the code), by name
    private function colorNames($products)
    {
        $known = Color::pluck('name', 'code')->mapWithKeys(function ($name, $code) {
            return [strtolower($code) => $name];
        });
        $names = [];
        foreach ($products as $product) {
            foreach ($this->colors($product) as $code) {
                $names[$code] = $known[strtolower($code)] ?? $code;
            }
        }
        asort($names);

        return $names;
    }
}
