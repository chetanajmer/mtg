@extends('web_frontend.layouts.app')

@section('title', $product->metatitle ?? ($product->name ?? 'Product'))
@section('meta')
  <meta name="description" content="{{ $product->metadesc ?? '' }}">
  <meta name="keywords" content="{{ $product->metakey ?? '' }}">
@endsection

@section('styles')
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/product-page.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/product-page.css')) }}">
@endsection

@section('content')
    <!-- BREADCRUMB: Home > category > subcategory (the product name is not repeated here), each linked to its page -->
    @php
      $crumbCategory = \App\Models\Category::where('id', $product->category)->where('is_active', 'online')->first();
      $crumbSub = $crumbCategory && $product->subcategory
        ? \App\Models\Subcategory::where('id', $product->subcategory)->where('catid', $crumbCategory->id)->where('is_active', 'online')->first()
        : null;
    @endphp
    {{-- The breadcrumb on the left, the shortcut buttons (same as the category pages) on the right --}}
    <div class="container-fluid px-4 px-xl-5 pd-crumb-bar">
      <nav class="breadcrumb-row" aria-label="Breadcrumb">
        <a href="{{ url('/') }}">Home</a>
        @if($crumbCategory)
          <i class="bi bi-chevron-right" aria-hidden="true"></i><a href="{{ url('category/' . $crumbCategory->slug) }}" title="{{ $crumbCategory->catname }}">{{ $crumbCategory->catname }}</a>
        @endif
        @if($crumbSub)
          <i class="bi bi-chevron-right" aria-hidden="true"></i><a href="{{ url('category/' . $crumbCategory->slug) }}?sub={{ urlencode($crumbSub->slug) }}" title="{{ $crumbSub->catname }}">{{ $crumbSub->catname }}</a>
        @endif
      </nav>
      @include('web_frontend.partials.shop-tools')
      @php $imageError = $errors->first('photo') ?: session('image_search_error'); @endphp
      @if($imageError)
        <p class="shop-tools-error" role="alert">{{ $imageError }}</p>
      @endif
    </div>

    <!-- PRODUCT AREA -->
    <section class="container-fluid px-4 px-xl-5 product-section">
      <div class="row g-4">

        <!-- PRODUCT GALLERY -->
        <div class="col-xl-4 col-lg-5">
          <div class="product-gallery">
            <div class="gallery-main">
              @if($mostLiked)
              <span class="best-seller"><i class="bi bi-heart-fill"></i> Most Liked</span>
              @elseif($product->featured == 'online' || $product->most_selling == 'online')
              <span class="best-seller"><i class="bi bi-star-fill"></i> Bestseller</span>
              @endif
              <div class="gallery-actions">
                <button type="button" class="gallery-action like-button {{ $liked ? 'liked' : '' }}" id="likeButton" data-url="{{ route('web.product.like', $product->id) }}" aria-pressed="{{ $liked ? 'true' : 'false' }}" aria-label="Like {{ $product->name }}" title="Like">
                  <i class="bi {{ $liked ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
                  <span id="likeCount">{{ $product->likes_count }}</span>
                </button>
                <button type="button" class="gallery-action" id="shareButton" aria-label="Share this product" title="Share"><i class="bi bi-send" aria-hidden="true"></i></button>
                <button type="button" class="gallery-action" data-save-collection="{{ $product->id }}" data-quantity="{{ $product->minOrderQuantity() }}" data-name="{{ $product->name }}" aria-label="Save {{ $product->name }} to a collection" title="Save to Collection"><i class="bi bi-bookmark" aria-hidden="true"></i></button>
              </div>
              <button class="gallery-arrow arrow-left" data-gallery="prev" aria-label="Previous image">
                <i class="bi bi-chevron-left"></i>
              </button>
              @php
                $mainImage = '';
                if($product->brand != '42' && $product->thumbnail) {
                  $thumbPath = public_path('upload/product/thumbnail/' . $product->thumbnail);
                  $prodPath = public_path('upload/product/' . $product->thumbnail);
                  if(file_exists($thumbPath)) {
                    $mainImage = asset('upload/product/thumbnail/' . rawurlencode($product->thumbnail));
                  } elseif(file_exists($prodPath)) {
                    $mainImage = asset('upload/product/' . rawurlencode($product->thumbnail));
                  }
                } elseif($product->brand == '42' && $product->thumbnail) {
                  $mainImage = $product->thumbnail;
                } elseif($product->bulk_image) {
                  $bulkImages = explode(',', $product->bulk_image);
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $bulkImages[0]);
                    $prodPath = public_path('upload/product/' . $bulkImages[0]);
                    if(file_exists($thumbPath)) {
                      $mainImage = asset('upload/product/thumbnail/' . rawurlencode($bulkImages[0]));
                    } elseif(file_exists($prodPath)) {
                      $mainImage = asset('upload/product/' . rawurlencode($bulkImages[0]));
                    }
                  } else {
                    $mainImage = $bulkImages[0];
                  }
                } elseif($product->image1) {
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $product->image1);
                    $prodPath = public_path('upload/product/' . $product->image1);
                    if(file_exists($thumbPath)) {
                      $mainImage = asset('upload/product/thumbnail/' . rawurlencode($product->image1));
                    } elseif(file_exists($prodPath)) {
                      $mainImage = asset('upload/product/' . rawurlencode($product->image1));
                    }
                  } else {
                    $mainImage = $product->image1;
                  }
                } else {
                  $mainImage = asset('upload/product/product-main.jpg');
                }
              @endphp
              {{-- Name and picture shown with the link when it is shared, e.g. on WhatsApp --}}
              @section('share_preview')
  <meta property="og:type" content="product">
  <meta property="og:title" content="{{ $product->name }}">
  <meta property="og:url" content="{{ url()->current() }}">
  @if($product->subheading)<meta property="og:description" content="{{ $product->subheading }}">@endif

  @if($mainImage)<meta property="og:image" content="{{ url(resized_image_url($mainImage, 800)) }}">@endif

              @endsection
              {{-- A click opens the picture large in a pop-up (script below) --}}
              <button type="button" class="gallery-zoom" id="openImagePopup" aria-label="Open the picture of {{ $product->name }} large" aria-haspopup="dialog">
                <img id="mainProductImage" src="{{ resized_image_url($mainImage, 1200) }}" alt="{{ $product->name }}">
              </button>
              <button class="gallery-arrow arrow-right" data-gallery="next" aria-label="Next image">
                <i class="bi bi-chevron-right"></i>
              </button>
              @php
                // Product video (admin: Edit Product > Product Video): an uploaded file plays here, a YouTube or
                // Vimeo link plays embedded, any other link opens in a new tab
                $video = null;
                $videoSource = trim((string) $product->video);
                if ($videoSource !== '') {
                  if (!preg_match('#^https?://#i', $videoSource)) {
                    if (is_file(public_path('upload/product/video/' . basename($videoSource)))) {
                      $video = ['kind' => 'file', 'url' => asset('upload/product/video/' . rawurlencode(basename($videoSource)))];
                    }
                  } elseif (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})#', $videoSource, $m)) {
                    $video = ['kind' => 'embed', 'url' => 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?autoplay=1&rel=0'];
                  } elseif (preg_match('#vimeo\.com/(?:video/)?(\d+)#', $videoSource, $m)) {
                    $video = ['kind' => 'embed', 'url' => 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1'];
                  } elseif (preg_match('#\.(mp4|webm|mov|m4v)(\?.*)?$#i', $videoSource)) {
                    $video = ['kind' => 'file', 'url' => $videoSource];
                  } else {
                    $video = ['kind' => 'link', 'url' => $videoSource];
                  }
                }
              @endphp
              @if($video)
                {{-- Highlighted so customers notice there is a video --}}
                <button type="button" class="pd-video-badge" data-video-open aria-label="Watch the product video">
                  <span class="pd-video-badge-icon"><i class="bi bi-play-fill" aria-hidden="true"></i></span> Watch Video
                </button>
              @endif
            </div>

            <div class="thumbnail-row" id="thumbnailRow">
              @php
                $images = [];
                if($product->brand != '42' && $product->thumbnail) {
                  // Check in thumbnail folder first, then in product folder
                  $thumbPath = public_path('upload/product/thumbnail/' . $product->thumbnail);
                  $prodPath = public_path('upload/product/' . $product->thumbnail);
                  if(file_exists($thumbPath)) {
                    $images[] = asset('upload/product/thumbnail/' . rawurlencode($product->thumbnail));
                  } elseif(file_exists($prodPath)) {
                    $images[] = asset('upload/product/' . rawurlencode($product->thumbnail));
                  }
                } elseif($product->brand == '42' && $product->thumbnail) {
                  $images[] = $product->thumbnail;
                }
                if($product->bulk_image) {
                  $bulkImages = explode(',', $product->bulk_image);
                  foreach($bulkImages as $img) {
                    $img = trim($img);
                    if($product->brand != '42') {
                      // Check in thumbnail folder first, then in product folder
                      $thumbPath = public_path('upload/product/thumbnail/' . $img);
                      $prodPath = public_path('upload/product/' . $img);
                      if(file_exists($thumbPath)) {
                        $images[] = asset('upload/product/thumbnail/' . rawurlencode($img));
                      } elseif(file_exists($prodPath)) {
                        $images[] = asset('upload/product/' . rawurlencode($img));
                      }
                    } else {
                      $images[] = $img;
                    }
                  }
                }
                if($product->image1) {
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $product->image1);
                    $prodPath = public_path('upload/product/' . $product->image1);
                    if(file_exists($thumbPath)) {
                      $images[] = asset('upload/product/thumbnail/' . rawurlencode($product->image1));
                    } elseif(file_exists($prodPath)) {
                      $images[] = asset('upload/product/' . rawurlencode($product->image1));
                    }
                  } else {
                    $images[] = $product->image1;
                  }
                }
                if($product->image2) {
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $product->image2);
                    $prodPath = public_path('upload/product/' . $product->image2);
                    if(file_exists($thumbPath)) {
                      $images[] = asset('upload/product/thumbnail/' . rawurlencode($product->image2));
                    } elseif(file_exists($prodPath)) {
                      $images[] = asset('upload/product/' . rawurlencode($product->image2));
                    }
                  } else {
                    $images[] = $product->image2;
                  }
                }
                if($product->image3) {
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $product->image3);
                    $prodPath = public_path('upload/product/' . $product->image3);
                    if(file_exists($thumbPath)) {
                      $images[] = asset('upload/product/thumbnail/' . rawurlencode($product->image3));
                    } elseif(file_exists($prodPath)) {
                      $images[] = asset('upload/product/' . rawurlencode($product->image3));
                    }
                  } else {
                    $images[] = $product->image3;
                  }
                }
                if($product->image4) {
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $product->image4);
                    $prodPath = public_path('upload/product/' . $product->image4);
                    if(file_exists($thumbPath)) {
                      $images[] = asset('upload/product/thumbnail/' . rawurlencode($product->image4));
                    } elseif(file_exists($prodPath)) {
                      $images[] = asset('upload/product/' . rawurlencode($product->image4));
                    }
                  } else {
                    $images[] = $product->image4;
                  }
                }
                if($product->image5) {
                  if($product->brand != '42') {
                    $thumbPath = public_path('upload/product/thumbnail/' . $product->image5);
                    $prodPath = public_path('upload/product/' . $product->image5);
                    if(file_exists($thumbPath)) {
                      $images[] = asset('upload/product/thumbnail/' . rawurlencode($product->image5));
                    } elseif(file_exists($prodPath)) {
                      $images[] = asset('upload/product/' . rawurlencode($product->image5));
                    }
                  } else {
                    $images[] = $product->image5;
                  }
                }
                $images = array_unique($images);
              @endphp
              {{-- Two rows: three across, or more columns (sideways scroll) when there are over six pictures --}}
              <style>#thumbnailRow { --thumb-columns: {{ max(3, (int) ceil(count($images) / 2)) }}; }</style>
              @foreach($images as $index => $img)
              <button class="thumb {{ $index == 0 ? 'active' : '' }}" data-image="{{ resized_image_url($img, 1200) }}">
                <img src="{{ resized_image_url($img, 160) }}" loading="lazy" alt="{{ $product->name }}">
              </button>
              @endforeach
            </div>

            {{-- The large picture, opened by a click on the main picture (script below) --}}
            <dialog class="pd-image-dialog" id="imagePopup" aria-label="{{ $product->name }} pictures">
              <div class="pd-image-head">
                <strong>{{ $product->name }}</strong>
                <span id="imagePopupCount" aria-live="polite"></span>
                <button type="button" class="pd-image-close" id="imagePopupClose" aria-label="Close the picture"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
              </div>
              <div class="pd-image-frame">
                <button type="button" class="pd-image-arrow is-prev" data-gallery="prev" aria-label="Previous image"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
                <img id="imagePopupPicture" alt="{{ $product->name }}">
                <button type="button" class="pd-image-arrow is-next" data-gallery="next" aria-label="Next image"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
              </div>
            </dialog>

            @if($video)
              {{-- The video player, opened by the Watch Video badge or the Video thumbnail (script below) --}}
              <dialog class="pd-video-dialog" id="productVideo" data-kind="{{ $video['kind'] }}" data-url="{{ $video['url'] }}" aria-label="{{ $product->name }} video">
                <div class="pd-video-head">
                  <strong><i class="bi bi-play-circle" aria-hidden="true"></i> {{ $product->name }}</strong>
                  <button type="button" class="pd-video-close" data-video-close aria-label="Close the video"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                </div>
                <div class="pd-video-frame"></div>
              </dialog>
            @endif
          </div>
        </div>

        <!-- PRODUCT INFORMATION -->
        <div class="col-xl-4 col-lg-7">
          <div class="product-info">
            @if($product->newarrival == 'online')
            <div class="sustainable-pill"><i class="bi bi-star-fill"></i> New Arrival</div>
            @endif

            <h1>{{ $product->name }}</h1>
            <div class="product-subtitle">{{ $product->subheading ?? '' }}</div>
            {{-- Model number: the same code the orders and the admin show --}}
            @if(filled($product->modelno))
            <div class="product-code">Product Code: <strong>{{ $product->modelno }}</strong></div>
            @endif

            @if($product->review_count > 0)
            <div class="rating-row">
              <div class="stars">
                @for($i=1; $i<=5; $i++)
                  @if($i <= floor($product->rating ?? 0))
                    <i class="bi bi-star-fill"></i>
                  @elseif($i == ceil($product->rating ?? 0) && ($product->rating ?? 0) % 1 != 0)
                    <i class="bi bi-star-half"></i>
                  @else
                    <i class="bi bi-star"></i>
                  @endif
                @endfor
              </div>
              <strong>{{ $product->rating ?? 0 }}</strong>
              <span>({{ $product->review_count ?? 0 }} reviews)</span>
            </div>
            @endif

            @if($product->specifications)
            @php
              $specs = json_decode($product->specifications, true);
              $specs = is_array($specs) ? array_slice($specs, 0, 4) : [];
            @endphp
            @if(count($specs) > 0)
            <div class="feature-strip">
              @foreach($specs as $spec)
              <div class="feature">
                <i class="bi bi-check-circle"></i>
                <span>{!! $spec['value'] ?? '' !!}</span>
              </div>
              @endforeach
            </div>
            @endif
            @endif

            {{-- The colour and branding picked here go into the quote with Add to Quote (same lists as the cart's dropdowns) --}}
            @php $colors = $product->colorList(); @endphp
            @if(count($colors) > 0)
            <div class="option-section">
              <div class="option-label">Color: <span id="selectedColor">{{ ucfirst(reset($colors)) }}</span></div>
              <div class="color-options">
                @foreach($colors as $code => $colorName)
                <button type="button" class="color-swatch {{ $loop->first ? 'selected' : '' }}" data-color="{{ ucfirst($colorName) }}" data-code="{{ $code }}" style="--swatch:{{ $code }}" aria-label="{{ ucfirst($colorName) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"></button>
                @endforeach
              </div>
            </div>
            @endif

            @php $brandingOpts = $product->brandingOptionList(); @endphp
            @if(count($brandingOpts) > 0)
            <div class="option-section branding-section">
              <div class="option-label">Branding Options</div>
              <div class="branding-options">
                @foreach($brandingOpts as $option)
                <button type="button" class="branding-option {{ $loop->first ? 'selected' : '' }}" data-technique="{{ $option }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                  <i class="bi bi-{{ $loop->first ? 'check-circle' : 'circle' }}"></i>
                  <span>{{ $option }}</span>
                </button>
                @endforeach
              </div>
            </div>
            @endif

            @php
              // The quantity starts at, and can't go below, this product's MOQ
              $moq = $product->minOrderQuantity();
              $moqUnit = $product->moq_unit ?: 'Pieces';
              $startUnitPrice = $product->priceForQuantity($moq);
              $moqShort = stripos($moqUnit, 'piece') === 0 ? 'pcs' : strtolower($moqUnit);
            @endphp
            <div class="quantity-pricing-container">
              <div class="quantity-wrapper">
                <div class="option-label">Quantity</div>
                <div class="quantity-box">
                  <button id="qtyMinus" type="button" class="qty-btn" disabled>−</button>
                  <input id="quantity" type="text" value="{{ $moq }}" class="qty-input" inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="off" aria-label="Quantity, minimum {{ $moq }}">
                  <button id="qtyPlus" type="button" class="qty-btn">+</button>
                </div>
              </div>
              <div class="pricing-wrapper">
                <div class="pricing-text">Total: <span class="price-highlight" id="totalPrice">AED {{ number_format($startUnitPrice * $moq, 2) }}</span> <span class="moq-text">(MOQ {{ $moq }} {{ $moqShort }})</span></div>
                <span class="minimum-text" id="unitPriceText">AED {{ number_format($startUnitPrice, 2) }} per piece × {{ $moq }} {{ $moqUnit }}</span>
              </div>
            </div>

            <button type="button" class="sample-link" id="sampleToggle" aria-pressed="false"><i class="bi bi-gift"></i> <span>Request a Sample</span></button>
            <div class="quote-row">
              <button type="button" class="btn btn-dark quote-button quote-button-full" id="addToQuoteBtn"><i class="bi bi-cart3"></i> Add to Quote</button>
              {{-- Opens WhatsApp with this product's name, link and the choices made here (the script adds the choices) --}}
              @php $waDigits = preg_replace('/\D/', '', (string) config('company.whatsapp')) ?: '971527861109'; @endphp
              <a class="quote-whatsapp" id="whatsappProduct" href="https://wa.me/{{ $waDigits }}?text={{ rawurlencode("Hello More Than Giftz, I am interested in this product:\n" . $product->name . "\n" . url()->current()) }}" data-number="{{ $waDigits }}" target="_blank" rel="noopener" aria-label="Ask about {{ $product->name }} on WhatsApp" title="Ask on WhatsApp"><i class="bi bi-whatsapp" aria-hidden="true"></i></a>
            </div>
          </div>
        </div>

        <!-- TIER PRICING -->
        <div class="col-xl-4">
          <aside class="pricing-card">
            @if(count($tier_prices) > 0)
            @php
              // Savings are measured against the first tier; quantities below it pay priceWithoutTier()
              $lowPrice = $product->priceWithoutTier();
              $firstTier = $tier_prices->first();
              $saveUpTo = round((($firstTier->price - $tier_prices->min('price')) / $firstTier->price) * 100);
            @endphp
            <div class="pricing-header">
              <div>
                <h2>{{-- Dirham coin --}}<svg class="tier-coin" viewBox="0 0 27 27" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="13.5" cy="13.5" r="12.6" stroke-width="1.2"/><circle cx="13.5" cy="13.5" r="10.4" stroke-width=".8"/><path d="M9.8 8.1h3.1a5.4 5.4 0 0 1 0 10.8H9.8z" stroke-width="1.4"/><path d="M7.2 12.2h13M7.2 14.8h13" stroke-width=".9"/></svg> Tier Pricing <span>(Per Piece)</span></h2>
                <p>Transparent pricing. No hidden charges.</p>
              </div>
              @if($saveUpTo > 0)
              <span class="save-pill">Save up to {{ $saveUpTo }}%</span>
              @endif
            </div>

            <div class="table-wrap">
              <table class="tier-table">
                <thead>
                  <tr>
                    <th>Quantity Range</th>
                    <th>Price (AED)</th>
                    <th>Your Savings</th>
                  </tr>
                </thead>
                <tbody>
                  {{-- The same price as the first tier: that tier's row starts at the minimum instead --}}
                  @if($moq < $firstTier->min_qty && $lowPrice > $firstTier->price)
                    <tr><td>{{ $moq }} - {{ $firstTier->min_qty - 1 }}</td><td>AED {{ number_format($lowPrice, 2) }}</td><td>–</td></tr>
                  @endif
                  @foreach($tier_prices as $tier)
                    @php
                      $savings = round((($firstTier->price - $tier->price) / $firstTier->price) * 100);
                    @endphp
                    <tr>
                      <td>{{ $loop->first && $lowPrice <= $firstTier->price ? $moq : max($tier->min_qty, $moq) }} - {{ $tier->max_qty ?: 'Unlimited' }}</td>
                      <td>AED {{ number_format($tier->price, 2) }}</td>
                      <td>{{ $savings > 0 ? $savings . '%' : '–' }}</td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            @endif

            <p class="stock-note"><i class="bi bi-info-circle" aria-hidden="true"></i> <span>All products are subject to stock availability. Our sales team will confirm product availability with the warehouse before processing your order.</span></p>

            <div class="benefit-grid">
              <div class="benefit"><i class="bi bi-bounding-box-circles"></i><span>Free Customization<small>(Logo / Message)</small></span></div>
              <div class="benefit"><i class="bi bi-box-seam"></i><span>Bulk Order Discounts</span></div>
              <div class="benefit"><i class="bi bi-truck"></i><span>Fast Delivery<small>(UAE &amp; GCC)</small></span></div>
              <div class="benefit"><i class="bi bi-person"></i><span>Dedicated Account Manager</span></div>
              <div class="benefit"><i class="bi bi-credit-card"></i><span>Secure Payments</span></div>
              <div class="benefit"><i class="bi bi-arrow-counterclockwise"></i><span>Easy Returns<small>(For damaged items)</small></span></div>
            </div>
          </aside>
        </div>

      </div>
    </section>

    <!-- DETAILS -->
    <section class="container-fluid px-4 px-xl-5">
      <div class="details-card">
        <nav class="details-tabs">
          <button class="detail-tab active" data-tab="details">Product Details</button>
          <button class="detail-tab" data-tab="specifications">Specifications</button>
          <button class="detail-tab" data-tab="branding">Branding Guide</button>
          <button class="detail-tab" data-tab="shipping">Shipping &amp; Delivery</button>
          <button class="detail-tab" data-tab="reviews">Reviews</button>
        </nav>

        <div class="details-content">
          <div class="detail-panel active" id="details">
            @php
              // Only the product's description (admin: Description & Specs). A details table the supplier put
              // inside the description is part of it and still shows, without a Brand / Supplier row.
              $described = $product->detailsFromDescription();
              foreach ($described['groups'] as $g => $group) {
                $described['groups'][$g]['rows'] = array_values(array_filter($group['rows'], function ($row) {
                  return !in_array(strtolower(trim((string) $row[0])), ['brand', 'supplier'], true);
                }));
              }
              $described['groups'] = array_values(array_filter($described['groups'], fn ($group) => $group['rows']));
            @endphp
            @if($described['groups'])
            <table class="product-facts">
              <tbody>
                @foreach($described['groups'] as $group)
                @if($group['title'] !== '')
                <tr class="product-facts-group"><th colspan="2">{{ $group['title'] }}</th></tr>
                @endif
                @foreach($group['rows'] as $row)
                <tr><th>{{ $row[0] }}</th><td>{{ $row[1] }}</td></tr>
                @endforeach
                @endforeach
              </tbody>
            </table>
            @endif
            @if(trim(strip_tags($described['text'])) !== '')
            <div class="details-copy">
              {!! $described['text'] !!}
            </div>
            @endif
          </div>

          <div class="detail-panel" id="specifications">
            @if($product->specifications)
            @php
              $detailSpecs = json_decode($product->specifications, true);
              $detailSpecs = is_array($detailSpecs) ? $detailSpecs : [];
            @endphp
            @if(count($detailSpecs) > 0)
            <div class="details-copy">
              <table class="table table-bordered">
                @foreach($detailSpecs as $spec)
                <tr>
                  <td><strong>{{ $spec['name'] ?? '' }}</strong></td>
                  <td>{{ $spec['value'] ?? '' }}</td>
                </tr>
                @endforeach
              </table>
            </div>
            @else
            <div class="placeholder-panel"><p>No specifications available.</p></div>
            @endif
            @else
            <div class="placeholder-panel"><p>{!! $product->specification ?? 'No specifications available.' !!}</p></div>
            @endif
          </div>

          <div class="detail-panel" id="branding">
            @if($product->branding_options)
            <div class="details-copy">
              <p>Available branding methods for this product:</p>
              <ul>
                @php
                  $brandingList = explode(',', $product->branding_options);
                @endphp
                @foreach($brandingList as $option)
                <li>{{ trim($option) }}</li>
                @endforeach
              </ul>
            </div>
            @else
            <div class="placeholder-panel"><p>Custom branding options are available. Contact us for more details.</p></div>
            @endif
          </div>

          <div class="detail-panel" id="shipping">
            <div class="placeholder-panel">
            <p>Fast delivery available across UAE &amp; GCC.</p>
            @if($product->estimated_delivery_time)
            <p><strong>Estimated Delivery:</strong> {{ $product->estimated_delivery_time }}</p>
            @endif
            </div>
          </div>

          <div class="detail-panel" id="reviews">
            @if($product->reviews_enabled == 'yes' && $product->review_count > 0)
            <div class="details-copy">
              <div class="rating-summary">
                <div class="stars">
                  @for($i=1; $i<=5; $i++)
                    @if($i <= floor($product->rating ?? 0))
                      <i class="bi bi-star-fill"></i>
                    @elseif($i == ceil($product->rating ?? 0) && ($product->rating ?? 0) % 1 != 0)
                      <i class="bi bi-star-half"></i>
                    @else
                      <i class="bi bi-star"></i>
                    @endif
                  @endfor
                </div>
                <strong>{{ $product->rating ?? 0 }}</strong> out of 5
              </div>
              <p>Based on {{ $product->review_count ?? 0 }} reviews</p>
            </div>
            @else
            <div class="placeholder-panel"><p>No reviews yet. Be the first to review this product!</p></div>
            @endif
          </div>
        </div>
      </div>
    </section>

    <!-- RELATED PRODUCTS: same cards as the home page; the arrows (computers) or a swipe (phones) show the rest -->
    @if($relatedProducts->count())
    <section class="mh-section mh-arrivals pd-related" aria-labelledby="relatedTitle">
      <div class="mh-arrivals-head">
        <div>
          <span class="mh-kicker">You May Also Like</span>
          <h2 class="mh-title" id="relatedTitle">Related Products</h2>
        </div>
        @if($crumbCategory)
        <a href="{{ url('category/' . $crumbCategory->slug) }}" class="mh-view-all">View All <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        @endif
      </div>
      <div class="mh-carousel">
        <button type="button" class="mh-arrow mh-arrow-prev" data-related="-1" aria-label="Previous related products" hidden><i class="bi bi-chevron-left" aria-hidden="true"></i></button>
        <div class="mh-track" id="relatedTrack">
          @foreach($relatedProducts as $related)
            @include('web_frontend.partials.home-product-card', ['product' => $related])
          @endforeach
        </div>
        <button type="button" class="mh-arrow mh-arrow-next" data-related="1" aria-label="Next related products" hidden><i class="bi bi-chevron-right" aria-hidden="true"></i></button>
      </div>
    </section>
    @endif
@include('web_frontend.partials.save-to-collection')
@endsection

@section('scripts')
<script>
// Image Gallery Slider
document.addEventListener('DOMContentLoaded', function() {
    const mainImage = document.getElementById('mainProductImage');
    const thumbs = document.querySelectorAll('.thumb');
    const galleryArrows = document.querySelectorAll('.gallery-arrow, .pd-image-arrow');
    let currentImageIndex = 0;
    const images = [];

    // Collect all thumbnail images
    thumbs.forEach((thumb, index) => {
        const img = thumb.querySelector('img');
        if (img) {
            images.push({
                src: thumb.getAttribute('data-image'),
                thumbSrc: img.src
            });
        }
    });

    // Thumbnail click handler
    thumbs.forEach((thumb, index) => {
        thumb.addEventListener('click', function() {
            // Remove active class from all thumbs
            thumbs.forEach(t => t.classList.remove('active'));
            // Add active class to clicked thumb
            this.classList.add('active');
            // Update main image
            const newSrc = this.getAttribute('data-image');
            if (mainImage && newSrc) {
                mainImage.src = newSrc;
            }
            currentImageIndex = index;
        });
    });

    // The large picture in the pop-up follows the main picture
    const imagePopup = document.getElementById('imagePopup');
    const popupPicture = document.getElementById('imagePopupPicture');
    function showInPopup() {
        popupPicture.src = images[currentImageIndex] ? images[currentImageIndex].src : mainImage.src;
        document.getElementById('imagePopupCount').textContent = images.length > 1 ? (currentImageIndex + 1) + ' / ' + images.length : '';
    }
    imagePopup.classList.toggle('is-single', images.length < 2);
    document.getElementById('openImagePopup').addEventListener('click', function () {
        showInPopup();
        if (typeof imagePopup.showModal === 'function') { imagePopup.showModal(); } else { window.open(popupPicture.src, '_blank', 'noopener'); }
    });
    document.getElementById('imagePopupClose').addEventListener('click', function () { imagePopup.close(); });
    // A click on the dark area around the picture closes it; the arrow keys change the picture
    imagePopup.addEventListener('click', function (event) { if (event.target === imagePopup) { imagePopup.close(); } });
    imagePopup.addEventListener('keydown', function (event) {
        if (images.length < 2) { return; }
        if (event.key === 'ArrowLeft') { stepImage('prev'); } else if (event.key === 'ArrowRight') { stepImage('next'); }
    });

    // Arrow navigation, on the page and in the pop-up
    galleryArrows.forEach(arrow => {
        arrow.addEventListener('click', function() { stepImage(this.getAttribute('data-gallery')); });
    });

    function stepImage(direction) {
            if (!images.length) { return; }
            if (direction === 'next') {
                currentImageIndex = (currentImageIndex + 1) % images.length;
            } else if (direction === 'prev') {
                currentImageIndex = (currentImageIndex - 1 + images.length) % images.length;
            }

            // Update main image
            if (mainImage && images[currentImageIndex]) {
                mainImage.src = images[currentImageIndex].src;
            }

            // Update active thumbnail
            thumbs.forEach((thumb, index) => {
                thumb.classList.remove('active');
                if (index === currentImageIndex) {
                    thumb.classList.add('active');
                    // Thumbnails past the third are scrolled into view
                    if (!imagePopup.open) { thumb.scrollIntoView({ block: 'nearest', inline: 'nearest' }); }
                }
            });
            if (imagePopup.open) { showInPopup(); }
    }

    // Like: one per customer or browser; the count updates in place
    const likeButton = document.getElementById('likeButton');
    if (likeButton) {
        likeButton.addEventListener('click', function() {
            likeButton.disabled = true;
            fetch(likeButton.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            })
            .then(function (response) { if (!response.ok) { throw new Error(); } return response.json(); })
            .then(function (data) {
                likeButton.classList.toggle('liked', data.liked);
                likeButton.setAttribute('aria-pressed', data.liked ? 'true' : 'false');
                likeButton.querySelector('i').className = 'bi ' + (data.liked ? 'bi-heart-fill' : 'bi-heart');
                document.getElementById('likeCount').textContent = data.count;
            })
            .catch(function () { showQuoteMessage('Could not save your like. Please try again.', 'error'); })
            .finally(function () { likeButton.disabled = false; });
        });
    }

    // Share: the phone's share sheet where there is one, otherwise copy the link
    const shareButton = document.getElementById('shareButton');
    if (shareButton) {
        shareButton.addEventListener('click', function() {
            const data = { title: @json($product->name), url: window.location.href };
            if (navigator.share) {
                navigator.share(data).catch(function () {});
            } else if (navigator.clipboard) {
                navigator.clipboard.writeText(data.url)
                    .then(function () { showQuoteMessage('Link copied', 'ok'); })
                    .catch(function () { showQuoteMessage('Could not copy the link', 'error'); });
            }
        });
    }

    // Tabs functionality
    const tabs = document.querySelectorAll('.detail-tab');
    const panels = document.querySelectorAll('.detail-panel');

    tabs.forEach(tab => {
        tab.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');

            // Remove active class from all tabs
            tabs.forEach(t => t.classList.remove('active'));
            // Add active class to clicked tab
            this.classList.add('active');

            // Hide all panels
            panels.forEach(panel => {
                panel.classList.remove('active');
            });

            // Show target panel
            const targetPanel = document.getElementById(targetTab);
            if (targetPanel) {
                targetPanel.classList.add('active');
            }
        });
    });

    // Color swatch selection
    const colorSwatches = document.querySelectorAll('.color-swatch');
    const selectedColorSpan = document.getElementById('selectedColor');

    colorSwatches.forEach(swatch => {
        swatch.addEventListener('click', function() {
            colorSwatches.forEach(s => { s.classList.remove('selected'); s.setAttribute('aria-pressed', 'false'); });
            this.classList.add('selected');
            this.setAttribute('aria-pressed', 'true');
            const colorName = this.getAttribute('data-color');
            if (selectedColorSpan && colorName) {
                selectedColorSpan.textContent = colorName;
            }
        });
    });

    // Branding option selection
    const brandingOptions = document.querySelectorAll('.branding-option');
    brandingOptions.forEach(option => {
        option.addEventListener('click', function() {
            brandingOptions.forEach(o => {
                o.classList.remove('selected');
                o.setAttribute('aria-pressed', 'false');
                const icon = o.querySelector('i');
                if(icon) icon.className = 'bi bi-circle';
            });
            this.classList.add('selected');
            this.setAttribute('aria-pressed', 'true');
            const icon = this.querySelector('i');
            if(icon) icon.className = 'bi bi-check-circle';
        });
    });

    // Request a Sample: an on/off choice that goes into the quote with Add to Quote
    const sampleToggle = document.getElementById('sampleToggle');
    if (sampleToggle) {
        sampleToggle.addEventListener('click', function() {
            const on = this.getAttribute('aria-pressed') !== 'true';
            this.setAttribute('aria-pressed', on ? 'true' : 'false');
            this.classList.toggle('selected', on);
            this.querySelector('i').className = on ? 'bi bi-check-circle-fill' : 'bi bi-gift';
            this.querySelector('span').textContent = on ? 'Sample Requested' : 'Request a Sample';
        });
    }

    // What the customer picked on this page, for the quote
    function chosenOptions() {
        const options = {};
        const color = document.querySelector('.color-swatch.selected');
        const technique = document.querySelector('.branding-option.selected');
        if (color) { options.color = color.dataset.code; }
        if (technique) { options.printing_technique = technique.dataset.technique; }
        if (sampleToggle) { options.sample_requested = sampleToggle.getAttribute('aria-pressed') === 'true'; }
        return options;
    }

    // Quantity controls (+ / - buttons only): never below the MOQ, with a live total
    const qtyMinus = document.getElementById('qtyMinus');
    const qtyPlus = document.getElementById('qtyPlus');
    const quantityInput = document.getElementById('quantity');
    const moq = {{ $moq }};
    const moqUnit = @json($moqUnit);
    const basePrice = {{ $product->priceWithoutTier() }};
    // Same rule as Product::priceForQuantity() on the server
    const tiers = @json(collect($tier_prices)->map(function ($t) { return ['min' => (int) $t->min_qty, 'max' => $t->max_qty ? (int) $t->max_qty : null, 'price' => (float) $t->price]; })->values());

    function unitPriceFor(qty) {
        let match = null;
        tiers.forEach(function (t) {
            if (t.min <= qty && (t.max === null || t.max >= qty) && (match === null || t.min > match.min)) {
                match = t;
            }
        });
        return match ? match.price : basePrice;
    }

    function formatAed(value) {
        return 'AED ' + value.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function currentQty() {
        return parseInt(quantityInput.value, 10) || 0;
    }

    function refreshTotal() {
        const qty = Math.max(currentQty(), moq);
        const unit = unitPriceFor(qty);
        document.getElementById('totalPrice').textContent = formatAed(unit * qty);
        document.getElementById('unitPriceText').textContent = formatAed(unit) + ' per piece × ' + qty + ' ' + moqUnit;
        qtyMinus.disabled = currentQty() <= moq;
    }

    function setQty(qty) {
        quantityInput.value = Math.max(moq, qty);
        refreshTotal();
    }

    if (qtyMinus && qtyPlus && quantityInput) {
        qtyMinus.addEventListener('click', function() { setQty(currentQty() - 1); });
        qtyPlus.addEventListener('click', function() { setQty(currentQty() + 1); });
        // Typing a quantity: digits only, the total follows as you type, and anything below the MOQ becomes the MOQ when you leave the box
        quantityInput.addEventListener('input', function() {
            const digits = quantityInput.value.replace(/[^0-9]/g, '');
            if (digits !== quantityInput.value) { quantityInput.value = digits; }
            refreshTotal();
        });
        quantityInput.addEventListener('change', function() { setQty(currentQty()); });
        quantityInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') { e.preventDefault(); quantityInput.blur(); }
        });
        refreshTotal();
    }

    // WhatsApp: the message carries this product's name, link and what is picked on the page
    const whatsappProduct = document.getElementById('whatsappProduct');
    if (whatsappProduct) {
        whatsappProduct.addEventListener('click', function() {
            setQty(currentQty());
            const color = document.querySelector('.color-swatch.selected');
            const technique = document.querySelector('.branding-option.selected');
            const lines = ['Hello More Than Giftz, I am interested in this product:', @json($product->name), 'Quantity: ' + currentQty() + ' ' + @json($moqShort)];
            if (color) { lines.push('Color: ' + color.dataset.color); }
            if (technique) { lines.push('Branding: ' + technique.dataset.technique); }
            if (sampleToggle && sampleToggle.getAttribute('aria-pressed') === 'true') { lines.push('Sample requested'); }
            lines.push(@json(url()->current()));
            whatsappProduct.href = 'https://wa.me/' + whatsappProduct.dataset.number + '?text=' + encodeURIComponent(lines.join('\n'));
        });
    }

    // Add to Quote
    const addToQuoteBtn = document.getElementById('addToQuoteBtn');
    if (addToQuoteBtn) {
        addToQuoteBtn.addEventListener('click', function() {
            setQty(currentQty());
            addToQuoteBtn.disabled = true;
            fetch('/cart/add', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify(Object.assign({ product_id: {{ $product->id }}, quantity: currentQty() }, chosenOptions()))
            })
            .then(function (response) { return response.json(); })
            .then(function (data) {
                const cartCount = document.getElementById('cartCount');
                if (data.success && cartCount) cartCount.textContent = data.items;
                if (data.already) {
                    showQuoteMessage(data.message || 'This product is already in your quote.', 'info', data.cart_url);
                } else {
                    showQuoteMessage(data.success ? 'Added to Quote!' : (data.message || 'Could not add to quote'), data.success ? 'ok' : 'error');
                }
            })
            .catch(function () { showQuoteMessage('Could not add to quote. Please try again.', 'error'); })
            .finally(function () { addToQuoteBtn.disabled = false; });
        });
    }

    // type: 'ok' (green), 'info' (gold, e.g. already in the quote) or 'error' (red); link = optional "View Quote" link
    function showQuoteMessage(message, type, link) {
        const colours = { ok: '#15171a', info: '#15171a', error: '#15171a' };
        document.querySelectorAll('.quote-note').forEach(function (n) { n.remove(); });
        const note = document.createElement('div');
        note.className = 'quote-note';
        note.setAttribute('role', 'status');
        note.style.cssText = 'position:fixed;top:20px;right:20px;max-width:calc(100vw - 40px);display:flex;align-items:center;gap:14px;color:#fff;padding:12px 18px 12px 24px;border-radius:8px;z-index:2000;font-weight:600;box-shadow:0 8px 24px rgba(0,0,0,.18);background:' + (colours[type] || colours.error);
        const text = document.createElement('span');
        text.textContent = message;
        note.appendChild(text);
        if (link) {
            const a = document.createElement('a');
            a.href = link;
            a.textContent = 'View Quote';
            a.style.cssText = 'flex:none;padding:6px 12px;border-radius:5px;background:#fff;color:#15171a;font-size:13px;font-weight:700;text-decoration:none;';
            note.appendChild(a);
        }
        document.body.appendChild(note);
        setTimeout(function () { note.remove(); }, link ? 4000 : 2500);
    }
});
</script>
<script>
// Related products: the arrows move one screen of cards and hide when there is nothing more on that side
(function () {
    var track = document.getElementById('relatedTrack');
    if (!track) { return; }
    var arrows = document.querySelectorAll('[data-related]');
    function refresh() {
        var end = track.scrollWidth - track.clientWidth;
        arrows.forEach(function (arrow) {
            arrow.hidden = arrow.dataset.related === '1' ? track.scrollLeft >= end - 2 : track.scrollLeft <= 2;
        });
    }
    arrows.forEach(function (arrow) {
        arrow.addEventListener('click', function () { track.scrollBy({ left: arrow.dataset.related * track.clientWidth, behavior: 'smooth' }); });
    });
    track.addEventListener('scroll', refresh, { passive: true });
    window.addEventListener('resize', refresh);
    refresh();
})();
</script>
<script>
// Product video: opens in a pop-up player; closing it stops the video
(function () {
    var dialog = document.getElementById('productVideo');
    if (!dialog) { return; }
    var frame = dialog.querySelector('.pd-video-frame');
    var kind = dialog.dataset.kind;
    var url = dialog.dataset.url;

    function open() {
        if (kind === 'link' || typeof dialog.showModal !== 'function') {
            window.open(url, '_blank', 'noopener');
            return;
        }
        if (kind === 'file') {
            var video = document.createElement('video');
            video.src = url;
            video.controls = true;
            video.autoplay = true;
            video.playsInline = true;
            frame.appendChild(video);
        } else {
            var iframe = document.createElement('iframe');
            iframe.src = url;
            iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            iframe.allowFullscreen = true;
            iframe.title = dialog.getAttribute('aria-label');
            frame.appendChild(iframe);
        }
        dialog.showModal();
    }

    document.querySelectorAll('[data-video-open]').forEach(function (button) {
        button.addEventListener('click', open);
    });
    dialog.querySelector('[data-video-close]').addEventListener('click', function () { dialog.close(); });
    // A click on the dark area around the player closes it
    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) { dialog.close(); }
    });
    dialog.addEventListener('close', function () { frame.innerHTML = ''; });
})();
</script>
@endsection