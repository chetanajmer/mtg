<!doctype html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'More Than Giftz')</title>
  @include('partials.favicon')
  @yield('meta')

  <!-- Bootstrap 5 + Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Custom CSS -->
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/style.css') }}">
  <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
  @yield('styles')
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/typography.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/typography.css')) }}">
</head>

<body class="mat-typography auth-body">
@include('web_frontend.partials.site-loader')

@yield('content')

@include('web_frontend.partials.scripts')

@yield('scripts')

</body>

</html>
