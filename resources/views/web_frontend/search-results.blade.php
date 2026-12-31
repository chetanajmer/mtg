@extends('web_frontend.layouts.home')

@section('title', ($query !== '' ? $query . ' | ' : '') . 'Search | More Than Giftz')
@section('meta')
  <meta name="robots" content="noindex">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/category.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/category.css')) }}">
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
      $emptySearch = $query === '' && !$keep;
      $anyFilter = (bool) array_filter($chosen);
      // A filter is worth showing when it can narrow the results, or is already in use
      $shownFilters = array_filter($filters, function ($filter, $key) use ($chosen) {
          return count($filter[1]) > 1 || $chosen[$key];
      }, ARRAY_FILTER_USE_BOTH);
    @endphp
    <h1>{{ $heading }}</h1>
    @unless($emptySearch)
      <p class="mh-results-count">{{ $products->total() }} {{ $products->total() === 1 ? 'product' : 'products' }}{{ $note ? '. ' . $note : '' }}</p>
    @endunless
    </div>
    @if($shownFilters)
      {{-- Filters made from what this search found; any change reloads the results (script below) --}}
      <form class="sr-filters" id="searchFilters" action="{{ route('home.search') }}" method="get" aria-label="Filter the results">
        @foreach($keep as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
        @foreach($shownFilters as $key => [$label, $options, $multiple])
          <details class="sr-filter {{ $chosen[$key] ? 'is-on' : '' }}">
            <summary>{{ $label }}@if($chosen[$key])<span class="sr-filter-count">{{ count($chosen[$key]) }}</span>@endif <i class="bi bi-chevron-down" aria-hidden="true"></i></summary>
            <div class="sr-filter-menu">
              @unless($multiple)
                <label><input type="radio" name="{{ $key }}" value="" @unless($chosen[$key]) checked @endunless> Any {{ strtolower($label) }}</label>
              @endunless
              @foreach($options as $value => [$name, $count])
                <label>
                  <input type="{{ $multiple ? 'checkbox' : 'radio' }}" name="{{ $key }}{{ $multiple ? '[]' : '' }}" value="{{ $value }}" @if(in_array((string) $value, $chosen[$key], true)) checked @endif>
                  @if($key === 'color')<span class="cp-swatch" style="background: {{ $value }}"></span>@endif
                  <span>{{ $name }}</span> <small>{{ $count }}</small>
                </label>
              @endforeach
            </div>
          </details>
        @endforeach
        @if($anyFilter)
          <a class="sr-filters-clear" href="{{ route('home.search', $keep) }}">Clear filters</a>
        @endif
        <noscript><button type="submit">Apply</button></noscript>
      </form>
    @endif
    @if($products->count())
      {{-- The same product cards as the category pages --}}
      <div class="cp-grid sr-grid">
        @foreach($products as $product)
          @include('web_frontend.partials.category-product-card')
        @endforeach
      </div>
      @include('web_frontend.partials.pagination', ['paginator' => $products])
    @elseif($anyFilter)
      <div class="mh-no-results">
        <span class="mh-no-results-icon"><i class="bi bi-funnel"></i></span>
        <h2>No products match these filters</h2>
        <p>Try removing a filter to see more of what this search found.</p>
        <div class="mh-no-results-actions">
          <a href="{{ route('home.search', $keep) }}" class="primary">Clear filters</a>
        </div>
      </div>
    @else
      <div class="mh-no-results">
        <span class="mh-no-results-icon"><i class="bi bi-search"></i></span>
        @if($emptySearch)
          <h2>What are you looking for?</h2>
          <p>Type a product, occasion or material in the search above, or start with one of these.</p>
        @elseif($query === '' && isset($keep['image']))
          <h2>This product is not in our catalogue</h2>
          <p>Try a clear photo of just the product on a plain background, or type its name in the search above.</p>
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

@section('scripts')
<script>
  (function () {
    var form = document.getElementById('searchFilters');
    if (!form) { return; }
    form.addEventListener('change', function () {
      // Leaves "Any price" out of the address
      form.querySelectorAll('input[type="radio"][value=""]').forEach(function (radio) { radio.disabled = true; });
      form.submit();
    });
    // One menu open at a time; a click elsewhere closes it
    form.querySelectorAll('details').forEach(function (menu) {
      menu.addEventListener('toggle', function () {
        if (menu.open) {
          form.querySelectorAll('details[open]').forEach(function (other) { if (other !== menu) { other.open = false; } });
        }
      });
    });
    document.addEventListener('click', function (event) {
      if (!form.contains(event.target)) {
        form.querySelectorAll('details[open]').forEach(function (menu) { menu.open = false; });
      }
    });
  })();
</script>
@endsection
