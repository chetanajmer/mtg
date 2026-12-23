<?php

namespace App\Services;

use App\Models\Product;

/**
 * Builds the Budget Planner's bundles from real products. Prices always come
 * from Product::priceForQuantity(), so a bundle costs what the cart will charge.
 */
class GiftPlanner
{
    /**
     * @param int $people how many people get a gift; a product is ordered for this many, or its minimum order if larger
     * @param float $perPerson the most a bundle or a single gift may cost per person, in AED
     * @param callable|null $chooser ($shortlist, $tierLimits, $round, $retry) may return the AI's choice of bundles.
     *               Anything it returns is checked here; if it fails, the chooser is asked once more with $retry true,
     *               and a second failure keeps the standard bundles.
     * @return array bundles, products (single gifts), plus broadened (nothing tagged for the occasion), unmatchedPreferences
     *               (labels no product matched), aiWritten, and plan (the accepted choice, or null)
     */
    public function recommend($occasionKey, $people, $perPerson, array $preferenceKeys = [], $round = 0, $customOccasion = null, $chooser = null)
    {
        $occasion = config('gift_planner.occasions')[$occasionKey];
        if ($occasionKey === 'other' && $customOccasion) {
            $occasion['tags'] = [$customOccasion];
        }
        $people = max(1, (int) $people);
        $preferences = array_intersect_key(config('gift_planner.preferences'), array_flip($preferenceKeys));

        $all = $this->candidates($occasion, $people, $perPerson, $preferences);

        // Gifts tagged for this occasion when any fit; popular corporate gifts only when none do
        $exact = array_values(array_filter($all, function ($candidate) { return $candidate['exact']; }));
        $broadened = !empty($occasion['tags']) && $all && !$exact;
        if ($exact) {
            $all = $exact;
        }

        $unmatched = [];
        foreach ($preferences as $key => $preference) {
            $found = false;
            foreach ($all as $candidate) {
                $found = $found || in_array($key, $candidate['matched'], true);
            }
            if (!$found) {
                $unmatched[] = $preference['label'];
            }
        }
        // With preferences chosen, only gifts that match at least one of them (all gifts only when none match)
        $matching = array_values(array_filter($all, function ($candidate) { return (bool) $candidate['matched']; }));
        $before = count($all);
        if ($matching) {
            $all = $matching;
        }

        // Bundles are built from the gifts priced best for this budget (near a third of it, as a bundle has 2 to 4),
        // not the cheapest: many cheap gifts would otherwise fill the shortlist and keep every bundle far below budget
        $target = $perPerson / 3;
        $ranked = $all;
        usort($ranked, function ($a, $b) use ($target) {
            return $b['score'] <=> $a['score'] ?: abs($a['cost'] - $target) <=> abs($b['cost'] - $target);
        });
        $candidates = array_slice($ranked, 0, config('gift_planner.shortlist_size'));
        $images = config('gift_planner.bundle_images.' . $occasionKey, []);
        $bundles = $this->bundles($candidates, $perPerson, $occasion['name'], $images, $round);
        $chosen = null;
        $plan = null;
        if ($chooser && $bundles) {
            $shortlist = $this->shortlist($candidates);
            $limits = $this->tierLimits($perPerson, $bundles);
            $plan = $chooser($shortlist, $limits, $round, false);
            $chosen = $plan ? $this->bundlesFromPlan($plan, $candidates, $limits, $images) : null;
            // A choice that no longer fits (a saved one, after product or price changes): the chooser may ask once more
            if (!$chosen && $plan) {
                $plan = $chooser($shortlist, $limits, $round, true);
                $chosen = $plan ? $this->bundlesFromPlan($plan, $candidates, $limits, $images) : null;
            }
            $bundles = $chosen ?: $bundles;
        }

        return [
            'bundles' => $bundles,
            'products' => $this->products($all, $preferences),
            'broadened' => $broadened,
            'unmatchedPreferences' => $unmatched,
            'aiWritten' => (bool) $chosen,
            'plan' => $chosen ? $plan : null, // the accepted choice, for saving
            'noBundleReason' => $bundles ? null : $this->noBundleReason($candidates, $perPerson, $preferences && $matching && count($matching) < $before ? array_column($preferences, 'label') : [], $occasion, $people),
        ];
    }

