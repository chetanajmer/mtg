{{-- Title and text of a policy page or Branding Methods: on the page banner, or in the black box when there is no banner --}}
<span class="ip-eyebrow"><i class="bi {{ $icon }}" aria-hidden="true"></i> {{ $eyebrow }}</span>
<h1>{{ $title }}</h1>
<p>{{ $intro }}</p>
@if(!empty($effective))
  <div class="ip-meta">Effective Date: {{ $effective }} &nbsp;·&nbsp; Website: morethangiftz.com</div>
@endif
