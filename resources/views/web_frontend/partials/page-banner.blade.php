{{-- Banner strip under the header on every page except the home page; a different one on every visit
     (admin: Banners > Page Banners). Nothing is shown when the page has no banners. --}}
@php
  $pageBanner = request()->is('/') ? null : rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
@endphp
@if($pageBanner)
  {{-- Phones show only the mobile banner; without one the strip is hidden there, and the empty picture
       keeps them from downloading the wide one --}}
  <div class="mh-page-banner{{ $pageBanner->mobileImageUrl() ? ' has-mobile' : ' no-mobile' }}">
    @if($pageBanner->link)<a href="{{ $pageBanner->link }}">@endif
      <picture>
        <source media="(max-width: 767px)" srcset="{{ $pageBanner->mobileImageUrl() ? resized_image_url($pageBanner->mobileImageUrl(), 1200) : \App\Models\PageBanner::EMPTY_PICTURE }}">
        <img src="{{ $pageBanner->imageUrl() }}" alt="{{ $pageBanner->alt ?: '' }}" width="{{ $pageBanner->imageSize()[0] }}" height="{{ $pageBanner->imageSize()[1] }}" fetchpriority="high">
      </picture>
    @if($pageBanner->link)</a>@endif
  </div>
@endif
