<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CartItem;
use App\Models\Cartorder;
use App\Models\Enquiry;
use App\Models\Product;
use App\Services\GiftPlanner;
use Illuminate\Validation\Rule;
use DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class CartController extends Controller
{
    /**
     * Number of lines in the current cart (the number the header cart badge shows).
     */
    public function lineCount()
    {
        return $this->cartQuery()->count();
    }

    /**
     * Whether the current cart already has a line for this product.
     */
    public function hasProduct($productId)
    {
        return $this->cartQuery()->where('product_id', $productId)->exists();
    }

    private function cartQuery()
    {
        if (session()->has('userid')) {
            return CartItem::where('user_id', session()->get('userid'));
        }

        return CartItem::where('session_id', session()->getId());
    }

    /**
     * Re-price every cart line from the product so the cart always uses the
     * current tier price for its quantity.
     */
    private function refreshPrices($items)
    {
        $products = Product::whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');

        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            if ($product) {
                // A line from before a minimum went up follows the new minimum
                $quantity = max((int) $item->quantity, $product->minOrderQuantity());
                $price = $product->priceForQuantity($quantity);
                if ((float) $item->price !== $price || (int) $item->quantity !== $quantity) {
                    $item->quantity = $quantity;
                    $item->price = $price;
                    $item->save();
                }
            }
            // The product's own main image (thumbnail / image1 / bulk image / MidOcean URL), or null if it has none.
            // Set after the save above: they are for display only and have no column.
            $item->min_quantity = $product ? $product->minOrderQuantity() : 1;
            $item->image_url = $product ? $product->imageUrl() : null;
            $item->discount_percent = $product ? $product->discountPercent() : 0;
        }

        return $items;
    }

    private function taxRate()
    {
        return (float) config('app.cart_tax_rate', 0.05);
    }

    /**
     * Delivery charge (AED) per emirate. Dubai is free.
     */
    const DELIVERY_CHARGES = [
        'Dubai' => 0,
        'Sharjah' => 150,
        'Ajman' => 150,
        'Umm Al Quwain' => 200,
        'Ras Al Khaimah' => 200,
        'Abu Dhabi' => 350,
        'Al Ain' => 350,
        'Fujairah' => 350,
    ];

    /**
     * The emirate the customer chose, else the one their account's city names (or null)
     */
    private function deliveryEmirate($chosen, $user = null)
    {
        if ($chosen !== null && array_key_exists($chosen, self::DELIVERY_CHARGES)) {
            return $chosen;
        }
        $city = strtolower(trim((string) ($user->city ?? '')));
        foreach (array_keys(self::DELIVERY_CHARGES) as $emirate) {
            if ($city !== '' && str_contains($city, strtolower($emirate))) {
                return $emirate;
            }
        }
        return null;
    }

    private function shippingFor($emirate)
    {
        return (float) (self::DELIVERY_CHARGES[$emirate] ?? 0);
    }

    /**
     * Sub total, delivery, VAT (on goods and delivery) and total
     */
    private function cartTotals($subtotal, $emirate, $discount = 0)
    {
        $shipping = $this->shippingFor($emirate);
        $discount = round(min($discount, $subtotal), 2);
        $tax = round(($subtotal - $discount + $shipping) * $this->taxRate(), 2);

        return [round($subtotal, 2), $shipping, $tax, round($subtotal - $discount + $shipping + $tax, 2), $discount];
    }

    /**
     * The product discounts (Discount % set in the admin) on these cart lines, in AED
     */
    private function cartDiscount($items)
    {
        $percents = Product::whereIn('id', $items->pluck('product_id'))->pluck('discount_percent', 'id');

        return round($items->sum(function ($item) use ($percents) {
            $percent = min(100, max(0, (float) ($percents[$item->product_id] ?? 0)));
            return round($item->price * $item->quantity * $percent / 100, 2);
        }), 2);
    }

    public function index(Request $request)
    {
        $items = $this->refreshPrices($this->cartQuery()->orderBy('id')->get());
        $user = session()->has('userid')
            ? DB::table('storeusers')->where('id', session()->get('userid'))->first()
            : null;

        $subtotal = $items->sum(function ($item) {
            return $item->price * $item->quantity;
        });
        $deliveryCharges = self::DELIVERY_CHARGES;
        $emirate = $this->deliveryEmirate($request->old('delivery_emirate'), $user);
        [$subtotal, $shipping, $tax, $total, $discount] = $this->cartTotals($subtotal, $emirate, $this->cartDiscount($items));

        // The colours and printing techniques each line can pick from
        $products = Product::whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            // Its product page, while the product is still online
            $item->product_url = $product && $product->is_active === 'online' ? route('web.product', $product->slug) : null;
            // Colour names for the choices shown on the line; the techniques only decide whether that line shows
            $item->color_options = $product ? $product->colorList() : [];
            $item->has_techniques = $product && count($product->brandingOptionList()) > 0;
        }

        return view('web_frontend.cart', compact('items', 'user', 'subtotal', 'discount', 'shipping', 'tax', 'total', 'deliveryCharges', 'emirate'));
    }

    public function addItem(Request $request)
    {
        // The colour, printing technique and sample request picked on the product page are optional
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'nullable|integer|min:1',
            'color' => 'sometimes|nullable|string|max:100',
            'printing_technique' => 'sometimes|nullable|string|max:191',
            'sample_requested' => 'sometimes|boolean',
        ]);

        $product = Product::find($request->product_id);
        if ($product->is_active !== 'online') {
            return response()->json(['success' => false, 'message' => 'This product is no longer available.'], 422);
        }

        // Adding the same product again doesn't add it twice; the quantity is changed on the quote cart page.
        // The choices just made on the product page replace the line's earlier ones.
        $existing = $this->cartQuery()->where('product_id', $product->id)->first();
        if ($existing) {
            $this->applyOptions($existing, $product, $request);
            $existing->save();
            $lines = $this->lineCount();
            return response()->json([
                'success' => false,
                'already' => true,
                'message' => 'This product is already in your quote. Your choices have been updated.',
                'cart_url' => route('cart.index'),
                'count' => $lines,
                'items' => $lines,
            ]);
        }

        $item = $this->addProductToCart($product, $request->quantity);
        $this->applyOptions($item, $product, $request);
        $item->save();

        // Both are the number of lines, which is what the header cart badge shows
        $lines = $this->lineCount();

        return response()->json([
            'success' => true,
            'message' => 'Added to Cart!',
            'count' => $lines,
            'items' => $lines,
        ]);
    }

    /**
     * Add a product to the current cart (or raise its quantity), never below
     * the product's minimum order quantity, at the tier price for the new total.
     * Also used to send a saved collection to the cart.
     */
    /**
     * Budget Planner: a chosen bundle goes into the cart for the team size.
     * Selecting it again doesn't double what is already there.
     */
    public function addBundle(Request $request, GiftPlanner $planner)
    {
        if (!session()->has('userid')) {
            return response()->json(['message' => 'Please log in.'], 401);
        }
        $data = $request->validate([
            'people' => 'required|integer|min:1|max:' . config('gift_planner.max_people'),
            'product_ids' => 'required|array|min:1|max:10',
            'product_ids.*' => 'integer',
        ]);

        $products = Product::whereIn('id', $data['product_ids'])->where('is_active', 'online')->get();
        if ($products->isEmpty()) {
            return response()->json(['message' => 'These products are no longer available.'], 422);
        }

        foreach ($products as $product) {
            $quantity = $planner->quantityFor($product, $data['people']);
            $existing = $this->cartQuery()->where('product_id', $product->id)->first();
            if (!$existing) {
                $this->addProductToCart($product, $quantity);
            } elseif ($existing->quantity < $quantity) {
                $existing->quantity = $quantity;
                $existing->price = $product->priceForQuantity($quantity);
                $existing->save();
            }
        }

        return response()->json(['redirect' => route('cart.index'), 'count' => $this->lineCount()]);
    }

    public function addProductToCart(Product $product, $quantity)
    {
        $quantity = max((int) ($quantity ?: 1), $product->minOrderQuantity());

        $existing = $this->cartQuery()->where('product_id', $product->id)->first();

        if ($existing) {
            $existing->quantity += $quantity;
            $existing->price = $product->priceForQuantity($existing->quantity);
            $existing->save();
            return $existing;
        }

        $item = new CartItem();
        $item->user_id = session()->get('userid');
        $item->session_id = session()->has('userid') ? null : session()->getId();
        $item->product_id = $product->id;
        $item->name = $product->name;
        $item->modelno = $product->modelno;
        $item->price = $product->priceForQuantity($quantity);
        $item->quantity = $quantity;
        $item->image = $product->image1;
        $item->save();
        return $item;
    }

    /**
     * Sets the colour, printing technique and sample request sent in the request (only the ones sent).
     * Only a colour / technique the product actually offers is kept. Does not save.
     */
    private function applyOptions(CartItem $item, $product, Request $request)
    {
        if ($request->has('color')) {
            $color = strtolower((string) $request->color);
            $item->color = $product && array_key_exists($color, $product->colorList()) ? $color : null;
        }
        if ($request->has('printing_technique')) {
            $technique = (string) $request->printing_technique;
            $item->printing_technique = $product && in_array($technique, $product->brandingOptionList(), true) ? $technique : null;
        }
        if ($request->has('sample_requested')) {
            $item->sample_requested = $request->boolean('sample_requested');
        }
    }

    /**
     * The customer changes a line's colour on the quote cart page (one of the product's own colours)
     */
    public function updateOptions(Request $request, $id)
    {
        $request->validate([
            'color' => 'required|string|max:100',
        ]);

        $item = $this->cartQuery()->where('id', $id)->first();
        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found'], 404);
        }

        $product = Product::find($item->product_id);
        $colors = $product ? $product->colorList() : [];
        $color = strtolower((string) $request->color);
        if (!array_key_exists($color, $colors)) {
            return response()->json(['success' => false, 'message' => 'This colour is not available for this product.'], 422);
        }

        $item->color = $color;
        $item->save();

        return response()->json(['success' => true, 'color' => $color, 'color_name' => ucfirst($colors[$color])]);
    }

    public function updateItem(Request $request, $id)
    {
        $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $item = $this->cartQuery()->where('id', $id)->first();

        if (!$item) {
            return response()->json(['success' => false, 'message' => 'Item not found'], 404);
        }

        $item->quantity = (int) $request->quantity;
        $product = Product::find($item->product_id);
        if ($product) {
            // Never less than the product's minimum order quantity
            $item->quantity = max($item->quantity, $product->minOrderQuantity());
            $item->price = $product->priceForQuantity($item->quantity);
        }
        $item->save();

        // New cart totals, so the page can update them without reloading
        $lines = $this->cartQuery()->get();
        $subtotal = $lines->sum(function ($line) {
            return $line->price * $line->quantity;
        });
        [$subtotal, $shipping, $tax, $total, $discount] = $this->cartTotals($subtotal, $this->deliveryEmirate($request->delivery_emirate), $this->cartDiscount($lines));

        return response()->json([
            'success' => true,
            'price' => (float) $item->price,
            'quantity' => (int) $item->quantity,
            'line_total' => round($item->price * $item->quantity, 2),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping' => $shipping,
            'tax' => $tax,
            'total' => $total,
        ]);
    }

    public function removeItem($id)
    {
        $this->cartQuery()->where('id', $id)->delete();

        return response()->json(['success' => true]);
    }

    public function clearCart()
    {
        $this->cartQuery()->delete();

        return response()->json(['success' => true]);
    }

    public function sendEnquiry(Request $request)
    {
        if (!session()->has('userid')) {
            return redirect()->route('cart.index');
        }

        // The quote's details box and logo. Errors go in their own bag so they don't open the login popup.
        $details = $request->validateWithBag('quote', [
            'company' => 'nullable|string|max:191',
            'address' => 'nullable|string|max:255',
            'country_city' => 'nullable|string|max:191',
            'delivery_emirate' => ['required', \Illuminate\Validation\Rule::in(array_keys(self::DELIVERY_CHARGES))],
            'vat_no' => 'nullable|string|max:100',
            'event_name' => 'nullable|string|max:191',
            'event_date' => 'nullable|date',
            'delivery_date' => 'nullable|date|after_or_equal:today',
            'attn' => 'nullable|string|max:191',
            'logo' => ['nullable', 'file', 'max:20480', function ($attribute, $file, $fail) {
                if (!in_array(strtolower($file->getClientOriginalExtension()), ['pdf', 'eps', 'ai'], true)) {
                    $fail('The logo must be a PDF, EPS or AI file.');
                }
            }],
        ], [
            'delivery_date.after_or_equal' => 'The expected delivery date can\'t be in the past.',
            'logo.max' => 'The logo file must be 20 MB or smaller.',
            'delivery_emirate.required' => 'Please choose the emirate for delivery.',
            'delivery_emirate.in' => 'Please choose the emirate for delivery.',
        ]);

        $items = $this->refreshPrices($this->cartQuery()->orderBy('id')->get());

        if ($items->isEmpty()) {
            $request->session()->flash('error', 'Your cart is empty.');
            return redirect()->route('cart.index');
        }

        // A product taken offline (or deleted) since it was added can't be quoted: take it out and tell the customer
        $online = Product::whereIn('id', $items->pluck('product_id'))->where('is_active', 'online')->pluck('id')->all();
        $gone = $items->reject(function ($item) use ($online) { return in_array($item->product_id, $online); });
        if ($gone->isNotEmpty()) {
            $this->cartQuery()->whereIn('id', $gone->pluck('id'))->delete();
            $request->session()->flash('error', $gone->pluck('name')->implode(', ') . ($gone->count() === 1 ? ' is' : ' are')
                . ' no longer available and ' . ($gone->count() === 1 ? 'was' : 'were') . ' removed from your cart. Please check your cart and send it again.');
            return redirect()->route('cart.index');
        }

        $user = DB::table('storeusers')->where('id', session()->get('userid'))->first();

        $subtotal = $items->sum(function ($item) {
            return $item->price * $item->quantity;
        });
        $emirate = $details['delivery_emirate'];
        [$subtotal, $shipping, $tax, $total, $discount] = $this->cartTotals($subtotal, $emirate, $this->cartDiscount($items));

        $customerName = trim(($user->fname ?? '') . ' ' . ($user->lname ?? '')) ?: 'Customer';
        // What the customer typed in the details box, else what their account has
        $company = ($details['company'] ?? null) ?: ($user->company ?? '');
        $address = ($details['address'] ?? null) ?: ($user->address ?? null);
        $countryCity = ($details['country_city'] ?? null) ?: (trim(implode(', ', array_filter([$user->city ?? null, $user->country ?? null]))) ?: null);

        $enquiry = DB::transaction(function () use ($request, $details, $items, $user, $customerName, $company, $address, $countryCity, $subtotal, $discount, $shipping, $emirate, $tax, $total) {
            $orderid = \App\Models\Order::nextOrderNumber();

            $enquiry = new Enquiry();
            $enquiry->orderid = $orderid;
            $enquiry->name = $customerName;
            $enquiry->email = $user->email ?? '';
            $enquiry->phone = $user->mobile ?? '';
            $enquiry->company = $company;
            $enquiry->address = $address;
            $enquiry->country_city = $countryCity;
            $enquiry->delivery_emirate = $emirate;
            $enquiry->vat_no = $details['vat_no'] ?? null;
            $enquiry->event_name = $details['event_name'] ?? null;
            $enquiry->event_date = $details['event_date'] ?? null;
            $enquiry->delivery_date = $details['delivery_date'] ?? null;
            $enquiry->attn = $details['attn'] ?? null;
            if ($request->hasFile('logo')) {
                // Kept in private storage (storage/app/quote_logos); staff download it from the order page
                $logo = $request->file('logo');
                $enquiry->logo_name = mb_substr($logo->getClientOriginalName(), 0, 191);
                $enquiry->logo_path = $logo->storeAs('quote_logos', $orderid . '-' . \Illuminate\Support\Str::random(10) . '.' . strtolower($logo->getClientOriginalExtension()));
            }
            $enquiry->message = $request->message ?? 'Enquiry for cart items';
            $enquiry->subtotal = $subtotal;
            $enquiry->discount = $discount;
            $enquiry->shipping = $shipping;
            $enquiry->tax = $tax;
            $enquiry->total = $total;
            $enquiry->cart_items = $items->map(function ($item) {
                return [
                    'product_id' => $item->product_id,
                    'name' => $item->name,
                    'modelno' => $item->modelno,
                    'quantity' => $item->quantity,
                    'price' => $item->price,
                    'image' => $item->image,
                ];
            })->toJson();
            $enquiry->save();

            // One Store Enquiries row per product, so staff see it and can track it
            $products = Product::whereIn('id', $items->pluck('product_id'))->get()->keyBy('id');
            foreach ($items as $item) {
                $product = $products->get($item->product_id);
                // The colour by name, for staff and the emails
                $item->color_name = $item->color ? (($product ? $product->colorList() : [])[$item->color] ?? strtoupper($item->color)) : null;
                $order = new Cartorder();
                $order->orderid = $orderid;
                $order->userid = $user->id ?? null;
                $order->productid = $item->product_id;
                $order->slug = $product->slug ?? null;
                $order->modelno = $item->modelno;
                $order->name = $item->name;
                $order->thumbnail = $product->thumbnail ?? $item->image;
                $order->price = $item->price;
                $order->quantity = $item->quantity;
                $order->subtotal = round($item->price * $item->quantity, 2);
                $order->discount_percent = $product ? $product->discountPercent() : 0;
                $order->ordertotal = $total;
                $order->orderstatus = 'Pending';
                $order->customer_name = $customerName;
                $order->customer_email = $user->email ?? null;
                $order->customer_phone = $user->mobile ?? null;
                $order->customer_company = $company ?: null;
                $order->customer_address = $address;
                $order->customer_city = $countryCity;
                $order->color = $item->color_name;
                $order->printing_technique = $item->printing_technique;
                $order->sample_requested = (bool) $item->sample_requested;
                $order->additional_info = $request->message;
                $order->save();
            }

            // The tracked order (10 steps + timeline) for this enquiry
            \App\Services\OrderWorkflow::createForCartorders($orderid, Cartorder::where('orderid', $orderid)->orderBy('id')->get());

            return $enquiry;
        });

        $this->cartQuery()->delete();
        // Emails go out after the thank-you page is sent, so a slow or failing mail server can't stop it showing
        app()->terminating(function () use ($enquiry, $items) {
            $this->sendQuoteEmails($enquiry, $items);
        });

        // Only this browser may open the confirmation page
        $request->session()->push('my_enquiries', $enquiry->id);

        return redirect()->route('enquiry.success', $enquiry->id);
    }

    /**
     * Tell staff and the customer about a new quote request. A mail problem is
     * logged but never stops the customer's request.
     */
    public function sendQuoteEmails(Enquiry $enquiry, $items)
    {
        $staff = staff_email();
        $data = ['enquiry' => $enquiry, 'items' => $items];

        // Replies go to the other side: staff answer the customer, the customer answers the orders inbox
        $send = function ($to, $view, $subject, $replyTo) use ($data) {
            try {
                Mail::send($view, $data, function ($message) use ($to, $subject, $replyTo) {
                    $message->to($to)->subject($subject);
                    if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                        $message->replyTo($replyTo);
                    }
                });
            } catch (\Throwable $e) {
                Log::error('Quote request email to ' . $to . ' failed: ' . $e->getMessage());
            }
        };

        if (!empty($staff)) {
            $send($staff, 'mail.quote_request_staff', 'New quote request #' . $enquiry->orderid . ' from ' . $enquiry->name, $enquiry->email);
        } else {
            Log::warning('No QUOTE_REQUEST_EMAIL or COMPANY_EMAIL set; staff were not emailed about quote #' . $enquiry->orderid);
        }
        if (!empty($enquiry->email)) {
            $send($enquiry->email, 'mail.quote_request_customer', 'We received your quote request #' . $enquiry->orderid, $staff);
        }
    }

    public function enquirySuccess($id)
    {
        $enquiry = Enquiry::findOrFail($id);

        // Only the session or customer that sent the enquiry may see it
        $ownSession = in_array((int) $id, array_map('intval', session()->get('my_enquiries', [])), true);
        $user = session()->has('userid') ? DB::table('storeusers')->where('id', session()->get('userid'))->first() : null;
        $ownAccount = $user && !empty($user->email) && strcasecmp($user->email, $enquiry->email) === 0;
        if (!$ownSession && !$ownAccount) {
            abort(404);
        }

        $items = collect(json_decode($enquiry->cart_items, true) ?: []);
        // Each item's picture as the product cards find it (thumbnail first); older enquiries have no product id, so by model no.
        $products = Product::whereIn('id', $items->pluck('product_id')->filter())->get()->keyBy('id');
        $byModel = Product::whereIn('modelno', $items->whereNull('product_id')->pluck('modelno')->filter())->get()->keyBy('modelno');
        $items = $items->map(function ($item) use ($products, $byModel) {
            $product = !empty($item['product_id']) ? $products->get($item['product_id']) : $byModel->get($item['modelno'] ?? null);
            $item['image_url'] = $product ? $product->imageUrl() : null;
            return $item;
        });
        $totalItems = $items->count();
        $totalQuantity = $items->sum('quantity');

        return view('web_frontend.enquiry-success', compact('enquiry', 'items', 'totalItems', 'totalQuantity'));
    }
}
