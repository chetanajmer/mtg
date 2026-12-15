@extends('web_frontend.layouts.app')

@section('title', 'Our Brands | More Than Giftz')
@section('meta')
  <meta name="description" content="Browse corporate gifts by brand at More Than Giftz.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@section('content')
<main class="ip-page">
  <section class="ip-hero">
    <span class="ip-eyebrow"><i class="bi bi-award" aria-hidden="true"></i> Our Brands</span>
    <h1>Brands that make every gift count</h1>
    <p>A great brand sparks joy, says thank you and builds trust. Browse our gifts by brand and find the right match for your team, clients and events.</p>
  </section>

  <section class="ip-section" aria-labelledby="ipBrands">
    <div class="ip-head"><h2 id="ipBrands">Shop by Brand</h2><span class="ip-head-line" aria-hidden="true"></span></div>
    @if($brands->isEmpty())
      <p class="ip-lead ip-muted">Brands are coming soon.</p>
    @else
      <div class="ip-grid">
        @foreach($brands as $brand)
          @php
            $name = trim($brand->name);
            $count = $counts[mb_strtolower($name)] ?? 0;
            $picture = $brand->image && is_file(public_path('upload/branding_options/' . $brand->image)) ? asset('upload/branding_options/' . $brand->image) : null;
          @endphp
          <article class="ip-card">
            <div class="ip-brand-logo">
              @if($picture)<img src="{{ $picture }}" alt="{{ $name }}" loading="lazy">@else<span aria-hidden="true">{{ mb_strtoupper(mb_substr($name, 0, 1)) }}</span>@endif
            </div>
            <h3>{{ $name }}</h3>
            <p>{{ $count ? $count . ' ' . ($count === 1 ? 'product' : 'products') . ' in our catalog' : 'New products coming soon' }}</p>
            @if($count)
              <a class="ip-card-link" href="{{ url('search') . '?' . http_build_query(['list' => 'all', 'brand' => [$name]]) }}">See selection <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
            @endif
          </article>
        @endforeach
      </div>
    @endif
  </section>

  <section class="ip-cta">
    <div>
      <h2>Looking for a specific brand?</h2>
      <p>Tell us the brand and quantity you need. We will source it and brand it with your logo.</p>
    </div>
    <div class="ip-actions">
      <a class="ip-btn is-gold" href="{{ route('custom-order.create') }}"><i class="bi bi-file-earmark-text" aria-hidden="true"></i> Request a Quote</a>
      <a class="ip-btn is-ghost" href="{{ url('search?list=all') }}">All Products</a>
    </div>
  </section>
</main>
@endsection
