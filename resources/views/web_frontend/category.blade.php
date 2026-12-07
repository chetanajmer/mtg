@extends('web_frontend.layouts.home')

@php
  $pageTitle = $currentSubcategory ? $currentSubcategory->catname : $category->catname;
  $lines = $design['lines'] ?? [$category->catname];
  $plainUrl = url('category/' . $category->slug) . ($currentSubcategory ? '?sub=' . urlencode($currentSubcategory->slug) : '');
@endphp

@section('title', $pageTitle . ' | Corporate Gifts | More Than Giftz')
@section('meta')
  <meta name="description" content="{{ $design['intro'] }}">
  <link rel="canonical" href="{{ $plainUrl }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/category.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/category.css')) }}">
@endsection

@section('content')
<main id="homePage" class="cp-page">
  <section class="cp-hero">
    @if($banner)
      <img class="cp-hero-banner" src="{{ $banner }}" alt="">
    @endif
    <div class="cp-hero-text">
      <nav class="cp-crumbs" aria-label="Breadcrumb">
        <a href="{{ url('/') }}"><i class="bi bi-house-door" aria-hidden="true"></i> Home</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span>Categories</span>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        @if($currentSubcategory)
          <a href="{{ url('category/' . $category->slug) }}">{{ $category->catname }}</a>
          <i class="bi bi-chevron-right" aria-hidden="true"></i>
        @endif
        <strong aria-current="page">{{ $pageTitle }}</strong>
      </nav>
      <h1>
        @foreach($lines as $line)
          <span class="cp-line">{!! preg_replace('/\{(.+?)\}/', '<span class="cp-gold">$1</span>', e($line)) !!}</span>
        @endforeach
      </h1>
      <p>{{ $design['intro'] }}</p>
    </div>
    <ul class="cp-highlights">
      @foreach($design['highlights'] as $highlight)
        <li><i class="bi {{ $highlight[0] }}" aria-hidden="true"></i> {{ $highlight[1] }}</li>
      @endforeach
    </ul>
  </section>

  @component('web_frontend.partials.product-listing', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']) + ['formAction' => url('category/' . $category->slug), 'keep' => $currentSubcategory ? ['sub' => $currentSubcategory->slug] : [], 'plainUrl' => $plainUrl])
    @slot('empty')
        <div class="cp-empty">
          @if($anyFilter)
            <h2>No products match these filters</h2>
            <p>Try removing a filter, or tell us what you have in mind and we'll find it for you.</p>
            <a class="cp-btn" href="{{ $plainUrl }}">Clear filters</a>
          @else
            <h2>This range is coming soon</h2>
            <p>We're still adding products here. Tell us what you need and we'll source it for you.</p>
          @endif
          <a class="cp-btn cp-btn-dark" href="{{ route('custom-order.create') }}">Request a Quote</a>
        </div>
    @endslot
  @endcomponent

  <div class="mh-toast" id="homeToast" role="status" hidden></div>
</main>
@endsection

@section('scripts')
@stack('listing-scripts')
@endsection
