<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderEditor;
use Illuminate\Http\Request;

/**
 * Edit Order (Store Enquiries): change an order's products, quantities and discounts.
 */
class OrderEditController extends Controller
{
    public function edit($order)
    {
        $order = Order::with(['items', 'stepStates'])->findOrFail($order);

        return view('backend.orders.edit', [
            'order' => $order,
            'lines' => OrderEditor::lines($order),
            'shipping' => $order->totals()['shipping'],
            'locked' => OrderEditor::lockedReason($order),
            'version' => OrderEditor::version($order),
        ]);
    }

    /** GET: products for the Add product box (name, SKU or tags) */
    public function products(Request $request)
    {
        $words = Product::searchWords($request->query('q', ''));
        $products = Product::where('is_active', 'online')
            ->when($words, function ($q) use ($words) { $q->matchingWords($words, false); })
            ->orderBy('name')->limit(20)->get();

        return response()->json(['products' => $products->map(function ($p) { return OrderEditor::productData($p); })->values()]);
    }

    public function update(Request $request, OrderEditor $editor, $order)
    {
        $order = Order::findOrFail($order);
        $data = $request->validate([
            'version' => 'required|string',
            'lines' => 'present|array|max:200',
            'lines.*.id' => 'nullable|integer',
            'lines.*.product_id' => 'nullable|integer',
            'lines.*.color' => 'nullable|string|max:100',
            'lines.*.quantity' => 'required|integer|min:1|max:1000000',
            'lines.*.price' => 'required|numeric|min:0|max:10000000',
            'lines.*.discount' => 'nullable|numeric|min:0|max:100',
            'removed' => 'nullable|array',
            'removed.*' => 'integer',
        ], [
            'lines.*.quantity.*' => 'Enter a quantity of 1 or more for every product.',
            'lines.*.price.*' => 'Enter a unit price for every product.',
            'lines.*.discount.*' => 'The discount must be between 0 and 100%.',
        ]);

        $order = $editor->save($order, $data['lines'], $data['removed'] ?? [], $data['version'], Admin::find(session('admin_id')));
        $request->session()->flash('success', 'Order saved. Order total: AED ' . number_format($order->total, 2) . '.');

        return response()->json(['redirect' => route('orders.edit', $order->id)]);
    }
}
