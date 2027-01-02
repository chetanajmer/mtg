@extends('web_frontend.layouts.app')

@section('title', 'Frequently Asked Questions | More Than Giftz')
@section('meta')
  <meta name="description" content="Answers about minimum order quantities, pricing, branding, artwork, samples, delivery across the UAE & GCC, payment and returns at More Than Giftz.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@php
  // Questions from the client's brief, in their groups. Answers are HTML (written here, not by visitors).
  $groups = [
    ['orders', 'Orders, Minimums & Pricing', 'bi-receipt', [
      ['What is your Minimum Order Quantity (MOQ)?', '<p>Most catalog items start at an MOQ of 20 units, as displayed on each product page. For bespoke custom-manufactured items, custom packaging, or specific retail brands, MOQs may vary between 50 and 100 units. Need a smaller urgent batch? Reach out to our team—we will recommend ready-stock options that fit your quantity.</p>'],
      ['Are the prices shown on the website final, and do they include branding and VAT?', '<p>Listed unit prices reflect base product pricing in AED (excluding 5% UAE VAT and custom logo branding unless stated otherwise). Because branding costs depend on your chosen technique, number of logo colors, and imprint locations, we provide an itemized formal quotation confirming exact unit pricing, branding setup, packaging, and delivery before you place your order.</p>'],
      ['Do you offer volume discounts for bulk corporate orders?', '<p>Yes. We offer tiered volume pricing across our entire catalog—the higher your order quantity, the lower the unit and branding cost per piece. Corporate buyers with recurring annual needs can also enroll in our <a href="' . url('annual-corporate-membership') . '">Annual Contract / Membership</a> program for locked-in preferential pricing and priority stock allocation.</p>'],
      ['How can I request a quote or build a gift set within my budget?', '<p>You can use our AI Gift Assistant or <a href="' . url('corporate-gifting-budget-planner') . '">Budget Planner</a> (filtering by Under AED 1–10, AED 10–50, or Above AED 50), save items to a Collection, and submit an enquiry directly online—or email your brief (product codes, quantity, logo file, and delivery date) to <a href="mailto:' . e(config('company.email')) . '">' . e(config('company.email')) . '</a>.</p>'],
    ]],
    ['branding', 'Custom Branding & Artwork', 'bi-brush', [
      ['Which branding methods do you offer?', '<p>We offer seven in-house and specialist branding techniques: Laser Engraving, UV Printing, UV DTF, Embroidery, Heat Transfer, Debossing (Blind &amp; Foil), and Pad Printing. Our team selects the optimal method based on your product material and logo complexity. <a href="' . url('branding-methods') . '">Compare the branding methods</a>.</p>'],
      ['What file format do I need to send for my company logo?', '<p>For the sharpest results, send vector artwork in AI, EPS, SVG, or vector PDF format along with your Pantone (PMS) color codes. If you only have a high-resolution PNG or JPEG (300 DPI), our graphic team can review or redraw it into a print-ready vector file for you.</p>'],
      ['Will I see a sample or mockup before bulk production starts?', '<p>Yes, always. Every order includes a free digital mockup showing exact logo scale, placement, and colors for your written approval prior to production. If you require a physical pre-production sample (plain or branded), we can arrange one prior to full-batch execution.</p>'],
      ['Can I personalize each gift with individual recipient names?', '<p>Yes. Using Laser Engraving or UV Printing, we can add individual employee, speaker, or VIP names onto bottles, pens, notebooks, and awards—ideal for employee onboarding kits, executive gifting, and gala trophies.</p>'],
    ]],
    ['delivery', 'Delivery, Turnaround & GCC Shipping', 'bi-truck', [
      ['How fast is production and delivery in the UAE?', '<p><strong>Ready-Stock Unbranded Items:</strong> Typically dispatched within 1–2 business days across Dubai, Abu Dhabi, Sharjah, and the Northern Emirates.</p><p><strong>Custom Branded Orders:</strong> Standard production takes 3–7 business days after digital mockup approval and advance payment, depending on order volume and branding technique.</p><p><strong>Urgent Event Deadlines:</strong> Have an upcoming exhibition at DWTC or ADNEC? Let us know your event date—we offer express rush production on select ready-stock items.</p>'],
      ['Do you deliver outside the UAE?', '<p>Yes. In addition to all seven Emirates in the UAE, we regularly ship corporate orders across the GCC (Saudi Arabia, Oman, Kuwait, Qatar, and Bahrain) as well as international destinations including India and the United States.</p>'],
      ['Can you deliver to multiple addresses or directly to our event venue?', '<p>Yes. We can deliver consolidated bulk shipments to your office, directly to exhibition halls and hotels across the UAE, or coordinate multi-location distribution upon request.</p>'],
    ]],
    ['payment', 'Payment, Accounts & Support', 'bi-credit-card', [
      ['What payment methods do you accept?', '<p>We accept Corporate Bank Transfers and Visa / Debit &amp; Credit Cards. Payment terms are outlined clearly on your official quotation and tax invoice.</p>'],
      ['How do I track my order?', '<p>Once your order is confirmed, you can monitor real-time status updates anytime through our <a href="' . url('track-order') . '">Track Your Order</a> tool using your Invoice Number, or log in to your Customer Portal.</p>'],
      ['What is your return or replacement policy for branded items?', '<p>Because custom-branded products are personalized specifically with your company logo, they cannot be returned unless there is a manufacturing defect, transit damage, or branding error on our part. All claims must be reported within 48 hours of delivery with photo documentation so we can promptly replace or rectify the affected units.</p>'],
    ]],
  ];
  $schema = [];
  foreach ($groups as [, , , $items]) {
    foreach ($items as [$q, $a]) {
      $schema[] = ['@type' => 'Question', 'name' => $q, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => trim(preg_replace('/\s+/', ' ', strip_tags($a)))]];
    }
  }
  // With a banner (admin: Banners > Page Banners) the title and text are on it; without one they are in the dark box
  $pageBanner = rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
  $hero = [
    'title' => 'Frequently Asked Questions',
    'intro' => 'Everything you need to know about ordering, branding, pricing, samples, and delivery across the UAE & GCC.',
  ];
