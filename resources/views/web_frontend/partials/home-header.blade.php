@php
  // Header from the client's design (19 Nov): black top bar, white bar with links and WhatsApp, logo box, black product bar
  $whatsapp = config('company.whatsapp');
  $whatsappDigits = preg_replace('/\D/', '', $whatsapp);
@endphp
<header class="mh-header">
  <div class="mh-topbar">
    {{-- Language, currency and offers: admin Setup & Config > Header Top Bar --}}
    <div class="mh-topbar-left">
      @foreach($topbarItems ?? [] as $item)
        @if($item->type === 'offer')
          @if($item->link)<a href="{{ $item->link }}" class="mh-offer">{{ $item->text }}</a>@else<span class="mh-offer">{{ $item->text }}</span>@endif
        @else
          <details class="mh-menu">
            <summary>{{ $item->text }} <i class="bi bi-chevron-down"></i></summary>
            <div class="mh-menu-list"><span class="active">{{ $item->text }}</span></div>
          </details>
        @endif
      @endforeach
    </div>
    <div class="mh-topbar-right">
      <a href="{{ route('track.form') }}"><i class="bi bi-geo-alt-fill"></i> Track Order</a>
      @if(count($supplyCountries ?? []))
      <div class="mh-supplies">
        <span>Supplies to:</span>
        <ul>
          @foreach($supplyCountries->take(12) as $country)
            <li><img src="{{ $country->flagUrl() }}" alt="{{ $country->name }}" title="{{ $country->name }}" width="18" height="18"></li>
          @endforeach
          @if($supplyCountries->count() > 12)
            <li class="mh-supplies-more" title="{{ $supplyCountries->slice(12)->pluck('name')->implode(', ') }}">+{{ $supplyCountries->count() - 12 }}</li>
          @endif
        </ul>
      </div>
      @endif
    </div>
  </div>

  <div class="mh-main">
    <nav class="mh-links" aria-label="Company">
      <a href="{{ url('aboutus') }}" class="{{ request()->is('aboutus') ? 'active' : '' }}">About us</a>
      <a href="{{ route('web.branding-methods') }}" class="{{ request()->is('branding-methods') ? 'active' : '' }}">Branding Methods</a>
      {{-- Hidden from the menu for now: <a href="/annual-corporate-membership" class="{{ request()->is('annual-corporate-membership') ? 'active' : '' }}">Annual Contract</a> --}}
      <a href="{{ route('track.form') }}" class="{{ request()->is('track-order*') ? 'active' : '' }}">Track your Order</a>
    </nav>
    <div class="mh-account">
      {{-- Product search: opens a field under the button (home.js focuses it; outside click or Esc closes it) --}}
      <details class="mh-search-menu">
        <summary class="mh-account-link" aria-label="Search products"><i class="bi bi-search"></i> Search</summary>
        <form class="site-search mh-search-panel" action="{{ route('home.search') }}" method="get" role="search">
          <input type="search" name="q" placeholder="Search gifts, e.g. bottles, notebooks..." aria-label="Search products" maxlength="100" required value="{{ request()->routeIs('home.search') ? request('q') : '' }}">
          <button type="submit" aria-label="Search"><i class="bi bi-search"></i></button>
        </form>
      </details>
      <a href="{{ session()->has('userid') ? route('corporate.portal') : route('corporate.login') }}" class="mh-account-link"><i class="bi bi-person"></i> Account</a>
      <a href="{{ route('cart.index') }}" class="mh-account-link mh-cart"><i class="bi bi-cart3"></i> Cart <span class="mh-cart-count" id="cartCount">{{ $cartItemCount ?? 0 }}</span></a>
      <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="mh-whatsapp"><i class="bi bi-whatsapp"></i> {{ $whatsapp }}</a>
    </div>
  </div>

  <a href="{{ url('/') }}" class="mh-logo" aria-label="More Than Giftz home">
    <img src="{{ resized_image_url(asset('web_frontend/assets/images/home/logo.png'), 240) }}" alt="More Than Giftz. It's an experience.">
  </a>

  <nav class="mh-nav" aria-label="Products">
    <div class="mh-nav-side">
      <details class="mh-categories">
        <summary><i class="bi bi-list"></i> CATEGORIES</summary>
        <div class="mh-categories-list">
          {{-- Subcategories open beside the list on hover or keyboard focus; on phones the arrow opens them below (home.js) --}}
          <div class="mh-categories-scroll">
          @foreach($navCategories ?? [] as $category)
            <div class="mh-categories-item">
              <a href="{{ url('category/' . $category->slug) }}">{{ $category->catname }}</a>
              @if($category->subs->count())
              <button type="button" class="mh-subcats-toggle" aria-expanded="false" aria-label="{{ $category->catname }} subcategories"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
              <div class="mh-subcats">
                @foreach($category->subs as $sub)
                  <a href="{{ url('subcategory/' . $sub->slug) }}">{{ $sub->catname }}</a>
                @endforeach
              </div>
              @endif
            </div>
          @endforeach
          </div>
        </div>
      </details>
      @foreach(config('home_page.nav_left') as $link)
        <a href="{{ url($link['url']) }}" class="{{ request()->fullUrlIs(url($link['url'])) ? 'active' : '' }}{{ !empty($link['button']) ? ' mh-nav-button' : '' }}">@if(!empty($link['icon']))<i class="bi {{ $link['icon'] }}" aria-hidden="true"></i> @endif{{ $link['label'] }}</a>
      @endforeach
    </div>
    <div class="mh-nav-side mh-nav-right">
      @foreach(config('home_page.nav_right') as $link)
        <a href="{{ url($link['url']) }}" class="{{ request()->fullUrlIs(url($link['url'])) ? 'active' : '' }}">{{ $link['label'] }}</a>
      @endforeach
    </div>
  </nav>
</header>
@include('web_frontend.partials.page-banner')