    /**
     * Why no bundle fits, so the page can say what to change:
     * no gift within the budget (with the cheapest one's price, if there is one at any price),
     * or the dearest set of gifts still below the least a bundle should cost
     * (with the budget at which one would fit, and the preferences that narrowed the gifts).
     */
    private function noBundleReason($candidates, $perPerson, array $narrowedBy, $occasion, $people)
    {
        if (!$candidates) {
            // At a budget of the cheapest gift's price, that gift alone is a bundle
            $costs = array_column($this->candidates($occasion, $people, INF, []), 'cost');
            return ['reason' => 'no_gifts', 'cheapestPerPerson' => $costs ? ceil(min($costs)) : null];
        }
        $best = 0;
        foreach ($this->combinations($candidates, max(array_column(config('gift_planner.tiers'), 'items'))) as $set) {
            if ($set['total'] <= $perPerson) {
                $best = max($best, $set['total']);
            }
        }
        return [
            'reason' => 'below_budget',
            'bestPerPerson' => round($best, 2),
            'leastPerPerson' => round($perPerson * config('gift_planner.bundle_min_share'), 2),
            // At this budget per person the dearest set reaches the least a bundle should cost
            'budgetThatFits' => floor($best / config('gift_planner.bundle_min_share')),
            'narrowedBy' => $narrowedBy,
        ];
    }

    /**
     * How many of a product to order for this many people: never below its MOQ.
     */
    public function quantityFor(Product $product, $people)
    {
        return max((int) $people, $product->minOrderQuantity());
    }

    private function tags($value)
    {
        $tags = array_map('trim', explode(',', str_replace(['[', ']', '"'], '', (string) $value)));
        return array_values(array_filter(array_map('mb_strtolower', $tags), 'strlen'));
    }

    private function candidates($occasion, $people, $maxBudget, $preferences)
    {
        $wanted = array_map('mb_strtolower', $occasion['tags']);
        $general = strtolower(config('gift_planner.general_tag'));
        $list = [];

        $products = Product::where('is_active', 'online')->whereNotNull('occasion_tags')->where('occasion_tags', '!=', '')->orderBy('id')->get();
        foreach ($products as $product) {
            $tags = $this->tags($product->occasion_tags);
            $exact = $this->matchesOccasion($wanted, $tags);
            if ($wanted && !$exact && !in_array($general, $tags, true)) {
                continue;
            }
            $quantity = $this->quantityFor($product, $people);
            $price = $product->priceForQuantity($quantity);
            // What it costs per person: a minimum order above the number of people is still paid in full
            $cost = $price * $quantity / $people;
            if ($price <= 0 || $cost > $maxBudget) {
                continue;
            }

            $matched = $this->matchedPreferences($product, $preferences);
            $key = strtolower(trim($product->name));
            $score = ($exact ? 2 : 0) + 3 * count($matched);
            if (isset($list[$key]) && $list[$key]['score'] >= $score) {
                continue; // the same product listed twice
            }
            $list[$key] = compact('product', 'quantity', 'price', 'cost', 'matched', 'exact', 'score');
        }

        usort($list, function ($a, $b) {
            return $b['score'] <=> $a['score'] ?: $a['cost'] <=> $b['cost'];
        });
        return $list;
    }

    /**
     * Same tag, or one inside the other, so "national day gifts" finds "National Day".
     */
    private function matchesOccasion($wanted, $tags)
    {
        foreach ($wanted as $occasion) {
            foreach ($tags as $tag) {
                if ($occasion === $tag) {
                    return true;
                }
                if (mb_strlen($occasion) >= 4 && mb_strlen($tag) >= 4 && (mb_strpos($tag, $occasion) !== false || mb_strpos($occasion, $tag) !== false)) {
                    return true;
                }
            }
        }
        return false;
    }

    private function matchedPreferences(Product $product, $preferences)
    {
        $tags = $this->tags($product->preferences);
        $text = strtolower($product->name . ' ' . $product->ai_tags);
        $matched = [];
        foreach ($preferences as $key => $preference) {
            $hit = (bool) array_intersect(array_map('strtolower', $preference['tags'] ?? []), $tags);
            foreach ($preference['keywords'] ?? [] as $keyword) {
                $hit = $hit || strpos($text, $keyword) !== false;
            }
            if (!empty($preference['branding'])) {
                $hit = $hit || (bool) $this->tags($product->branding_options);
            }
            if ($hit) {
                $matched[] = $key;
            }
        }
        return $matched;
    }

