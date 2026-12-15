@extends('web_frontend.layouts.app')

@section('title', 'Our Location | More Than Giftz')
@section('meta')
  <meta name="description" content="Visit More Than Giftz at Office 201, Al Safa Commercial Building, Bur Dubai, UAE.">
@endsection
@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/info-pages.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/info-pages.css')) }}">
@endsection

@php
  $address = \App\Http\Controllers\Frontend\InfoPageController::ADDRESS;
  $mapLink = \App\Http\Controllers\Frontend\InfoPageController::MAP_LINK;
  $embed = 'https://www.google.com/maps?q=' . rawurlencode('Al Safa Commercial Building, Bur Dubai, Dubai') . '&output=embed';
@endphp

@section('content')
<main class="ip-page">
  <section class="ip-hero">
    <span class="ip-eyebrow"><i class="bi bi-geo-alt" aria-hidden="true"></i> Our Location</span>
    <h1>Visit our office in Bur Dubai</h1>
    <p>Come and see our gifts and branding samples, or talk to our team about your next corporate gifting project.</p>
  </section>

  <section class="ip-location" aria-labelledby="ipOffice">
    <div class="ip-location-info">
      <h2 id="ipOffice">More Than Giftz</h2>
      <div class="ip-address">
        <i class="bi bi-geo-alt-fill" aria-hidden="true"></i>
        <div><strong>Office Address</strong><span>Office 201, Al Safa Commercial Building<br>Bur Dubai, Dubai, United Arab Emirates</span></div>
      </div>
      @include('web_frontend.info._contact')
      <div class="ip-actions">
        <a class="ip-btn is-gold" href="{{ $mapLink }}" target="_blank" rel="noopener"><i class="bi bi-sign-turn-right" aria-hidden="true"></i> Get Directions</a>
        <a class="ip-btn is-ghost" href="{{ url('contactus') }}">Contact Us</a>
      </div>
    </div>
    <iframe class="ip-map" title="Map: {{ $address }}" src="{{ $embed }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
  </section>
</main>
@endsection
