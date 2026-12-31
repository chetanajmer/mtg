{{-- The one banner in the heading of every customer portal page (admin: Banners > Page Banners > Customer Portal);
     our own picture until the admin adds one --}}
@php
  $portalBanner = rescue(function () { return \App\Models\PageBanner::portal(); }, null, false);
  $portalPicture = $portalBanner ? $portalBanner->imageUrl() : asset('web_frontend/assets/images/portal-dashboard.jpg');
@endphp
<picture>
  @if($portalBanner && $portalBanner->mobileImageUrl())<source media="(max-width: 650px)" srcset="{{ resized_image_url($portalBanner->mobileImageUrl(), 1200) }}">@endif
  <img src="{{ resized_image_url($portalPicture, 1920) }}" alt="{{ $portalBanner->alt ?? '' }}" fetchpriority="high">
</picture>
