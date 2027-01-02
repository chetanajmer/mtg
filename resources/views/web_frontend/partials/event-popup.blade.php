{{-- Upcoming events pop-up: events on now or starting within a month (ExhibitionEvent::ANNOUNCE_DAYS) appear when the
     site opens. Once a day per browser; not on the Exhibition Events page itself, the login and register forms, nor over the welcome message. --}}
@php
  $announce = request()->is('events', 'corporate/login', 'corporate/register') || session('account_created') ? collect() : rescue(function () {
    return \App\Models\ExhibitionEvent::toAnnounce()->whereNotNull('name')->where('name', '!=', '')
      ->orderBy('start_date')->take(3)->get();
  }, collect(), false);
@endphp
@if($announce->count())
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/events.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/events.css')) }}" media="print" onload="this.onload=null;this.media='all'">
<div class="evp-backdrop" id="eventPopup" role="dialog" aria-modal="true" aria-labelledby="eventPopupTitle" hidden
     data-key="{{ $announce->pluck('id')->implode('-') }}">
  <div class="evp-box">
    <div class="evp-top">
      <span class="evp-eyebrow"><i class="bi bi-stars" aria-hidden="true"></i> Upcoming Exhibition</span>
      <h2 id="eventPopupTitle">{{ $announce->count() === 1 ? 'Meet us at ' . $announce->first()->name : 'Meet us at our upcoming events' }}</h2>
      <p>See our latest corporate gifts in person and talk to our team.</p>
      <button type="button" class="evp-close" data-evp-close aria-label="Close"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
    </div>
    <ul class="evp-list">
      @foreach($announce as $event)
        <li class="evp-item">
          <div class="evp-thumb">
            @if($event->imageUrl())
              <img src="{{ resized_image_url($event->imageUrl(), 320) }}" alt="" loading="lazy">
            @else
              <div class="ev-placeholder"><i class="bi bi-calendar2-week" aria-hidden="true"></i></div>
            @endif
          </div>
          <div class="evp-info">
            <strong>{{ $event->name }}</strong>
            <span><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $event->dateRange() }}</span>
          </div>
          <span class="evp-when {{ $event->status() === 'live' ? 'live' : '' }}">{{ $event->whenLabel() }}</span>
        </li>
      @endforeach
    </ul>
    <div class="evp-actions">
      <a class="ev-btn ev-btn-gold" href="{{ route('web.events') }}#upcoming"><i class="bi bi-calendar-event" aria-hidden="true"></i> View Events</a>
      <button type="button" class="ev-btn ev-btn-light" data-evp-close>Maybe later</button>
    </div>
  </div>
</div>
<script>
(function () {
    var popup = document.getElementById('eventPopup');
    if (!popup) { return; }
    // Shown again only on another day, or when the list of events changes
    var storeKey = 'mtgEventPopup';
    var seen = popup.dataset.key + '|' + new Date().toDateString();
    try { if (localStorage.getItem(storeKey) === seen) { return; } } catch (e) {}

    function close() {
        popup.classList.remove('open');
        document.removeEventListener('keydown', onKey);
        setTimeout(function () { popup.hidden = true; }, 250);
        try { localStorage.setItem(storeKey, seen); } catch (e) {}
    }
    function onKey(event) { if (event.key === 'Escape') { close(); } }

    window.addEventListener('load', function () {
        setTimeout(function () {
            if (document.getElementById('welcomeModal')) { return; }
            popup.hidden = false;
            requestAnimationFrame(function () { popup.classList.add('open'); });
            popup.querySelector('.evp-close').focus({ preventScroll: true });
            document.addEventListener('keydown', onKey);
        }, 1200);
    });
    popup.querySelectorAll('[data-evp-close]').forEach(function (button) { button.addEventListener('click', close); });
    popup.addEventListener('click', function (event) { if (event.target === popup) { close(); } });
    // Following "View Events" also counts as seen
    popup.querySelector('a.ev-btn').addEventListener('click', function () {
        try { localStorage.setItem(storeKey, seen); } catch (e) {}
    });
})();
</script>
@endif
