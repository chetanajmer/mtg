<?php

namespace App\Services;

use App\Http\Controllers\Frontend\CartController;
use App\Models\Cartorder;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Staff change an order's customer and delivery details, and its products: add or remove one, change its
 * quantity, unit price or discount %. The order's totals and the customer's quote
 * follow, and the change is written on the order's timeline (staff only).
 */
class OrderEditor
{
    /** The details box, same fields as on the cart (columns of enquiries) */
    const DETAILS = [
        'company' => 'Company Name', 'address' => 'Address', 'country_city' => 'Country / City', 'delivery_emirate' => 'Delivery Emirate',
        'vat_no' => 'VAT no.', 'event_name' => 'Event / Exhibition Name', 'event_date' => 'Event / Exhibition Date',
        'delivery_date' => 'Expected Date of Delivery', 'attn' => 'Attn',
    ];

    /** The order's details: from its quote, else from its product lines (orders without a quote). */
    public static function details(Order $order)
    {
        $enquiry = Enquiry::where('orderid', $order->orderid)->first();
        $first = $order->items->first();
        $details = [];
        foreach (array_keys(self::DETAILS) as $field) {
            $details[$field] = trim((string) ($enquiry->$field ?? ''));
        }
        $details['company'] = $details['company'] ?: trim((string) $order->customer_company);
        $details['address'] = $details['address'] ?: trim((string) ($first->customer_address ?? ''));
        $details['country_city'] = $details['country_city'] ?: trim(implode(', ', array_filter([$first->customer_city ?? null, $first->customer_country ?? null])));

        return $details;
    }

    /** Why the order's products can't be changed any more, or null when they can. */
    public static function lockedReason(Order $order)
    {
        // Same rule as confirming the total at step 1: money already taken was based on the current total
        if ($order->invoices()->exists() || !empty((array) optional($order->state(OrderInvoices::ADVANCE_STEP))->data)
            || !empty((array) optional($order->state(OrderInvoices::BALANCE_STEP))->data)) {
            return 'A payment or invoice is already recorded on this order, so its products and total can\'t be changed.';
        }
        if (optional($order->state(9))->state === 'done') {
            return 'This order is completed, so its products can\'t be changed.';
        }
        return null;
    }

    /** The catalogue product of an order line. productid is not reliable on old orders, so slug and SKU come first. */
    public static function productFor(Cartorder $item)
    {
        return ($item->slug ? Product::where('slug', $item->slug)->first() : null)
            ?: ($item->modelno && $item->modelno !== Cartorder::CUSTOM_MODEL ? Product::where('modelno', $item->modelno)->first() : null);
    }

    /** What the page needs to price a product: tiers (largest first), price without a tier, minimum quantity, colours. */
    public static function productData(Product $product)
    {
        $tiers = $product->tier_pricing_enabled !== 'yes' ? [] : DB::table('product_tier_prices')
            ->where('product_id', $product->id)->where('price', '>', 0)->orderByDesc('min_qty')->get(['min_qty', 'max_qty', 'price'])
            ->map(function ($t) {
                return ['min' => (int) $t->min_qty, 'max' => $t->max_qty === null ? null : (int) $t->max_qty, 'price' => (float) $t->price];
            })->all();

        return [
            'product_id' => $product->id,
            'name' => $product->name,
            'modelno' => $product->modelno,
            'image' => $product->imageUrl(),
            'base' => (float) $product->priceWithoutTier(),
            'tiers' => $tiers,
            'moq' => $product->minOrderQuantity(),
            'discount' => $product->discountPercent(),
            'colors' => array_values($product->colorList()),
        ];
    }

