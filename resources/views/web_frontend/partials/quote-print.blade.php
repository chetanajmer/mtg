{{-- The quotation that Generate PDF prints (A4). Hidden on screen; the customer's details are copied in from the form just before printing. --}}
@php
  $taxPercent = rtrim(rtrim(number_format(config('app.cart_tax_rate', 0.05) * 100, 2), '0'), '.');
@endphp
<div class="qp" id="quotePrint" aria-hidden="true">
  <div class="qp-head">
    <img class="qp-logo" src="{{ asset('web_frontend/assets/images/home/logo.png') }}" alt="More Than Giftz">
    <div class="qp-company">
      <h1>QUOTATION</h1>
      <strong>{{ config('company.name') }}</strong>
      @if(config('company.address'))<span>{{ config('company.address') }}</span>@endif
      <span>{{ config('company.enquiry_email') }} &middot; {{ config('company.landline') }}</span>
      <span>{{ config('company.website') }}</span>
      @if(config('company.trn'))<span>TRN: {{ config('company.trn') }}</span>@endif
    </div>
  </div>

  <section class="qp-parties">
    <div>
      <h2>Quotation for</h2>
      <dl>
        <dt>Company</dt><dd data-qp="company"></dd>
        <dt>Attn</dt><dd data-qp="attn"></dd>
        <dt>Address</dt><dd data-qp="address"></dd>
        <dt>Country / City</dt><dd data-qp="country_city"></dd>
        <dt>VAT no.</dt><dd data-qp="vat_no"></dd>
      </dl>
    </div>
    <div>
      <h2>Quotation details</h2>
      <dl>
        <dt>Date</dt><dd>{{ now()->format('d/m/Y') }}</dd>
        <dt>Valid until</dt><dd>{{ now()->addDays(7)->format('d/m/Y') }}</dd>
        <dt>Ref No</dt><dd>Draft (until sent)</dd>
        <dt>Event / Exhibition</dt><dd data-qp="event_name"></dd>
        <dt>Event Date</dt><dd data-qp="event_date"></dd>
        <dt>Expected Delivery</dt><dd data-qp="delivery_date"></dd>
      </dl>
    </div>
  </section>

  <table class="qp-items">
    <thead>
      <tr><th>#</th><th colspan="2">Description</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr>
    </thead>
    <tbody>
      @foreach($items as $item)
      <tr>
        <td class="qp-n">{{ $loop->iteration }}</td>
        <td class="qp-img">@if($item->image_url)<img src="{{ $item->image_url }}" alt="" onerror="this.remove()">@endif</td>
        <td class="qp-desc">
          <strong>{{ $item->name }}</strong>
          <span>SKU: {{ $item->modelno ?? 'N/A' }}</span>
          @if(count($item->color_options))
          {{-- The chosen colour as a swatch; the name stays for screen readers --}}
          <span class="qp-color">Colour:
            @if($item->color && preg_match('/^#[0-9a-f]{3,8}$/i', $item->color))
              <i class="qp-swatch" style="background: {{ $item->color }}" title="{{ ucfirst($item->color_options[$item->color] ?? strtoupper($item->color)) }}" role="img" aria-label="{{ ucfirst($item->color_options[$item->color] ?? strtoupper($item->color)) }}"></i>
            @else
              Not chosen
            @endif
          </span>
          @endif
          @if($item->has_techniques)
          <span>Printing Technique: {{ $item->printing_technique ?: 'Not chosen' }}</span>
          @endif
          <span>Sample requested: {{ $item->sample_requested ? 'Yes' : 'No' }}</span>
        </td>
        <td class="qp-num">{{ number_format($item->quantity) }}</td>
        <td class="qp-num">AED {{ number_format($item->price, 2) }}</td>
        <td class="qp-num">AED {{ number_format($item->price * $item->quantity, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <div class="qp-bottom">
    <div class="qp-terms">
      <h2>Notes</h2>
      <ul>
        <li>The above quote is based on the quantity mentioned; the price will vary if the quantity is changed.</li>
        <li>Proposal validity 7 days from the date of issue.</li>
        <li>Proposed items are available in stock on the date the order is generated.</li>
        <li>Free delivery in Dubai. Delivery to Abu Dhabi, Al Ain and Fujairah is AED 350; Umm Al Quwain and Ras Al Khaimah AED 200; Sharjah and Ajman AED 150.</li>
      </ul>
      <h2>Payment Terms</h2>
      <ul>
        <li>Payment in favour of Silver Pixelz Events LLC.</li>
        <li>LPO in the name of Silver Pixelz Events LLC.</li>
        <li>100% payment against delivery.</li>
      </ul>
    </div>
    <table class="qp-totals">
      <tr><th>Sub Total</th><td>AED {{ number_format($subtotal, 2) }}</td></tr>
      <tr><th>Discount</th><td>Free</td></tr>
      <tr><th>Shipping</th><td>Free</td></tr>
      <tr><th>VAT {{ $taxPercent }}%</th><td>AED {{ number_format($tax, 2) }}</td></tr>
      <tr class="qp-grand"><th>Total</th><td>AED {{ number_format($total, 2) }}</td></tr>
    </table>
  </div>

  <div class="qp-foot">
    <span>Thank you, More Than Giftz Sales Team</span>
    <span>{{ config('company.website') }} &middot; {{ config('company.enquiry_email') }} &middot; {{ config('company.whatsapp') }}</span>
  </div>
</div>
