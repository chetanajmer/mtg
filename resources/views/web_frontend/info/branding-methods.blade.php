@extends('web_frontend.layouts.app')

@section('title', 'Custom Corporate Branding Methods | More Than Giftz')
@section('meta')
  <meta name="description" content="Laser engraving, UV printing, UV DTF, embroidery, heat transfer, debossing and pad printing: find the right logo branding method for every corporate gift.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@php
  // The seven methods from the brief: best materials, colour capability, finish. A picture shows when the
  // Branding Options admin page has one under the same name.
  $methods = [
    ['UV DTF', 'bi-stars', 'Curved bottles, glass, acrylic, metal, hard plastics, gift boxes', 'Full color (CMYK + White + Gloss Varnish)', 'Slightly raised, glossy 3D decal feel; no background film'],
    ['Embroidery', 'bi-scissors', 'Polo shirts, formal shirts, caps, jackets, backpacks, tote bags', 'Up to 12–15 thread colors per design', 'Textured, raised stitched thread; executive & durable'],
    ['Heat Transfer', 'bi-fire', 'Cotton & polyester T-shirts, sportswear, non-woven & canvas bags, aprons', 'Full color, gradients & photographic detail', 'Smooth, flexible matte or semi-gloss finish on fabric'],
    ['Laser Engraving', 'bi-lightning-charge', 'Stainless steel bottles, metal pens, wood, bamboo, crystal, leather', 'Single tone (reveals underlying material)', 'Permanent, etched recessed finish; zero ink, never peels'],
    ['UV Printing', 'bi-printer', 'Power banks, flat notebooks, acrylic awards, metal, rigid packaging', 'Full color (CMYK + White + Spot Gloss)', 'Crisp, vibrant, ink-cured directly onto flat/low-curve surfaces'],
    ['Debossing', 'bi-layers', 'Genuine leather, PU leather notebooks, folios, wallets, rigid gift boxes', 'Blind (no ink) or Metallic Foil (Gold/Silver)', 'Deep, tactile recessed impression pressed into the surface'],
    ['Pad Printing', 'bi-vector-pen', 'Pens, USB drives, mugs, stress balls, curved tech & odd-shaped items', '1 to 4 solid Pantone-matched spot colors', 'Smooth, clean ink transfer that conforms to curved surfaces'],
  ];

  // With a banner (admin: Banners > Page Banners) the title and text are on it; without one they are in the black box
  $pageBanner = rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
  $hero = [
    'icon' => 'bi-brush',
    'eyebrow' => 'Branding Methods',
    'title' => 'Custom Corporate Branding Methods',
    'intro' => 'Precision logo application engineered for every surface—from stainless steel drinkware and executive PU leather to apparel and bespoke gift boxes.',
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
    <p class="ip-lead">The right branding technique turns a standard corporate giveaway into a lasting brand asset. At More Than Giftz, we match your logo’s color complexity, order quantity, and product material to the ideal production method—ensuring sharp detail, color accuracy, and long-term durability across every piece.</p>
    <div class="ip-grid" style="margin-top:24px;">
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-palette" aria-hidden="true"></i></span><h3>Logo color complexity</h3><p>Single-tone marks, solid spot colors or full-color artwork with gradients each suit a different method.</p></div>
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-boxes" aria-hidden="true"></i></span><h3>Order quantity</h3><p>From personalized pieces with individual names to large event batches, we pick the method that fits your volume.</p></div>
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-gem" aria-hidden="true"></i></span><h3>Product material</h3><p>Metal, leather, fabric, glass or plastic: the surface decides which technique gives a sharp, durable result.</p></div>
    </div>
  </section>

  <section class="ip-section" aria-labelledby="ipMatrix">
    <div class="ip-head"><h2 id="ipMatrix">Quick Comparison Matrix: Which Branding Method Fits Your Product?</h2><span class="ip-head-line" aria-hidden="true"></span></div>
    <div class="ip-matrix-wrap">
      <table class="ip-matrix">
        <thead><tr><th scope="col">Branding Method</th><th scope="col">Best Materials &amp; Surfaces</th><th scope="col">Color Capability</th><th scope="col">Finish &amp; Feel</th></tr></thead>
        <tbody>
          @foreach($methods as [$name, $icon, $materials, $color, $finish])
            @php $picture = $pictures[mb_strtolower($name)] ?? null; @endphp
            <tr>
              <th scope="row">
                <span class="ip-method">@if($picture)<img src="{{ $picture }}" alt="" loading="lazy">@else<span class="ip-method-dot"><i class="bi {{ $icon }}" aria-hidden="true"></i></span>@endif {{ $name }}</span>
              </th>
              <td data-label="Best for">{{ $materials }}</td>
              <td data-label="Colors">{{ $color }}</td>
              <td data-label="Finish">{{ $finish }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>

  <section class="ip-cta">
    <div>
      <h2>Not sure which method suits your logo?</h2>
      <p>Send us your artwork and product choice. Our team recommends the best method and shares a free digital mockup before production.</p>
    </div>
    <div class="ip-actions">
      <a class="ip-btn is-gold" href="{{ route('custom-order.create') }}"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Request a Quote</a>
      <a class="ip-btn is-ghost" href="{{ url('faqs') }}">Read the FAQs</a>
    </div>
  </section>
</main>
@endsection
