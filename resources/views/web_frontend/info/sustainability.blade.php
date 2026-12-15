@extends('web_frontend.layouts.app')

@section('title', 'Sustainability | More Than Giftz')
@section('meta')
  <meta name="description" content="Sustainable corporate gifts in recycled PET, bamboo, cork, wheatstraw, recycled paper, cactus leather and more from More Than Giftz.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@php
  // Each material links to a search for it; the search word is the material's first word list entry
  $searchWord = function ($label) {
    $words = \App\Http\Controllers\Frontend\StoreCategoryController::MATERIALS[$label] ?? [];
    return $words[0] ?? $label;
  };
@endphp

@section('content')
<main class="ip-page">
  <section class="ip-hero">
    <span class="ip-eyebrow"><i class="bi bi-tree" aria-hidden="true"></i> Sustainability</span>
    <h1>Shaping the future of corporate gifting</h1>
    <p>A gift says something about the company that gives it. We help you choose gifts made from lower-impact materials, built to be used for years, so your brand shows care for people and the planet.</p>
    <div class="ip-actions">
      <a class="ip-btn is-gold" href="#ipMaterials"><i class="bi bi-recycle" aria-hidden="true"></i> Explore eco materials</a>
    </div>
  </section>

  <section class="ip-section" aria-labelledby="ipPillars">
    <div class="ip-head"><h2 id="ipPillars">Our Sustainability Pillars</h2><span class="ip-head-line" aria-hidden="true"></span></div>
    <div class="ip-grid">
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-recycle" aria-hidden="true"></i></span><h3>Conscious Materials</h3><p>Recycled, renewable and plant-based materials such as rPET, bamboo, cork and wheatstraw, in place of new plastic.</p></div>
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span><h3>Built to Last</h3><p>Useful, good-quality gifts that people keep using, so fewer end up thrown away.</p></div>
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><h3>Smarter Packing</h3><p>Recycled-paper and minimal packaging options, with consolidated bulk deliveries across the UAE &amp; GCC.</p></div>
      <div class="ip-card"><span class="ip-icon"><i class="bi bi-people" aria-hidden="true"></i></span><h3>People &amp; Transparency</h3><p>Clear material details on every product, and honest advice on which option fits your goals and budget.</p></div>
    </div>
  </section>

  <section class="ip-section is-cream" id="ipMaterials" aria-labelledby="ipMaterialsTitle">
    <div class="ip-head"><h2 id="ipMaterialsTitle">Lower-Impact Materials</h2><span class="ip-head-line" aria-hidden="true"></span></div>
    <p class="ip-lead" style="margin-bottom:18px;">Choose a material to see the gifts we offer in it. On every category page you can also filter products by material.</p>
    <div class="ip-materials">
      @foreach($materials as $material)
        <a class="ip-material" href="{{ url('search') . '?' . http_build_query(['q' => $searchWord($material)]) }}"><i class="bi bi-tree" aria-hidden="true"></i> {{ $material }}</a>
      @endforeach
    </div>
  </section>

  <section class="ip-section" aria-labelledby="ipHow">
    <div class="ip-head"><h2 id="ipHow">How We Help You Gift Sustainably</h2><span class="ip-head-line" aria-hidden="true"></span></div>
    <ol class="ip-steps" style="margin:0;padding:0;">
      <li><strong>Share your goal</strong>Tell us your budget, quantity and the message you want your gift to send.</li>
      <li><strong>Pick the material</strong>We suggest recycled or natural options that suit the product and your brand.</li>
      <li><strong>Brand it right</strong>Methods like laser engraving and debossing add your logo with little or no ink.</li>
      <li><strong>Deliver smarter</strong>Bulk, consolidated delivery to your office or event venue.</li>
    </ol>
  </section>

  <section class="ip-cta">
    <div>
      <h2>Planning an eco-friendly gifting campaign?</h2>
      <p>Our team will put together sustainable options within your budget.</p>
    </div>
    <div class="ip-actions">
      <a class="ip-btn is-gold" href="{{ route('custom-order.create') }}"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Request a Quote</a>
      <a class="ip-btn is-ghost" href="{{ url('corporate-gifting-budget-planner') }}">Budget Planner</a>
    </div>
  </section>
</main>
@endsection
