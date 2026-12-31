@extends('web_frontend.layouts.home')

@section('title', 'More Than Giftz | Corporate Gifts in the UAE')
@section('meta')
  <meta name="description" content="Discover, compare and find the perfect corporate gifts. Branded gifts, bulk orders and custom logos for companies across the UAE and GCC.">
  @php
    // The top picture in a size that fits the screen, asked for at once instead of after home.css has loaded
    $heroPic = asset('web_frontend/assets/images/home/hero-office.webp');
    $heroSizes = [800 => resized_image_url($heroPic, 800), 1200 => resized_image_url($heroPic, 1200), 1600 => resized_image_url($heroPic, 1600)];
  @endphp
  {{-- Same screen widths as the rules below, so each screen downloads only one of them --}}
  <link rel="preload" as="image" fetchpriority="high" href="{{ $heroSizes[800] }}" media="(max-width: 767px)">
  <link rel="preload" as="image" fetchpriority="high" href="{{ $heroSizes[1200] }}" media="(min-width: 768px) and (max-width: 1199px)">
  <link rel="preload" as="image" fetchpriority="high" href="{{ $heroSizes[1600] }}" media="(min-width: 1200px)">
  <style>
    /* .mh-home in front so these win over home.css, which loads after this */
    .mh-home .mh-hero { background-image: url('{{ $heroSizes[1600] }}'); }
    @media (max-width: 1199px) { .mh-home .mh-hero { background-image: url('{{ $heroSizes[1200] }}'); } }
    @media (max-width: 767px) { .mh-home .mh-hero { background-image: url('{{ $heroSizes[800] }}'); } }
  </style>
@endsection

