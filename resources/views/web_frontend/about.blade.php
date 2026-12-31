@extends('web_frontend.layouts.app')

@section('title', 'About Us | More Than Giftz')
@section('meta')
  <meta name="description" content="More Than Giftz helps UAE companies choose, brand and deliver corporate gifts for their teams, clients and events, with design approval, volume pricing and online order tracking.">
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/about-page.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/about-page.css')) }}">
@endsection

@php
  // With a banner (admin: Banners > Page Banners) the title, text and buttons are on it; without one they are the first section
  $pageBanner = rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
@endphp
@if($pageBanner)
@section('banner_text')
        @if($content['hero_eyebrow'])<span class="ab-eyebrow">{{ $content['hero_eyebrow'] }}</span>@endif
        <h1>{{ $content['hero_title'] }}</h1>
        <p>{{ $content['hero_text'] }}</p>
        <a href="{{ url('/') }}#categories" class="ab-btn ab-btn-dark">Browse products <i class="bi bi-arrow-right"></i></a>
        <a href="{{ route('custom-order.create') }}" class="ab-btn ab-btn-light">Request a quote</a>
@endsection
@endif

@section('content')
@php
  $company = config('company');
  $c = $content;
  $categoryCount = $categories->count();
  $heroImage = !empty($c['hero_image']) && is_file(public_path('upload/pages/' . $c['hero_image'])) ? asset('upload/pages/' . rawurlencode($c['hero_image'])) : null;
  $cardIcons = ['bi-gift', 'bi-brush', 'bi-tags', 'bi-people'];
@endphp

@if(!$pageBanner)
<section class="ab-hero">
  <div class="container">
    <div class="{{ $heroImage ? 'ab-hero-grid' : '' }}">
      <div>
        @if($c['hero_eyebrow'])<span class="ab-eyebrow">{{ $c['hero_eyebrow'] }}</span>@endif
        <h1>{{ $c['hero_title'] }}</h1>
        <p>{{ $c['hero_text'] }}</p>
        <a href="{{ url('/') }}#categories" class="ab-btn ab-btn-dark">Browse products <i class="bi bi-arrow-right"></i></a>
        <a href="{{ route('custom-order.create') }}" class="ab-btn ab-btn-light">Request a quote</a>
      </div>
      @if($heroImage)
        <div class="ab-hero-img"><img src="{{ $heroImage }}" alt=""></div>
      @endif
    </div>
  </div>
</section>
@endif

<section class="ab-section">
  <div class="container">
    <h2>{{ $c['what_title'] }}</h2>
    @if($c['what_intro'])<p class="ab-lead">{{ $c['what_intro'] }}</p>@endif
    <div class="row g-3">
      @foreach($c['cards'] as $i => $card)
        <div class="col-sm-6 col-lg-3">
          <div class="ab-card"><i class="bi {{ $cardIcons[$i] ?? 'bi-star' }}"></i><h3>{{ $card['title'] }}</h3>
            <p>{{ str_replace(':categories', $categoryCount, $card['text']) }}</p></div>
        </div>
      @endforeach
    </div>
  </div>
</section>

<section class="ab-section" id="how-it-works">
  <div class="container">
    <h2>{{ $c['steps_title'] }}</h2>
    @if($c['steps_intro'])<p class="ab-lead">{{ $c['steps_intro'] }}</p>@endif
    <ol class="ab-steps">
      @foreach($steps as $n => $step)
        @if(isset($c['steps'][$n]))
          <li><strong>{{ $step['customer'] }}</strong><span>{{ $c['steps'][$n] }}</span></li>
        @endif
      @endforeach
    </ol>
  </div>
</section>

@if($categories->isNotEmpty())
<section class="ab-section">
  <div class="container">
    <h2>{{ $c['categories_title'] }}</h2>
    @if($c['categories_intro'])<p class="ab-lead">{{ $c['categories_intro'] }}</p>@endif
    <div class="row g-3">
      @foreach($categories as $category)
        <div class="col-6 col-md-4 col-lg-3">
          <a href="{{ url('category/' . $category->slug) }}" class="ab-tile">
            <div class="ab-tile-img">
              @if($category->picture)
                <img src="{{ $category->picture }}" alt="{{ $category->catname }}" loading="lazy">
              @else
                <i class="bi bi-gift"></i>
              @endif
            </div>
            <strong>{{ $category->catname }}</strong>
          </a>
        </div>
      @endforeach
    </div>
  </div>
</section>
@endif

<section class="ab-section">
  <div class="container">
    <h2>{{ $c['why_title'] }}</h2>
    @if($c['why_intro'])<p class="ab-lead">{{ $c['why_intro'] }}</p>@endif
    <ul class="ab-list">
      @foreach($c['points'] as $point)
        <li><i class="bi bi-check-circle-fill"></i><span><strong>{{ $point['title'] }}</strong> {{ $point['text'] }}</span></li>
      @endforeach
    </ul>
  </div>
</section>

<section class="ab-section">
  <div class="container">
    <div class="ab-cta">
      <div>
        <h2>{{ $c['cta_title'] }}</h2>
        @if($c['cta_text'])<p>{{ $c['cta_text'] }}</p>@endif
        <div class="ab-cta-contact">
          @if(!empty($company['phone']))<a href="tel:{{ preg_replace('/[^0-9+]/', '', $company['phone']) }}"><i class="bi bi-telephone"></i> {{ $company['phone'] }}</a>@endif
          @if(config('company.email'))<a href="mailto:{{ config('company.email') }}"><i class="bi bi-envelope"></i> {{ config('company.email') }}</a>@endif
          @if(!empty($company['address']))<span><i class="bi bi-geo-alt"></i> {{ $company['address'] }}</span>@endif
        </div>
      </div>
      <div>
        <a href="{{ route('custom-order.create') }}" class="ab-btn ab-btn-light">Request a quote</a>
        <a href="{{ url('contactus') }}" class="ab-btn ab-btn-light">Contact us</a>
      </div>
    </div>
  </div>
</section>
@endsection
