{{-- One category product carousel on the home page ($section from HomepageController::categorySections, $n its number),
     laid out like New Arrivals and Featured Products. Admin: Categories list > "Home Section" switch (at most 3). --}}
@php
  $category = $section->category;
  $name = 'catSection' . $n;
@endphp
<section class="mh-section mh-arrivals mh-catsec" aria-labelledby="{{ $name }}Title">
  <div class="mh-arrivals-head">
    <div>
      <span class="mh-kicker">Shop by Category</span>
      <h2 class="mh-title" id="{{ $name }}Title">{{ $category->catname }}</h2>
    </div>
    <a href="{{ url('category/' . $category->slug) }}" class="mh-view-all">View All {{ $category->catname }} <i class="bi bi-arrow-right"></i></a>
  </div>
  <div class="mh-carousel">
    <button type="button" class="mh-arrow mh-arrow-prev" id="{{ $name }}Prev" aria-label="Previous products"><i class="bi bi-chevron-left"></i></button>
    <div class="mh-track" id="{{ $name }}Track" data-home-carousel="{{ $name }}" aria-label="{{ $category->catname }} products">
      @foreach($section->products as $product)
        @include('web_frontend.partials.home-product-card', ['product' => $product])
      @endforeach
    </div>
    <button type="button" class="mh-arrow mh-arrow-next" id="{{ $name }}Next" aria-label="Next products"><i class="bi bi-chevron-right"></i></button>
  </div>
  <div class="mh-dots" id="{{ $name }}Dots"></div>
</section>
