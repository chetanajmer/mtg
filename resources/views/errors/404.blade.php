@extends('web_frontend.layouts.app')

@section('title', 'Page not found | More Than Giftz')

@section('styles')
<style>
  .nf { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 10px; min-height: 52vh; padding: 48px 20px; background: #fff; text-align: center; }
  .nf-code { font-family: 'Playfair Display', Georgia, serif; font-size: 76px; font-weight: 700; line-height: 1; color: #15171a; }
  .nf h1 { margin: 0; font-size: 24px; font-weight: 800; color: #15171a; }
  .nf p { max-width: 460px; margin: 0; font-size: 15px; color: #5d6168; }
  .nf-actions { display: flex; flex-wrap: wrap; justify-content: center; gap: 10px; margin-top: 14px; }
  .nf-actions a { display: inline-flex; align-items: center; gap: 8px; height: 44px; padding: 0 22px; border: 1px solid #15171a; font-size: 14px; font-weight: 700; text-decoration: none; }
  .nf-home { background: #15171a; color: #fff; }
  .nf-home:hover { background: #33363b; color: #fff; }
  .nf-search { background: #fff; color: #15171a; }
  .nf-search:hover { background: #15171a; color: #fff; }
</style>
@endsection

@section('content')
<section class="nf">
  <span class="nf-code">404</span>
  <h1>Page not found</h1>
  <p>Sorry, we couldn't find that page. It may have moved, or the link may be out of date.</p>
  <div class="nf-actions">
    <a class="nf-home" href="{{ url('/') }}"><i class="bi bi-house" aria-hidden="true"></i> Back to Home</a>
    <a class="nf-search" href="{{ route('home.search') }}"><i class="bi bi-search" aria-hidden="true"></i> Search our gifts</a>
  </div>
</section>
@endsection
