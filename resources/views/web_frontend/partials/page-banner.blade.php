{{-- Banner strip under the header on every page except the home page; a different one on every visit
     (admin: Banners > Page Banners). Nothing is shown when the page has no banners. A page can put its own text on
     the banner: it picks $pageBanner itself and fills the 'banner_text' section (see about.blade.php). With $bannerWhole
     the strip takes the picture's own shape, so nothing of it is cut (see sustainability.blade.php). --}}
@php
  $pageBanner = $pageBanner ?? (request()->is('/') ? null : rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false));
  [$bannerWidth, $bannerHeight] = $pageBanner ? $pageBanner->imageSize() : [1920, 300];
  $bannerNarrow = $bannerWidth < 4 * $bannerHeight;
@endphp
@if($pageBanner)
  {{-- Phones show only the mobile banner; without one the strip is hidden there, and the empty picture
       keeps them from downloading the wide one --}}
  <div class="mh-page-banner{{ $pageBanner->mobileImageUrl() ? ' has-mobile' : ' no-mobile' }}{{ $__env->hasSection('banner_text') ? ' has-text' : '' }}{{ $bannerNarrow ? ' is-narrow' : '' }}"@if(!empty($bannerWhole) && !$bannerNarrow) style="--banner-shape: {{ $bannerWidth }} / {{ $bannerHeight }}"@endif>
    @if($pageBanner->link)<a href="{{ $pageBanner->link }}">@endif
      <picture>
        <source media="(max-width: 767px)" srcset="{{ $pageBanner->mobileImageUrl() ? resized_image_url($pageBanner->mobileImageUrl(), 1200) : \App\Models\PageBanner::EMPTY_PICTURE }}">
        <img src="{{ $pageBanner->imageUrl() }}" alt="{{ $pageBanner->alt ?: '' }}" width="{{ $bannerWidth }}" height="{{ $bannerHeight }}" fetchpriority="high">
      </picture>
    @if($pageBanner->link)</a>@endif
    @hasSection('banner_text')
      <div class="mh-page-banner-text">@yield('banner_text')</div>
    @endif
  </div>
@endif
