  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'More Than Giftz')</title>
  @include('partials.favicon')
  @yield('meta')
  @yield('share_preview')

  <!-- Bootstrap 5 + Bootstrap Icons -->
  {{-- The home page gets its own short styles inside the page (partials/site-chrome-head) --}}
  @unless(request()->is('/'))
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  @endunless
  {{-- Speed: the icons load without holding back the page (media="print" until they have arrived) --}}
  <style id="iconSpace">/* Keeps room for the icons until then, so nothing moves */ .bi { display: inline-block; width: 1em; height: 1em; vertical-align: -.125em; }</style>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet" media="print" onload="this.onload=null;this.media='all';var s=document.getElementById('iconSpace');s&&s.remove()">
  <noscript><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet"></noscript>

  @unless(request()->is('/'))
  <!-- Custom CSS -->
  {{-- Speed: joined into one file (App\Support\AdminAssets::siteCss); a changed file makes a new one --}}
  @foreach(\App\Support\AdminAssets::siteCss('site', ['style.css', 'wishlist.css', 'membership.css', 'corporate-gifting-planner.css']) as $url)
  <link rel="stylesheet" href="{{ $url }}">
  @endforeach
  @endunless
  @yield('styles')