@section('content')
<main id="homePage" class="mh-home">

  <section class="mh-hero">
    <div class="mh-hero-center">
      <span class="mh-eyebrow">CORPORATE GIFTING SOLUTIONS</span>
      <h1>Where should we <em>begin?</em></h1>
      <p>Discover, compare and find the perfect corporate gifts with AI</p>
      {{-- Words and voice open the search results. A question ("Do you deliver to Oman?") goes to the AI assistant, for logged-in customers when it is set up --}}
      <form class="mh-search" action="{{ route('home.search') }}" method="get" role="search" @if(session('userid') && app(\App\Services\ShopAssistant::class)->enabled()) data-assistant="{{ route('assistant.ask') }}" @endif>
        <span class="mh-search-ai">Ai<i class="bi bi-stars"></i></span>
        <input type="search" id="homeSearch" name="q" placeholder="Ask anything related to Gifts..." aria-label="Ask anything related to gifts" maxlength="100" required>
        <button type="button" class="mh-search-tool" id="voiceSearch" aria-label="Search by voice"><i class="bi bi-mic"></i></button>
        <button type="button" class="mh-search-tool" data-photo-search aria-label="Search with a picture"><i class="bi bi-image"></i></button>
        <button type="submit" class="mh-search-go" aria-label="Search"><i class="bi bi-search"></i></button>
      </form>
      {{-- Search with a picture: sent as soon as one is picked (home.js) --}}
      <form id="homePhotoForm" action="{{ route('search.image') }}" method="post" enctype="multipart/form-data" hidden>
        @csrf
        <input type="file" name="photo" accept="image/*" aria-label="Picture of the product">
      </form>
    </div>
    <div class="mh-hints">
      <button type="button" data-focus-search><i class="bi bi-translate"></i> Search in any Language</button>
      <button type="button" data-photo-search><i class="bi bi-camera"></i> Search with Product Pics</button>
      <a href="{{ route('planner.index') }}"><img class="mh-hint-img" src="{{ asset('web_frontend/assets/images/home/icon-budget-dirham.png') }}" width="27" height="27" alt="" aria-hidden="true"> Search with your Budget</a>
      <a href="{{ $ordersUrl }}"><i class="bi bi-boxes"></i> Track your Order with Invoice no.</a>
    </div>
  </section>

  {{-- Round icons, the client's own pictures with the name drawn in them (30 Dec 2026) --}}
  <nav class="mh-shortcuts" aria-label="Shortcuts">
    @foreach([
      ['Tier Pricing', url('search?list=all'), 'tier-pricing'],
      ['Budget Planner', route('planner.index'), 'budget-planner'],
      ['Compare Products', route('compare.products'), 'compare-products'],
      ['Order Tracking', route('track.form'), 'order-tracking'],
      ['Customer Portal', route('corporate.portal'), 'customer-portal'],
      ['Free Branding', route('web.branding-methods'), 'free-branding'],
    ] as [$label, $url, $picture])
      <a href="{{ $url }}"><img src="{{ asset('web_frontend/assets/images/home/shortcuts/' . $picture . '.png') }}" width="160" height="192" alt="{{ $label }}"></a>
    @endforeach
  </nav>

  {{-- Every online category in one row: it slides as the page scrolls on computers and tablets, and is swiped on phones --}}
  @if(count($categoryCards))
  <section class="mh-cats" id="homeCategories" aria-label="Search by Category">
    <div class="mh-cats-sticky">
      <div class="mh-cats-head">
        <div>
          <span class="mh-kicker">Top Categories</span>
          <h2 class="mh-title">Search by Category</h2>
        </div>
        <div class="mh-cats-progress" aria-hidden="true"><span></span></div>
      </div>
      <div class="mh-cats-viewport">
        <div class="mh-cats-track">
      @foreach($categoryCards as $card)
      <article class="mh-cat">
        <a href="{{ $card['url'] }}" class="mh-cat-top">
          <span class="mh-cat-media">
          @if($card['image'])
            <img src="{{ resized_image_url($card['image'], 400, true) }}" alt="{{ $card['title'] }}" width="400" height="400" loading="lazy">
          @else
            <span class="mh-cat-blank" aria-hidden="true"><i class="bi bi-gift"></i><span>MoreThanGiftz</span></span>
          @endif
          </span>
          <h3 class="mh-cat-title">{{ $card['title'] }}</h3>
        </a>
        <ul>
          @foreach($card['links'] as $link)
            <li><a href="{{ $link['url'] }}">{{ $link['label'] }}</a></li>
          @endforeach
        </ul>
        <a href="{{ $card['url'] }}" class="mh-cat-all">View All <i class="bi bi-chevron-right"></i></a>
      </article>
      @endforeach
        </div>
      </div>
    </div>
  </section>
  @endif

  @if($newArrivals->count())
  <section class="mh-section mh-arrivals">
    <div class="mh-arrivals-head">
      <div>
        <span class="mh-kicker">Just In</span>
        <h2 class="mh-title">New Arrivals</h2>
      </div>
      <a href="{{ route('home.search', ['new' => 1]) }}" class="mh-view-all">View All New Arrivals <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="mh-carousel">
      <button type="button" class="mh-arrow mh-arrow-prev" id="arrivalsPrev" aria-label="Previous products"><i class="bi bi-chevron-left"></i></button>
      <div class="mh-track" id="arrivalsTrack" aria-label="New arrivals">
        @foreach($newArrivals as $product)
          @include('web_frontend.partials.home-product-card', ['product' => $product])
        @endforeach
      </div>
      <button type="button" class="mh-arrow mh-arrow-next" id="arrivalsNext" aria-label="Next products"><i class="bi bi-chevron-right"></i></button>
    </div>
    <div class="mh-dots" id="arrivalsDots"></div>
  </section>
  @endif

  {{-- Products switched to Featured in the admin (Products list); hidden when none are --}}
  @if($featuredProducts->count())
  <section class="mh-section mh-arrivals mh-featured">
    <div class="mh-arrivals-head">
      <div>
        <span class="mh-kicker">Handpicked</span>
        <h2 class="mh-title">Featured Products</h2>
      </div>
      <a href="{{ route('home.search', ['list' => 'featured']) }}" class="mh-view-all">View All Featured Products <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="mh-carousel">
      <button type="button" class="mh-arrow mh-arrow-prev" id="featuredPrev" aria-label="Previous products"><i class="bi bi-chevron-left"></i></button>
      <div class="mh-track" id="featuredTrack" aria-label="Featured products">
        @foreach($featuredProducts as $product)
          @include('web_frontend.partials.home-product-card', ['product' => $product])
        @endforeach
      </div>
      <button type="button" class="mh-arrow mh-arrow-next" id="featuredNext" aria-label="Next products"><i class="bi bi-chevron-right"></i></button>
    </div>
    <div class="mh-dots" id="featuredDots"></div>
  </section>
  @endif

  {{-- Up to 3 category product sections (admin: Categories list > Home Section), with a banner after the 1st and
       the 2nd when there are banners (admin: Banners > Page Banners > Home: Banner between category sections) --}}
  @foreach($categorySections as $i => $section)
    @include('web_frontend.partials.home-category-section', ['section' => $section, 'n' => $i + 1])
    @if(!$loop->last && ($banner = $categoryBanners->get($i)))
      {{-- Lined up with the product cards of the sections above and below it --}}
      <div class="mh-catsec-banner{{ $banner->link ? ' has-link' : '' }}{{ $banner->mobileImageUrl() ? '' : ' no-mobile' }}">
        @if($banner->link)<a href="{{ $banner->link }}" aria-label="{{ $banner->alt ?: 'View offer' }}">@endif
          <picture>
            {{-- Phones show only the mobile banner; without one this banner is hidden there --}}
            <source media="(max-width: 767px)" srcset="{{ $banner->mobileImageUrl() ? resized_image_url($banner->mobileImageUrl(), 1200) : \App\Models\PageBanner::EMPTY_PICTURE }}">
            {{-- Screens wider than the largest light copy get the original --}}
            <source media="(min-width: 1601px)" srcset="{{ $banner->imageUrl() }}">
            <img src="{{ resized_image_url($banner->imageUrl(), 1600) }}" alt="{{ $banner->alt ?: '' }}" loading="lazy">
          </picture>
        @if($banner->link)</a>@endif
      </div>
    @endif
  @endforeach

  @if($homeLogos->count())
  <section class="mh-logos {{ $homeLogos->count() === 1 ? 'mh-logos-single' : '' }}">
    @foreach(\App\Models\HomeLogo::TYPES as $type => $title)
      @if(isset($homeLogos[$type]))
      <div>
        <h2 class="mh-title">{{ $title }}</h2>
        <div class="mh-logo-row">
          @foreach($homeLogos[$type] as $logo)
            <img src="{{ resized_image_url($logo->logoUrl(), 320) }}" alt="{{ $logo->name }}" title="{{ $logo->name }}" loading="lazy">
          @endforeach
        </div>
      </div>
      @endif
    @endforeach
  </section>
  @endif

  @php
    // Wide picture behind the section: images/home/why-bg.jpg when it exists (about 1920 x 700), else why-gift.jpg
    $whyPic = file_exists(public_path('web_frontend/assets/images/home/why-bg.jpg')) ? 'why-bg.jpg' : 'why-gift.jpg';
  @endphp
  <section class="mh-why">
    @php $whyUrl = asset('web_frontend/assets/images/home/' . $whyPic); @endphp
    <img class="mh-why-bg" src="{{ resized_image_url($whyUrl, 1600) }}" srcset="{{ resized_image_url($whyUrl, 800) }} 800w, {{ resized_image_url($whyUrl, 1200) }} 1200w, {{ resized_image_url($whyUrl, 1600) }} 1600w" sizes="100vw" alt="Corporate gifts from More Than Giftz" loading="lazy">
    <div class="mh-why-inner">
      <h2 class="mh-title">Why Choose Us</h2>
      <p class="mh-why-sub">A trusted partner for your corporate gifting needs</p>
      {{-- Three points either side, the picture shows through the middle --}}
      <div class="mh-why-grid">
        @foreach(['why_left', 'why_right'] as $side)
          <div class="mh-why-col mh-why-{{ $side === 'why_left' ? 'left' : 'right' }}">
            @foreach(config('home_page.' . $side) as $item)
              <div class="mh-why-item"><span><i class="bi {{ $item['icon'] }}"></i></span><div><strong>{{ $item['title'] }}</strong><p>{{ $item['text'] }}</p></div></div>
            @endforeach
          </div>
        @endforeach
      </div>
    </div>
  </section>

  <div class="mh-toast" id="homeToast" role="status" data-message="{{ $errors->first('photo') ?: session('image_search_error') }}" hidden></div>

  {{-- AI shopping assistant: opens when the hero search is used (shop-assistant.js) --}}
  <div class="mh-ai" id="shopAssistant" role="dialog" aria-modal="true" aria-labelledby="shopAssistantTitle" hidden>
    <div class="mh-ai-box">
      <div class="mh-ai-head">
        <h2 id="shopAssistantTitle"><span class="mh-ai-badge">Ai<i class="bi bi-stars"></i></span> Gift Assistant</h2>
        <button type="button" class="mh-ai-new" id="shopAssistantNew"><i class="bi bi-plus-lg"></i> New chat</button>
        <button type="button" class="mh-ai-close" id="shopAssistantClose" aria-label="Close the assistant"><i class="bi bi-x-lg"></i></button>
      </div>
      <div class="mh-ai-log" id="shopAssistantLog" aria-live="polite"></div>
      <form class="mh-ai-form" id="shopAssistantForm">
        <input type="text" id="shopAssistantInput" maxlength="500" placeholder="Ask a follow-up question..." aria-label="Ask the gift assistant" autocomplete="off" required>
        <button type="submit" aria-label="Send"><i class="bi bi-arrow-up"></i></button>
      </form>
      <p class="mh-ai-note">Answers are AI-generated and can be wrong. Prices and stock are confirmed in your quotation.</p>
    </div>
  </div>
</main>
@endsection

@section('scripts')
<script src="{{ asset('web_frontend/assets/js/shop-assistant.js') }}?v={{ filemtime(public_path('web_frontend/assets/js/shop-assistant.js')) }}" defer></script>
@endsection
