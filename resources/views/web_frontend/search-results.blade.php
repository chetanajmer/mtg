@extends('web_frontend.layouts.home')

@php
  // An empty search (no words, no product list) asks what to look for instead of reporting "nothing matched"
  $emptySearch = $query === '' && !$keep;
  $plainUrl = route('home.search', $keep);
@endphp

@section('title', ($query !== '' ? $query . ' | ' : '') . 'Search | More Than Giftz')
@section('meta')
  <meta name="robots" content="noindex">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/category.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/category.css')) }}">
@endsection

@section('content')
{{-- Laid out like the category pages: a heading band, then filters, sort, view and the product cards --}}
<main id="homePage" class="cp-page">
  <section class="cp-hero cp-hero-search">
    <div class="cp-hero-text">
      <nav class="cp-crumbs" aria-label="Breadcrumb">
        <a href="{{ url('/') }}"><i class="bi bi-house-door" aria-hidden="true"></i> Home</a>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <strong aria-current="page">{{ $query !== '' ? 'Search' : $heading }}</strong>
      </nav>
      <h1>{{ $heading }}</h1>
      {{-- Same look as the header search; on this page the header's Search button jumps here (home.js) --}}
      <form class="mh-search mh-results-search" id="resultsSearch" action="{{ route('home.search') }}" method="get" role="search">
        <input type="search" name="q" value="{{ $query }}" placeholder="Search gifts, e.g. bottles, notebooks..." aria-label="Search products" maxlength="100" required>
        <button type="submit" class="mh-search-go" aria-label="Search"><i class="bi bi-search"></i></button>
      </form>
    </div>
  </section>

  @component('web_frontend.partials.product-listing', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']) + ['formAction' => route('home.search'), 'plainUrl' => $plainUrl])
    @slot('empty')
      @if($anyFilter)
        <div class="cp-empty">
          <h2>No products match these filters</h2>
          <p>Try removing a filter, or tell us what you have in mind and we'll find it for you.</p>
          <a class="cp-btn" href="{{ $plainUrl }}">Clear filters</a>
          <a class="cp-btn cp-btn-dark" href="{{ route('custom-order.create') }}">Request a Quote</a>
        </div>
      @else
        <div class="mh-no-results">
          <span class="mh-no-results-icon"><i class="bi bi-search"></i></span>
          @if($emptySearch)
            <h2>What are you looking for?</h2>
            <p>Type a product, occasion or material in the search above, or start with one of these.</p>
          @else
            <h2>No gifts matched{!! $query !== '' ? ' &ldquo;' . e($query) . '&rdquo;' : '' !!}</h2>
            <p>Check the spelling or try a simpler word. You could also start with one of these.</p>
          @endif
          <div class="mh-no-results-picks" aria-label="Popular searches">
            <span>Popular searches</span>
            @foreach(['Bottles' => 'bottle', 'Notebooks' => 'notebook', 'Mugs' => 'mug', 'Pens' => 'pen', 'Bags' => 'bag', 'Power banks' => 'power bank'] as $label => $word)
              <a href="{{ route('home.search', ['q' => $word]) }}">{{ $label }}</a>
            @endforeach
          </div>
          <div class="mh-no-results-actions">
            <a href="{{ route('planner.index') }}" class="primary"><i class="bi bi-magic"></i> Plan with the Budget Planner</a>
            <a href="{{ url('contactus') }}"><i class="bi bi-chat-dots"></i> Talk to our team</a>
          </div>
        </div>
      @endif
    @endslot
  @endcomponent

  <div class="mh-toast" id="homeToast" role="status" hidden></div>
</main>
@endsection

@section('scripts')
@stack('listing-scripts')
@endsection
