  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'More Than Giftz')</title>
  @include('partials.favicon')
  @yield('meta')

  <!-- Bootstrap 5 + Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/style.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/style.css')) }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/wishlist.css') }}?v={{ @filemtime(public_path('web_frontend/assets/css/wishlist.css')) }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/membership.css') }}?v={{ @filemtime(public_path('web_frontend/assets/css/membership.css')) }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/corporate-gifting-planner.css') }}?v={{ @filemtime(public_path('web_frontend/assets/css/corporate-gifting-planner.css')) }}">
  @yield('styles')
