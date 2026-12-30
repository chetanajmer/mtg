{{-- Customer portal sidebar with the company logo on top. Needs $active: the key of the open page, e.g. 'orders'. --}}
@php
  $portalLogo = \App\Models\Storeuser::whereKey(session('userid'))->value('logo');
  $portalLinks = [
      'dashboard' => [route('corporate.portal'), 'bi-gift', 'Dashboard'],
      'orders' => [url('/orders'), 'bi-cart3', 'Orders'],
      'addresses' => [url('/corporate-addresses'), 'bi-geo-alt', 'Addresses'],
      'assets' => [route('branding-assets.index'), 'bi-image', 'Branding Assets'],
      'collections' => [url('/collections-all'), 'bi-bookmark', 'Saved Collections'],
      'employees' => [route('corporate.employees'), 'bi-people-fill', 'Employees'],
      'reports' => [route('corporate.reports'), 'bi-bar-chart-line', 'Reports'],
      'planner' => [route('planner.index'), 'bi-calculator', 'Budget Planner'],
      'settings' => [route('corporate.account-settings'), 'bi-gear', 'Account Settings'],
  ];
@endphp
<aside class="sidebar">
  <div class="portal-id">
    @if($portalLogo)
      <img src="{{ asset('storage/' . $portalLogo) }}" alt="Company logo">
    @elseif(session('member_id'))
      <span class="portal-nologo"><i class="bi bi-buildings"></i></span>
    @else
      <a class="portal-nologo" href="{{ route('corporate.account-settings') }}#logo"><i class="bi bi-buildings"></i>Add your logo</a>
    @endif
    <strong>Welcome, {{ session('fullname') ?? session('username') ?? 'User' }}</strong>
  </div>
  <nav aria-label="My account">
    @foreach($portalLinks as $key => [$href, $icon, $label])
      <a href="{{ $href }}" @if($key === ($active ?? '')) class="active" aria-current="page" @endif><i class="bi {{ $icon }}"></i>{{ $label }}</a>
    @endforeach
    <a class="logout" href="{{ route('corporate.logout') }}"><i class="bi bi-box-arrow-right"></i>Logout</a>
  </nav>
</aside>
