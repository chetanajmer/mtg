  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  {{-- Speed: loaded without holding back the page; the text shows in a plain font until then --}}
  <link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet" media="print" onload="this.onload=null;this.media='all'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Nunito+Sans:wght@400;600;700;800&family=Playfair+Display:wght@700&display=swap" rel="stylesheet"></noscript>
  @if(request()->is('/'))
  {{-- Speed: the first page most visitors see, so its styles come with it instead of in five more files --}}
  <style>{!! \App\Support\InlineCss::of(['web_frontend/assets/css/home-base.css', 'web_frontend/assets/css/typography.css', 'web_frontend/assets/css/home.css', 'web_frontend/assets/css/site-chrome.css', 'web_frontend/assets/css/boxed-layout.css']) !!}</style>
  @else
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/typography.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/typography.css')) }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/home.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/home.css')) }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/site-chrome.css') }}?v={{ @filemtime(public_path('web_frontend/assets/css/site-chrome.css')) }}">
  <link rel="stylesheet" href="{{ asset('web_frontend/assets/css/boxed-layout.css') }}?v={{ @filemtime(public_path('web_frontend/assets/css/boxed-layout.css')) }}">
  @endif
