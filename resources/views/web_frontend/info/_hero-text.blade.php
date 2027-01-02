{{-- Title and text of a policy page or Branding Methods: on the page banner, or in a white box when there is no banner --}}
@if(!empty($eyebrow))<span class="ip-eyebrow">{{ $eyebrow }}</span>@endif
<h1>{{ $title }}</h1>
<p>{{ $intro }}</p>
@if(!empty($effective))
  <div class="ip-meta">Effective Date: {{ $effective }} &nbsp;·&nbsp; Website: morethangiftz.com</div>
@endif