    /** The order's lines as the page shows them. */
    public static function lines(Order $order)
    {
        $products = $order->items->mapWithKeys(function ($item) { return [$item->id => self::productFor($item)]; });
        $percents = self::linePercents($order, $products);

        return $order->items->map(function ($item) use ($products, $percents) {
            $product = $products[$item->id];
            $quantity = max(1, (int) $item->quantity);
            $price = is_numeric($item->price) ? round((float) $item->price, 2)
                : ($item->subtotal !== null ? round($item->subtotal / $quantity, 2) : null);

            return array_merge($product ? self::productData($product) : ['tiers' => [], 'base' => null, 'moq' => 1], [
                'id' => $item->id,
                'name' => $item->name,
                'modelno' => $item->modelno,
                'image' => $item->productImageUrl() ?: ($product ? $product->imageUrl() : null),
                'color' => $item->color,
                'quantity' => $quantity,
                'price' => $price,
                'discount' => $percents[$item->id],
            ]);
        })->values()->all();
    }

    /**
     * Discount % of each line. Quotes sent before orders kept it per line only have the
     * amount: it is the products' own discounts, or else spread evenly over the lines.
     */
    private static function linePercents(Order $order, $products)
    {
        $saved = $order->items->mapWithKeys(function ($item) { return [$item->id => (float) $item->discount_percent]; });
        $totals = $order->totals();
        if ($saved->sum() > 0 || $totals['discount'] <= 0 || $totals['subtotal'] <= 0) {
            return $saved;
        }
        $own = $order->items->mapWithKeys(function ($item) use ($products) {
            return [$item->id => $products[$item->id] ? $products[$item->id]->discountPercent() : 0];
        });
        $amount = $order->items->sum(function ($item) use ($own) { return round($item->lineTotal() * $own[$item->id] / 100, 2); });
        if (abs($amount - $totals['discount']) < 0.01) {
            return $own;
        }
        return $saved->map(function () use ($totals) { return round($totals['discount'] / $totals['subtotal'] * 100, 2); });
    }

    /** Changes whenever the order's products or total change, so two people can't overwrite each other's edit. */
    public static function version(Order $order)
    {
        return md5(json_encode([(float) $order->total, self::details($order), $order->items->map(function ($i) {
            return [$i->id, $i->name, (int) $i->quantity, (float) $i->price, (float) $i->discount_percent];
        })->all()]));
    }