    private function bundles($candidates, $maxBudget, $occasionName, $images, $round)
    {
        $tiers = config('gift_planner.tiers');
        $sets = $this->combinations($candidates, max(array_column($tiers, 'items')));
        $floor = $maxBudget * config('gift_planner.bundle_min_share');

        // Each round ("View More Options") leaves out the bundles of the rounds before it
        $used = [];
        $picked = [];
        for ($r = 0; $r <= $round; $r++) {
            $picked = [];
            foreach ($tiers as $i => $tier) {
                $best = null;
                $target = $maxBudget * $tier['share'];
                // Within the tier's own band first (Premium 85-100% of the budget, ...), down to the floor only if none fits
                foreach ([$this->tierFloor($i, $maxBudget), $floor] as $lowest) {
                    $bestValue = -INF;
                    foreach ($sets as $id => $set) {
                        if ($set['total'] > $target || $set['total'] < $lowest || count($set['items']) > $tier['items'] || isset($picked[$id]) || isset($used[$id])) {
                            continue;
                        }
                        $value = 10 * $set['total'] / $target + $set['score'] - $set['repeats'];
                        if ($value > $bestValue) {
                            $best = $id;
                            $bestValue = $value;
                        }
                    }
                    if ($best !== null) {
                        break;
                    }
                }
                if ($best !== null) {
                    $picked[$best] = $sets[$best];
                }
            }
            $used += $picked;
        }

        // Cheapest first; the labels follow the prices, not the order they were picked
        usort($picked, function ($a, $b) {
            return $a['total'] <=> $b['total'];
        });
        $labels = count($picked) === 1 ? [$tiers[1]] : $tiers;

        $bundles = [];
        foreach ($picked as $i => $set) {
            $tier = $labels[$i];
            $bundles[] = $this->formatBundle($set['items'], $set['total'], $tier, $occasionName . ' ' . $tier['suffix'], $tier['description'], $images);
        }
        return $bundles;
    }

    private function formatBundle($items, $total, $tier, $name, $description, $images)
    {
        return [
            'badge' => $tier['badge'],
            'label' => $tier['label'],
            'name' => $name,
            'description' => $description,
            'featured' => $tier['badge'] === 'popular',
            'image' => isset($images[$tier['badge']]) ? asset('web_frontend/assets/images/planner/' . $images[$tier['badge']]) : null,
            'price' => round($total, 2),
            'total' => round(array_sum(array_map(function ($candidate) { return $candidate['price'] * $candidate['quantity']; }, $items)), 2),
            'items' => array_map(function ($candidate) {
                return $this->formatItem($candidate);
            }, $items),
        ];
    }

    private function formatItem($candidate)
    {
        $product = $candidate['product'];
        return [
            'id' => $product->id,
            'name' => $product->name,
            'price' => round($candidate['price'], 2), // per piece
            'cost' => round($candidate['cost'], 2), // per person
            'quantity' => $candidate['quantity'],
            'total' => round($candidate['price'] * $candidate['quantity'], 2),
            'moq' => $product->minOrderQuantity(),
            'image' => resized_image_url($product->imageUrl(), 400),
            'url' => route('web.product', $product->slug),
        ];
    }

    /**
     * Single gifts within the budget: those matching more preferences first, then the ones closest to the budget.
     */
    private function products($candidates, $preferences)
    {
        usort($candidates, function ($a, $b) {
            return count($b['matched']) <=> count($a['matched']) ?: $b['cost'] <=> $a['cost'];
        });
        return array_map(function ($candidate) use ($preferences) {
            $item = $this->formatItem($candidate);
            $item['preferences'] = array_map(function ($key) use ($preferences) { return $preferences[$key]['label']; }, $candidate['matched']);
            return $item;
        }, array_slice($candidates, 0, config('gift_planner.products_limit')));
    }