@endphp

@if($pageBanner)
@section('banner_text')
  @include('web_frontend.info._hero-text', $hero)
@endsection
@endif

@section('content')
<main class="ip-page">
  @if(!$pageBanner)
  <section class="ip-hero">
    @include('web_frontend.info._hero-text', $hero)
  </section>
  @endif

  <section class="ip-section">
    <div class="ip-faq-layout">
      <nav class="ip-faq-nav" aria-label="FAQ topics">
        @foreach($groups as [$id, $title])
          <a href="#faq-{{ $id }}">{{ $title }}</a>
        @endforeach
      </nav>
      <div>
        @foreach($groups as $g => [$id, $title, $icon, $items])
          <div class="ip-faq-group" id="faq-{{ $id }}">
            <h2><i class="bi {{ $icon }}" aria-hidden="true"></i> {{ $title }}</h2>
            @foreach($items as $i => [$q, $a])
              <details class="ip-faq" @if($g === 0 && $i === 0) open @endif>
                <summary>{{ $q }}</summary>
                <div class="ip-faq-body">{!! $a !!}</div>
              </details>
            @endforeach
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <section class="ip-section is-cream" aria-labelledby="ipStill">
    <div class="ip-head"><h2 id="ipStill">Still have a question?</h2><span class="ip-head-line" aria-hidden="true"></span></div>
    <p class="ip-lead" style="margin-bottom:18px;">Contact our corporate gifting specialists by email, phone, or message us directly on WhatsApp.</p>
    @include('web_frontend.info._contact')
  </section>
</main>
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $schema], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
@endsection
