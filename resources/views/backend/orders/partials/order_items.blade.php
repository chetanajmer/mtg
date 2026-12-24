{{-- Products of one Store Enquiries order. Expects $orders (cartorders rows). --}}
@php
    $itemsTotal = 0;
    $trackedOrder = $orders->first()->order_id ? \App\Models\Order::with('items')->find($orders->first()->order_id) : null;
    $totals = $trackedOrder ? $trackedOrder->totals() : null;
@endphp
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Product</th>
            <th>SKU</th>
            <th class="text-right">Qty</th>
            <th class="text-right">Unit (AED)</th>
            <th class="text-right">Total (AED)</th>
        </tr>
    </thead>
    <tbody>
        @foreach($orders as $row)
            @php
                $line = $row->subtotal !== null ? (float) $row->subtotal : ((float) $row->price * (int) $row->quantity);
                $itemsTotal += $line;
            @endphp
            <tr>
                <td>
                    {{ $row->name }}
                    @if($row->color || $row->printing_technique || $row->sample_requested)
                        <br><small class="text-muted">{{ collect([$row->color ? 'Colour: ' . $row->color : null, $row->printing_technique ? 'Printing: ' . $row->printing_technique : null, $row->sample_requested ? 'Sample requested' : null])->filter()->implode(' · ') }}</small>
                    @endif
                </td>
                <td>{{ $row->modelno ?: '-' }}</td>
                <td class="text-right">{{ $row->quantity }}</td>
                <td class="text-right">{{ $row->price !== null ? number_format($row->price, 2) : '-' }}@if((float) $row->discount_percent > 0)<br><small class="text-muted">{{ (float) $row->discount_percent }}% off</small>@endif</td>
                <td class="text-right">{{ $line ? number_format($line, 2) : '-' }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        @if($totals && $totals['known'])
        <tr><td colspan="4" class="text-right">Products</td><td class="text-right">{{ number_format($totals['subtotal'], 2) }}</td></tr>
        @if($totals['discount'] > 0)<tr><td colspan="4" class="text-right">Discount</td><td class="text-right">- {{ number_format($totals['discount'], 2) }}</td></tr>@endif
        @if($totals['shipping'] > 0)<tr><td colspan="4" class="text-right">Delivery</td><td class="text-right">{{ number_format($totals['shipping'], 2) }}</td></tr>@endif
        <tr><td colspan="4" class="text-right">VAT</td><td class="text-right">{{ number_format($totals['tax'], 2) }}</td></tr>
        @elseif($itemsTotal > 0)
        <tr><td colspan="4" class="text-right">Products</td><td class="text-right">{{ number_format($itemsTotal, 2) }}</td></tr>
        @endif
        <tr><td colspan="4" class="text-right"><strong>Order total{{ $itemsTotal > 0 ? ' (incl. VAT)' : '' }}</strong></td><td class="text-right"><strong>{{ number_format((float) $orders->first()->ordertotal, 2) }}</strong></td></tr>
    </tfoot>
</table>