    /**
     * What the AI may choose from: nothing about customers, only products in this shortlist.
     */
    private function shortlist($candidates)
    {
        return array_map(function ($candidate) {
            return [
                'id' => $candidate['product']->id,
                'name' => $candidate['product']->name,
                'price_per_person' => round($candidate['cost'], 2),
                'suits_occasion' => $candidate['exact'],
                'matches_preferences' => $candidate['matched'],
            ];
        }, $candidates);
    }

    /**
     * Lowest price per person of a tier's own band: where the tier below it ends (the floor for the first tier).
     */
    private function tierFloor($index, $maxBudget)
    {
        $tiers = config('gift_planner.tiers');
        $share = $index > 0 ? $tiers[$index - 1]['share'] : config('gift_planner.bundle_min_share');
        return $maxBudget * $share;
    }

    /**
     * One limit per standard bundle, for the AI: the tier's own band, lowered only where the standard bundle
     * itself had to go below it (the products allow nothing better), so the AI never does worse than the standard.
     */
    private function tierLimits($maxBudget, array $bundles)
    {
        $tiers = config('gift_planner.tiers');
        return array_map(function ($bundle) use ($tiers, $maxBudget) {
            $index = array_search($bundle['badge'], array_column($tiers, 'badge'), true);
            $tier = $tiers[$index];
            return [
                'tier' => $tier['label'],
                'min_total_per_person' => round(min($this->tierFloor($index, $maxBudget), $bundle['price']), 2),
                'max_total_per_person' => round($maxBudget * $tier['share'], 2),
                'max_items' => $tier['items'],
            ];
        }, $bundles);
    }

    /**
     * Turns the AI's choice into bundles, or returns null if any part breaks the rules:
     * only shortlisted products, no repeats, and each bundle within its tier's budget and size.
     * Labels follow the prices, as they do for the standard bundles.
     */
    private function bundlesFromPlan(array $plan, $candidates, array $limits, $images)
    {
        if (count($plan) !== count($limits)) {
            return null;
        }
        $byId = [];
        foreach ($candidates as $candidate) {
            $byId[$candidate['product']->id] = $candidate;
        }

        $sets = [];
        $seen = [];
        foreach ($plan as $row) {
            $ids = array_values(array_unique(array_map('intval', (array) ($row['ids'] ?? []))));
            if (!$ids || array_diff($ids, array_keys($byId))) {
                return null;
            }
            sort($ids);
            $key = implode('-', $ids);
            if (isset($seen[$key])) {
                return null;
            }
            $seen[$key] = true;
            $items = array_map(function ($id) use ($byId) { return $byId[$id]; }, $ids);
            $sets[] = ['items' => $items, 'total' => array_sum(array_column($items, 'cost')), 'name' => $row['name'], 'description' => $row['description']];
        }

        usort($sets, function ($a, $b) {
            return $a['total'] <=> $b['total'];
        });
        $tiers = array_column(config('gift_planner.tiers'), null, 'label');

        $bundles = [];
        foreach ($sets as $i => $set) {
            $limit = $limits[$i];
            $tier = $tiers[$limit['tier']];
            $total = round($set['total'], 2);
            if (count($set['items']) > $limit['max_items'] || $total > $limit['max_total_per_person'] || $total < $limit['min_total_per_person']) {
                return null;
            }
            $bundles[] = $this->formatBundle($set['items'], $set['total'], $tier, $set['name'], $set['description'], $images);
        }
        return $bundles;
    }

    /**
     * Every set of up to $size candidates, keyed by its product ids.
     */
    private function combinations($candidates, $size)
    {
        $sets = [];
        $walk = function ($start, $current) use (&$walk, &$sets, $candidates, $size) {
            for ($i = $start; $i < count($candidates); $i++) {
                $next = array_merge($current, [$candidates[$i]]);
                $categories = array_map(function ($c) { return $c['product']->category; }, $next);
                $ids = array_map(function ($c) { return $c['product']->id; }, $next);
                sort($ids);
                $sets[implode('-', $ids)] = [
                    'items' => $next,
                    'total' => array_sum(array_column($next, 'cost')),
                    'score' => array_sum(array_column($next, 'score')) / count($next),
                    'repeats' => count($next) - count(array_unique($categories)),
                ];
                if (count($next) < $size) {
                    $walk($i + 1, $next);
                }
            }
        };
        $walk(0, []);
        return $sets;
    }
}
