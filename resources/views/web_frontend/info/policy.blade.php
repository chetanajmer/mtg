@extends('web_frontend.layouts.app')

{{-- The policy and help pages of config/policy_pages.php (InfoPageController::policy) --}}
@section('title', $page['title'] . ' | More Than Giftz')
@section('meta')
  <meta name="description" content="{{ $page['description'] }}">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@section('content')
<main class="ip-page">
  <section class="ip-hero">
    <span class="ip-eyebrow"><i class="bi {{ $page['icon'] }}" aria-hidden="true"></i> {{ $page['eyebrow'] }}</span>
    <h1>{{ $page['title'] }}</h1>
    <p>{{ $page['intro'] }}</p>
    @if(!empty($page['effective']))
      <div class="ip-meta">Effective Date: {{ $page['effective'] }} &nbsp;·&nbsp; Website: morethangiftz.com</div>
    @endif
  </section>

  <section class="ip-section">
    <div class="ip-policy-layout">
      <aside class="ip-policy-toc" aria-label="On this page">
        <strong>On this page</strong>
        <ol>
          @foreach($page['sections'] as [$id, $title])<li><a href="#{{ $id }}">{{ $title }}</a></li>@endforeach
          <li><a href="#contact">Contact Us</a></li>
        </ol>
      </aside>

      <div class="ip-policy">
        @foreach($page['sections'] as [$id, $title, $html])
          <section id="{{ $id }}">
            <h2>{{ $loop->iteration }}. {{ $title }}</h2>
            {!! str_replace('href="@/', 'href="' . e(url('/')) . '/', $html) !!}
          </section>
        @endforeach
        <section id="contact">
          <h2>{{ count($page['sections']) + 1 }}. Contact Us</h2>
          <p>Questions? Our team is happy to help by email, phone or WhatsApp.</p>
          @include('web_frontend.info._contact')
        </section>
      </div>
    </div>
  </section>
</main>
@endsection
