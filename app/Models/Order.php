<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One customer order (one order number). Its products are cartorders rows.
 */
class Order extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['step_started_at' => 'datetime', 'total' => 'float'];

    /** A Request a Quote: no catalogue product, and staff set the price at step 1. */
    public function isCustom()
    {
        return $this->items->contains(function ($item) {
            return $item->modelno === Cartorder::CUSTOM_MODEL && !$item->productid;
        });
    }

    /** The order value for display. A custom order has none until staff confirm it. */
    public function totalLabel()
    {
        return $this->total > 0 ? 'AED ' . number_format($this->total, 2) : 'Price to be confirmed';
    }

    /**
     * How the order's total is made up: products, discount, delivery and VAT. 'known' is false on
     * orders whose saved figures don't add up to the total (old imports): show only the total then.
     */
    public function totals()
    {
        $total = round((float) $this->total, 2);
        $subtotal = round($this->items->sum(function ($item) { return $item->lineTotal(); }), 2);
        $enquiry = Enquiry::where('orderid', $this->orderid)->first();
        if ($enquiry && abs($enquiry->subtotal - $subtotal) < 0.05
            && abs($enquiry->subtotal - $enquiry->discount + $enquiry->shipping + $enquiry->tax - $total) < 0.05) {
            return ['subtotal' => $subtotal, 'discount' => (float) $enquiry->discount, 'shipping' => (float) $enquiry->shipping,
                'tax' => (float) $enquiry->tax, 'total' => $total, 'known' => true];
        }

        // No quote, or its delivery and discount are already inside a total staff confirmed
        $discount = round($this->items->sum(function ($item) { return $item->lineDiscount(); }), 2);
        $tax = round($total - $subtotal + $discount, 2);
        $expected = ($subtotal - $discount) * (float) config('app.cart_tax_rate', 0.05);
        return ['subtotal' => $subtotal, 'discount' => $discount, 'shipping' => 0.0, 'tax' => $tax, 'total' => $total,
            'known' => $subtotal > 0 && abs($tax - $expected) < 1];
    }

    /**
     * Staff confirmed the order's total, including VAT. Line prices follow it in
     * proportion, so invoices and the payment steps add up to the agreed total.
     */
    public function applyConfirmedTotal($total)
    {
        $total = round((float) $total, 2);
        if (abs($total - (float) $this->total) < 0.005) {
            return;
        }

        $vat = (float) config('app.cart_tax_rate', 0.05);
        $subtotal = round($total / (1 + $vat), 2);
        $items = $this->items;
        $lineValue = function ($item) { return (float) $item->price * (int) $item->quantity; };
        $oldSubtotal = $items->sum($lineValue);

        \Illuminate\Support\Facades\DB::transaction(function () use ($total, $subtotal, $vat, $items, $lineValue, $oldSubtotal) {
            $this->update(['total' => $total]);

            $left = $subtotal;
            foreach ($items->values() as $i => $item) {
                $line = $i === $items->count() - 1
                    ? $left
                    : round($oldSubtotal > 0 ? $subtotal * $lineValue($item) / $oldSubtotal : $subtotal / $items->count(), 2);
                $left = round($left - $line, 2);
                $item->price = round($line / max(1, (int) $item->quantity), 2);
                $item->subtotal = $line;
                $item->ordertotal = $total;
                if ((float) $item->discount_percent > 0) {
                    $item->discount_percent = 0; // the agreed total already includes it
                }
                $item->save();
            }

            $enquiry = Enquiry::where('orderid', $this->orderid)->first();
            if ($enquiry) {
                $lines = json_decode((string) $enquiry->cart_items, true) ?: [];
                foreach ($items->values() as $i => $item) {
                    if (isset($lines[$i])) {
                        $lines[$i]['price'] = (float) $item->price;
                    }
                }
                $enquiry->subtotal = $subtotal;
                // The line prices above now add up to the whole agreed total
                $enquiry->discount = 0;
                $enquiry->shipping = 0;
                $enquiry->tax = round($total - $subtotal, 2);
                $enquiry->total = $total;
                $enquiry->cart_items = json_encode($lines);
                $enquiry->save();
            }
        });
    }
    public function items()
    {
        return $this->hasMany(Cartorder::class, 'order_id')->orderBy('id');
    }

    public function stepStates()
    {
        return $this->hasMany(OrderStepState::class)->orderBy('step');
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    public function invoices()
    {
        return $this->hasMany(OrderInvoice::class)->orderBy('id');
    }

    public function state($step)
    {
        return $this->stepStates->firstWhere('step', (int) $step);
    }

    /**
     * A short fingerprint of everything the order pages show: the order row, its
     * products, step states, timeline and invoices. It changes whenever anyone
     * (staff, customer, email link) changes the order, so open pages can poll it
     * and refresh themselves. The customer's version ignores staff-only notes.
     */
    public function liveVersion($forCustomer = false)
    {
        $db = \Illuminate\Support\Facades\DB::connection();
        $row = $db->table('orders')->where('id', $this->id)
            ->first(['updated_at', 'current_step', 'step_state', 'total', 'step_started_at']);
        $items = $db->table('cartorders')->where('order_id', $this->id)
            ->selectRaw("COUNT(*) c, MAX(updated_at) u, SUM(quantity) q, SUM(price * quantity) p, SUM(LENGTH(CONCAT_WS('|', name, color, modelno, thumbnail))) n")->first();
        $states = $db->table('order_step_states')->where('order_id', $this->id)
            ->selectRaw("COUNT(*) c, MAX(updated_at) u, GROUP_CONCAT(CONCAT(step, state, LENGTH(COALESCE(data, ''))) ORDER BY step) s")->first();
        $events = $db->table('order_events')->where('order_id', $this->id)
            ->when($forCustomer, function ($q) { $q->where('visibility', 'customer'); })
            ->selectRaw('COUNT(*) c, MAX(id) m')->first();
        $invoices = $db->table('order_invoices')->where('order_id', $this->id)
            ->selectRaw('COUNT(*) c, MAX(updated_at) u')->first();

        return substr(md5(json_encode([$row, $items, $states, $events, $invoices])), 0, 16);
    }

    /** e.g. "Mockup Design & Approval · Waiting for customer" */
    public function statusLabel()
    {
        $title = config('order_steps.' . $this->current_step . '.title');
        return $this->step_state === 'done' && $this->current_step == 10
            ? 'Completed'
            : $title . ' · ' . OrderStepState::label($this->step_state);
    }

    /**
     * The next website order number (the orderids counter, from 10001). Call it inside the transaction that saves
     * the order. orderid is unique in that table (InnoDB): if two requests reach the same number, the second one
     * takes the next number instead of a duplicate being saved.
     */
    public static function nextOrderNumber()
    {
        for ($try = 1; ; $try++) {
            $orderid = ((int) \Illuminate\Support\Facades\DB::table('orderids')->lockForUpdate()->max('orderid') ?: 10000) + 1;
            try {
                \Illuminate\Support\Facades\DB::table('orderids')->insert(['orderid' => $orderid]);
                return $orderid;
            } catch (\Illuminate\Database\QueryException $e) {
                if ($try >= 5 || ($e->errorInfo[1] ?? null) !== 1062) {
                    throw $e;
                }
            }
        }
    }
}
