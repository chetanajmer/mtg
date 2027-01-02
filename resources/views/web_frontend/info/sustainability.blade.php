@extends('web_frontend.layouts.app')

@section('title', 'Sustainability | More Than Giftz')
@section('meta')
  <meta name="description" content="Sustainable corporate gifts in recycled PET, bamboo, cork, wheatstraw, recycled paper, cactus leather and more from More Than Giftz.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/about-page.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/about-page.css')) }}">
@endsection

@php
  // Each material links to a search for it; the search word is the material's first word list entry
  $searchWord = function ($label) {
    $words = \App\Http\Controllers\Frontend\StoreCategoryController::MATERIALS[$label] ?? [];
    return $words[0] ?? $label;
  };
  // With a banner (admin: Banners > Page Banners) the title, text and button are on it; without one they are the first section
  $pageBanner = rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
  $bannerWhole = true; // the strip has the same size as on every page; the picture is shown whole inside it, so its top and bottom are not cut
@endphp
@if($pageBanner)
@section('banner_text')
  @include('web_frontend.info._sustainability-hero-text')
@endsection
@endif

@section('content')
{{-- Same design as About Us (about-page.css) --}}
@if(!$pageBanner)
<section class="ab-hero">
  <div class="container">
    @include('web_frontend.info._sustainability-hero-text')
  </div>
</section>
@endif

<section class="ab-section">
  <div class="container">
    <h2 style="margin-bottom:24px">Our Sustainability Pillars</h2>
    <div class="row g-3">
      <div class="col-sm-6 col-lg-3">
        <div class="ab-card"><i class="bi bi-recycle" aria-hidden="true"></i><h3>Conscious Materials</h3>
          <p>Recycled, renewable and plant-based materials such as rPET, bamboo, cork and wheatstraw, in place of new plastic.</p></div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="ab-card"><i class="bi bi-hourglass-split" aria-hidden="true"></i><h3>Built to Last</h3>
          <p>Useful, good-quality gifts that people keep using, so fewer end up thrown away.</p></div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="ab-card"><i class="bi bi-box-seam" aria-hidden="true"></i><h3>Smarter Packing</h3>
          <p>Recycled-paper and minimal packaging options, with consolidated bulk deliveries across the UAE &amp; GCC.</p></div>
      </div>
      <div class="col-sm-6 col-lg-3">
        <div class="ab-card"><i class="bi bi-people" aria-hidden="true"></i><h3>People &amp; Transparency</h3>
          <p>Clear material details on every product, and honest advice on which option fits your goals and budget.</p></div>
      </div>
    </div>
  </div>
</section>

<section class="ab-section" id="ipMaterials" style="scroll-margin-top:110px">
  <div class="container">
    <h2>Lower-Impact Materials</h2>
    <p class="ab-lead">Choose a material to see the gifts we offer in it. On every category page you can also filter products by material.</p>
    <div class="ab-links">
      @foreach($materials as $material)
        <a class="ab-link" href="{{ url('search') . '?' . http_build_query(['q' => $searchWord($material)]) }}"><i class="bi bi-tree" aria-hidden="true"></i> {{ $material }}</a>
      @endforeach
    </div>
  </div>
</section>

<section class="ab-section">
  <div class="container">
    <h2 style="margin-bottom:24px">How We Help You Gift Sustainably</h2>
    <ol class="ab-steps is-four">
      <li><strong>Share your goal</strong><span>Tell us your budget, quantity and the message you want your gift to send.</span></li>
      <li><strong>Pick the material</strong><span>We suggest recycled or natural options that suit the product and your brand.</span></li>
      <li><strong>Brand it right</strong><span>Methods like laser engraving and debossing add your logo with little or no ink.</span></li>
      <li><strong>Deliver smarter</strong><span>Bulk, consolidated delivery to your office or event venue.</span></li>
    </ol>
  </div>
</section>

<section class="ab-section">
  <div class="container">
    <div class="ab-cta">
      <div>
        <h2>Planning an eco-friendly gifting campaign?</h2>
        <p>Our team will put together sustainable options within your budget.</p>
      </div>
      <div>
        <a href="{{ route('custom-order.create') }}" class="ab-btn ab-btn-light">Request a Quote</a>
        <a href="{{ url('corporate-gifting-budget-planner') }}" class="ab-btn ab-btn-light">Budget Planner</a>
      </div>
    </div>
  </div>
</section>
@endsection
