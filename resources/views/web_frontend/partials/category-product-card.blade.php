{{-- A product card as on the category pages (needs category.css); used there and on the search results --}}
@php
  $image = $product->imageUrl();
  $moq = $product->minOrderQuantity();
@endphp
<article class="cp-card">
  @if($mostLikedCount > 0 && $product->likes_count == $mostLikedCount)
  <span class="cp-liked"><i class="bi bi-heart-fill" aria-hidden="true"></i> Most Liked</span>
  @endif
  <button type="button" class="cp-heart" data-save-collection="{{ $product->id }}" data-saved-icon="bi bi-heart-fill" data-quantity="{{ $moq }}" data-name="{{ $product->name }}" aria-label="Save {{ $product->name }} to a collection" title="Save to a collection"><i class="bi bi-heart" aria-hidden="true"></i></button>
  <a class="cp-card-image" href="{{ route('web.product', $product->slug) }}" aria-label="{{ $product->name }}">
    @if($image)
      <img src="{{ $image }}" alt="{{ $product->name }}" loading="lazy">
    @else
      <i class="bi bi-gift" aria-hidden="true"></i>
    @endif
  </a>
  <a class="cp-card-info" href="{{ route('web.product', $product->slug) }}">
    <span class="cp-card-name">{{ $product->name }}</span>
    <span class="cp-card-moq">{{ $product->modelno }}{{ $product->modelno ? ' · ' : '' }}MOQ {{ $moq }}</span>
    <strong>AED {{ number_format($product->priceForQuantity($moq), 2) }}</strong>
  </a>
</article>
