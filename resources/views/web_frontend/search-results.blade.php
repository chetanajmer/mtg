@extends('web_frontend.layouts.home')

@section('title', ($query !== '' ? $query . ' | ' : '') . 'Search | More Than Giftz')
@section('meta')
  <meta name="robots" content="noindex">
@endsection

@section('content')
<main id="homePage">
  <section class="mh-section mh-results">
    <div class="mh-results-head">
    {{-- Same look as the header search; on this page the header's Search button jumps here (home.js) --}}
    <form class="mh-search mh-results-search" id="resultsSearch" action="{{ route('home.search') }}" method="get" role="search">
      <input type="search" name="q" value="{{ $query }}" placeholder="Search gifts, e.g. bottles, notebooks..." aria-label="Search products" maxlength="100" required>
      <button type="submit" class="mh-search-go" aria-label="Search"><i class="bi bi-search"></i></button>
    </form>
    @php
      // An empty search (no words, no product list) asks what to look for instead of reporting "nothing matched"
      $emptySearch = $query === '' && $products->total() === 0;
    @endphp
    <h1>{{ $heading }}</h1>
    @unless($emptySearch)
      <p class="mh-results-count">{{ $products->total() }} {{ $products->total() === 1 ? 'product' : 'products' }}</p>
    @endunless
    </div>
    @if($products->count())
      <div class="mh-results-grid">
        @foreach($products as $product)
          @include('web_frontend.partials.home-product-card', ['product' => $product])
        @endforeach
      </div>
      @if($products->hasPages())
      <div class="mh-pagination">
        @if($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}"><i class="bi bi-arrow-left"></i> Previous</a>@endif
        @if($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">Next <i class="bi bi-arrow-right"></i></a>@endif
      </div>
      @endif
    @else
      <div class="mh-no-results">
        <span class="mh-no-results-icon"><i class="bi bi-search"></i></span>
        @if($emptySearch)
          <h2>What are you looking for?</h2>
          <p>Type a product, occasion or material in the search above, or start with one of these.</p>
        @else
          <h2>No gifts matched &ldquo;{{ $query }}&rdquo;</h2>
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
  </section>
  <div class="mh-toast" id="homeToast" role="status" hidden></div>
</main>
@endsection