    /**
     * Save the edited products. $lines: id (an existing line) or product_id (a new one), quantity,
     * price, discount, color (new lines). $removed: ids of lines to take out. $details: the details box (DETAILS).
     */
    public function save(Order $order, array $lines, array $removed, $version, $admin, array $details)
    {
        return DB::transaction(function () use ($order, $lines, $removed, $version, $admin, $details) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $order->load(['items', 'stepStates']);
            if ($reason = self::lockedReason($order)) {
                throw ValidationException::withMessages(['order' => $reason]);
            }
            if (!hash_equals(self::version($order), (string) $version)) {
                throw ValidationException::withMessages(['order' => 'This order was changed by someone else while you were editing. Reload the page and try again.']);
            }

            $oldTotals = $order->totals();
            $shipping = $oldTotals['shipping'];
            $oldDetails = self::details($order);
            $details = array_map(function ($value) { return trim((string) $value); }, $details) + $oldDetails;
            $detailChanges = []; // as text
            $detailList = []; // the same as [label, old, new], for the timeline's list
            foreach (self::DETAILS as $field => $label) {
                if ($details[$field] !== $oldDetails[$field]) {
                    $detailList[] = [$label, $oldDetails[$field] !== '' ? $oldDetails[$field] : '–', $details[$field] !== '' ? $details[$field] : '–'];
                    $detailChanges[] = $label . ': ' . ($oldDetails[$field] !== '' ? $oldDetails[$field] . ' to ' : '') . ($details[$field] !== '' ? $details[$field] : 'removed') . '.';
                }
            }
            // Another emirate means its own delivery charge; the same one keeps the charge already on the order
            $newShipping = $details['delivery_emirate'] !== $oldDetails['delivery_emirate']
                ? (float) (CartController::DELIVERY_CHARGES[$details['delivery_emirate']] ?? 0) : $shipping;
            $oldTotal = (float) $order->total;
            $existing = $order->items->keyBy('id');
            $first = $order->items->first();
            $percents = self::linePercents($order, $order->items->mapWithKeys(function ($item) { return [$item->id => self::productFor($item)]; }));
            $changes = [];
            $keep = [];

            foreach ($lines as $line) {
                $quantity = (int) $line['quantity'];
                $price = round((float) $line['price'], 2);
                $percent = round((float) ($line['discount'] ?? 0), 2);

                if (!empty($line['id'])) {
                    $item = $existing->get((int) $line['id']);
                    if (!$item || in_array($item->id, $removed)) {
                        throw ValidationException::withMessages(['order' => 'A product in this form is not part of the order. Reload the page and try again.']);
                    }
                    $diff = [];
                    if ((int) $item->quantity !== $quantity) {
                        $diff[] = 'quantity ' . (int) $item->quantity . ' to ' . $quantity;
                    }
                    if (abs((float) $item->price - $price) >= 0.005) {
                        $diff[] = 'unit price AED ' . number_format((float) $item->price, 2) . ' to ' . number_format($price, 2);
                    }
                    if (abs($percents[$item->id] - $percent) >= 0.005) {
                        $diff[] = 'discount ' . (float) $percents[$item->id] . '% to ' . $percent . '%';
                    }
                    if ($diff) {
                        $changes[] = $item->name . ': ' . implode(', ', $diff) . '.';
                    }
                } else {
                    $product = Product::where('is_active', 'online')->find($line['product_id'] ?? 0);
                    if (!$product) {
                        throw ValidationException::withMessages(['order' => 'A product you added is no longer available. Remove it and try again.']);
                    }
                    $item = $this->newLine($order, $first, $product, $line['color'] ?? null);
                    $changes[] = 'Added ' . $product->name . ', ' . $quantity . ' pcs at AED ' . number_format($price, 2)
                        . ($percent > 0 ? ' with ' . $percent . '% discount' : '') . '.';
                }

                $item->quantity = $quantity;
                $item->price = $price;
                $item->discount_percent = $percent;
                $item->subtotal = round($price * $quantity, 2);
                $keep[] = $item;
            }

            // A line the form didn't mention stays as it is
            $sent = array_filter(array_map('intval', array_column($lines, 'id')));
            foreach ($existing as $item) {
                if (in_array($item->id, $removed)) {
                    $changes[] = 'Removed ' . $item->name . ' (' . (int) $item->quantity . ' pcs).';
                } elseif (!in_array($item->id, $sent)) {
                    $item->discount_percent = $percents[$item->id];
                    $keep[] = $item;
                }
            }
            if (!$keep) {
                throw ValidationException::withMessages(['order' => 'An order needs at least one product.']);
            }
            if (!$changes && !$detailChanges) {
                return $order;
            }
            if (abs($newShipping - $shipping) >= 0.005) {
                $changes[] = 'Delivery AED ' . number_format($shipping, 2) . ' to ' . number_format($newShipping, 2) . '.';
                $shipping = $newShipping;
            }
            if (!$changes) {
                // Only details: prices and the total stay exactly as they are
                $this->saveDetails($order, $details, $oldTotals);
                $this->log($order, $admin, implode(' ', $detailChanges), $detailList);

                return $order->fresh(['items', 'stepStates']);
            }

            $keep = collect($keep);
            $subtotal = round($keep->sum(function ($i) { return $i->lineTotal(); }), 2);
            $discount = round($keep->sum(function ($i) { return $i->lineDiscount(); }), 2);
            $tax = round(($subtotal - $discount + $shipping) * (float) config('app.cart_tax_rate', 0.05), 2);
            $total = round($subtotal - $discount + $shipping + $tax, 2);

            foreach ($keep as $item) {
                $item->ordertotal = $total;
                $item->save();
            }
            Cartorder::where('order_id', $order->id)->whereIn('id', $removed)->delete();
            $order->update(['total' => $total]);

            // The confirmed total shown at step 1, when the order was already confirmed
            $review = $order->state(1);
            if ($review && isset($review->data['confirmed_total'])) {
                $review->update(['data' => array_merge($review->data, ['confirmed_total' => $total])]);
            }

            $this->saveDetails($order, $details, $oldTotals);

            // The customer's quote page reads its figures from the enquiry
            if ($enquiry = Enquiry::where('orderid', $order->orderid)->first()) {
                $enquiry->subtotal = $subtotal;
                $enquiry->discount = $discount;
                $enquiry->shipping = $shipping;
                $enquiry->tax = $tax;
                $enquiry->total = $total;
                $enquiry->cart_items = $keep->sortBy('id')->values()->map(function ($i) {
                    return ['product_id' => $i->productid, 'name' => $i->name, 'modelno' => $i->modelno,
                        'quantity' => (int) $i->quantity, 'price' => (float) $i->price, 'image' => $i->thumbnail];
                })->toJson();
                $enquiry->save();
            }

            $this->log($order, $admin, implode(' ', array_merge($detailChanges, $changes))
                . ' Order total AED ' . number_format($oldTotal, 2) . ' to AED ' . number_format($total, 2) . '.', array_merge($detailList, $changes));

            return $order->fresh(['items', 'stepStates']);
        });
    }

    private function log(Order $order, $admin, $text, array $changes)
    {
        OrderEvent::create([
            'order_id' => $order->id, 'step' => $order->current_step, 'type' => 'edited', 'visibility' => 'internal',
            'actor_type' => 'admin', 'actor_id' => optional($admin)->id, 'actor_name' => $admin ? ($admin->name ?: $admin->email) : 'Staff',
            'message' => 'Order edited. ' . $text,
            'data' => ['changes' => $changes],
            'created_at' => now(),
        ]);
    }

    /** The details go on the quote, the order and its product lines (invoices and order pages read those). */
    private function saveDetails(Order $order, array $details, array $totals)
    {
        $enquiry = Enquiry::where('orderid', $order->orderid)->first();
        if (!$enquiry) {
            // An order without a quote gets one to hold the details. Figures that don't add up are left out, as before.
            $enquiry = new Enquiry();
            $enquiry->orderid = $order->orderid;
            $enquiry->name = (string) $order->customer_name;
            $enquiry->email = (string) $order->customer_email;
            $enquiry->phone = (string) $order->customer_phone;
            foreach (['subtotal', 'discount', 'shipping', 'tax'] as $figure) {
                $enquiry->$figure = $totals['known'] ? $totals[$figure] : 0;
            }
            $enquiry->total = $totals['total'];
        }
        foreach (array_keys(self::DETAILS) as $field) {
            $enquiry->$field = $details[$field] !== '' ? $details[$field] : null;
        }
        $enquiry->save();

        Cartorder::where('order_id', $order->id)->update(['customer_company' => $details['company'], 'customer_address' => $details['address'],
            'customer_city' => $details['country_city'], 'customer_country' => null]);
        $order->customer_company = $details['company'];
        $order->updated_at = now(); // open order pages refresh themselves
        $order->save();
    }

    /** A new product on the order, with the same customer details as its other lines. */
    private function newLine(Order $order, $first, Product $product, $color)
    {
        $item = new Cartorder();
        foreach (['userid', 'orderid', 'orderdate', 'orderstatus', 'customer_name', 'customer_email', 'customer_phone', 'customer_company',
            'customer_flatno', 'customer_address', 'customer_country', 'customer_city', 'customer_state', 'customer_pincode', 'additional_info', 'created_at'] as $field) {
            $item->$field = $first->$field ?? null;
        }
        $item->order_id = $order->id;
        $item->orderid = $order->orderid;
        $item->productid = $product->id;
        $item->slug = $product->slug;
        $item->modelno = $product->modelno;
        $item->name = $product->name;
        $item->thumbnail = $product->thumbnail ?: $product->image1;
        $item->color = in_array($color, $product->colorList(), true) ? $color : null;

        return $item;
    }
}
