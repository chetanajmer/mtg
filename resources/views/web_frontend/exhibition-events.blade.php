@extends('web_frontend.layouts.app')

@section('title', 'Exhibition Events | More Than Giftz')
@section('meta')
  <meta name="description" content="Meet More Than Giftz at exhibitions and trade shows. See our upcoming and past events.">
@endsection

@section('styles')
<link rel="stylesheet" href="{{ asset('web_frontend/assets/css/events.css') }}?v={{ filemtime(public_path('web_frontend/assets/css/events.css')) }}">
@endsection

@php
  $whatsappDigits = preg_replace('/\D/', '', (string) config('company.whatsapp'));
  // Data for "Add to calendar" (an .ics file made in the browser)
  $calendar = function ($event) {
    $end = ($event->end_date ?: $event->start_date)->copy()->addDay();
    return json_encode([
      'name' => $event->name,
      'start' => $event->start_date->format('Ymd'),
      'end' => $end->format('Ymd'),
    ]);
  };
  $featured = $current->first();
  $others = $current->slice(1);
  $counts = [
    'On now' => $current->where(fn ($e) => $e->status() === 'live')->count(),
    'Upcoming' => $current->where(fn ($e) => $e->status() === 'upcoming')->count(),
    'Past events' => $past->count(),
  ];
  // With a banner (admin: Banners > Page Banners) the title, text and counts are on it; without one they are in the black box
  $pageBanner = rescue(function () { return \App\Models\PageBanner::pick(request()); }, null, false);
@endphp

@if($pageBanner)
@section('banner_text')
  <span class="ev-eyebrow"><i class="bi bi-calendar-event" aria-hidden="true"></i> Meet us in person</span>
  <h1>Exhibition Events</h1>
  <p>See our latest corporate gifts up close, try the branding options and talk to our team at the exhibitions and trade shows we take part in.</p>
  <div class="ev-banner-counts">
    @foreach($counts as $label => $count)
      <span><strong>{{ $count }}</strong> {{ $label }}</span>
    @endforeach
  </div>
@endsection
@endif

@section('content')
<main class="ev-page">

  {{-- Hero --}}
  @if(!$pageBanner)
  <section class="ev-hero">
    <div class="ev-hero-text">
      <span class="ev-eyebrow"><i class="bi bi-calendar-event" aria-hidden="true"></i> Meet us in person</span>
      <h1>Exhibition Events</h1>
      <p>See our latest corporate gifts up close, try the branding options and talk to our team at the exhibitions and trade shows we take part in.</p>
    </div>
    <div class="ev-hero-stats">
      @foreach($counts as $label => $count)
        <div><strong>{{ $count }}</strong><span>{{ $label }}</span></div>
      @endforeach
    </div>
  </section>
  @endif

  {{-- On now and upcoming --}}
  <section class="ev-section" aria-labelledby="evUpcoming">
    <div class="ev-head">
      <h2 id="evUpcoming">Upcoming &amp; Ongoing</h2>
      <span class="ev-head-line" aria-hidden="true"></span>
    </div>

    @if($featured)
      <article class="ev-featured">
        <div class="ev-featured-media">
          @if($featured->imageUrl())
            <img src="{{ resized_image_url($featured->imageUrl(), 1200) }}" alt="{{ $featured->name }}">
          @else
            <div class="ev-placeholder"><i class="bi bi-calendar2-week" aria-hidden="true"></i></div>
          @endif
          <span class="ev-badge ev-badge-{{ $featured->status() }}">{{ $featured->whenLabel() }}</span>
        </div>
        <div class="ev-featured-body">
          <span class="ev-kicker">{{ $featured->status() === 'live' ? 'Happening now' : 'Next event' }}</span>
          <h3>{{ $featured->name }}</h3>
          <p class="ev-date"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $featured->dateRange() }}</p>
          @if($featured->status() === 'upcoming')
            <div class="ev-countdown" data-start="{{ $featured->start_date->format('Y-m-d') }}" aria-label="Time until the event starts">
              <div><strong data-unit="days">{{ $featured->daysToStart() }}</strong><span>Days</span></div>
              <div><strong data-unit="hours">00</strong><span>Hours</span></div>
              <div><strong data-unit="minutes">00</strong><span>Minutes</span></div>
            </div>
          @else
            <p class="ev-live-note"><span class="ev-dot" aria-hidden="true"></span> Visit us today — the event runs until {{ ($featured->end_date ?: $featured->start_date)->format('j M Y') }}.</p>
          @endif
          <div class="ev-actions">
            @if($featured->start_date)
              <button type="button" class="ev-btn ev-btn-dark" data-calendar='{{ $calendar($featured) }}'><i class="bi bi-calendar-plus" aria-hidden="true"></i> Add to calendar</button>
            @endif
            @if($whatsappDigits)
              <a class="ev-btn ev-btn-light" href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode('Hello, I would like to meet your team at ' . $featured->name . '.') }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> Book a meeting</a>
            @endif
          </div>
        </div>
      </article>

      @if($others->count())
        <div class="ev-grid">
          @foreach($others as $event)
            @include('web_frontend.partials.event-card', ['event' => $event, 'calendar' => $calendar])
          @endforeach
        </div>
      @endif
    @else
      <div class="ev-empty">
        <i class="bi bi-calendar-x" aria-hidden="true"></i>
        <h3>No upcoming events right now</h3>
        <p>New exhibitions are added here as soon as they are confirmed. Meanwhile, our team is happy to show you samples.</p>
        <a class="ev-btn ev-btn-dark" href="{{ route('custom-order.create') }}">Request a Quote</a>
      </div>
    @endif
  </section>

  {{-- Yearly calendar: the big exhibitions by month, with tags (admin: Products > Exhibition Calendar) --}}
  @if($yearCalendar->count())
    @php
      $months = \App\Models\ExhibitionCalendarItem::MONTHS;
      $thisMonth = (int) now()->format('n');
      // Start the year at the current month so the next exhibitions come first
      $order = array_merge(range($thisMonth, 12), $thisMonth > 1 ? range(1, $thisMonth - 1) : []);
    @endphp
    <section class="ev-section" aria-labelledby="evCalendar" id="calendar">
      <div class="ev-head">
        <h2 id="evCalendar">Exhibition Calendar</h2>
        <span class="ev-head-line" aria-hidden="true"></span>
      </div>
      <div class="ev-cal-box">
        <p class="ev-cal-intro">The big UAE exhibitions of the year, month by month. Planning to exhibit or visit? Order your branded giveaways early so they are ready in time.</p>
        @if($tags->count())
          <div class="ev-cal-tags" role="group" aria-label="Filter by tag">
            <button type="button" class="ev-cal-tag is-active" data-tag="">All</button>
            @foreach($tags as $tag)<button type="button" class="ev-cal-tag" data-tag="{{ $tag }}">{{ $tag }}</button>@endforeach
          </div>
        @endif
        <div class="ev-cal-grid">
          @foreach($order as $m)
            @php $items = $yearCalendar->get($m, collect()); @endphp
            <div class="ev-cal-month{{ $m === $thisMonth ? ' is-now' : '' }}{{ $items->isEmpty() ? ' is-empty' : '' }}">
              <div class="ev-cal-month-head">
                <span class="ev-cal-month-name">{{ $months[$m] }}</span>
                @if($m === $thisMonth)<span class="ev-cal-now">This month</span>@endif
              </div>
              @forelse($items as $item)
                <div class="ev-cal-item" data-tag="{{ $item->tag }}">
                  <strong>{{ $item->name }}</strong>
                  @if($item->tag)<span class="ev-cal-chip">{{ $item->tag }}</span>@endif
                </div>
              @empty
                <div class="ev-cal-none">No major exhibitions</div>
              @endforelse
            </div>
          @endforeach
        </div>
        <div class="ev-cal-foot">
          <span>Exact dates are announced by the organisers each year.</span>
          <a class="ev-btn ev-btn-dark" href="{{ route('custom-order.create') }}">Plan exhibition gifts</a>
        </div>
      </div>
    </section>
  @endif

  {{-- Past --}}
  @if($past->count())
    <section class="ev-section" aria-labelledby="evPast">
      <div class="ev-head">
        <h2 id="evPast">Past Events</h2>
        <span class="ev-head-line" aria-hidden="true"></span>
      </div>
      <div class="ev-grid ev-grid-past">
        @foreach($past as $event)
          @include('web_frontend.partials.event-card', ['event' => $event, 'calendar' => null])
        @endforeach
      </div>
    </section>
  @endif

  {{-- Call to action --}}
  <section class="ev-cta">
    <div>
      <h2>Can't make it to an event?</h2>
      <p>Tell us what you need and we will send ideas, prices and samples to your office.</p>
    </div>
    <div class="ev-actions">
      <a class="ev-btn ev-btn-gold" href="{{ route('custom-order.create') }}">Request a Quote</a>
      @if($whatsappDigits)
        <a class="ev-btn ev-btn-outline" href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> Chat with us</a>
      @endif
    </div>
  </section>
</main>
@endsection

@section('scripts')
<script>
// Exhibition Calendar: show only the exhibitions with the chosen tag
document.querySelectorAll('.ev-cal-tag').forEach(function (button) {
  button.addEventListener('click', function () {
    var tag = button.dataset.tag;
    document.querySelectorAll('.ev-cal-tag').forEach(function (b) { b.classList.toggle('is-active', b === button); b.setAttribute('aria-pressed', b === button ? 'true' : 'false'); });
    document.querySelectorAll('.ev-cal-item').forEach(function (item) { item.hidden = tag !== '' && item.dataset.tag !== tag; });
    document.querySelectorAll('.ev-cal-month').forEach(function (month) {
      var shown = month.querySelectorAll('.ev-cal-item:not([hidden])').length;
      month.classList.toggle('is-filtered-out', tag !== '' && !shown);
    });
  });
});
</script>
<script>
(function () {
    // Countdown to the next event (counts to midnight of its first day, site time)
    var box = document.querySelector('.ev-countdown');
    if (box) {
        var start = new Date(box.dataset.start + 'T00:00:00');
        var tick = function () {
            var left = Math.max(0, start - new Date());
            var units = { days: Math.floor(left / 864e5), hours: Math.floor(left / 36e5) % 24, minutes: Math.floor(left / 6e4) % 60 };
            Object.keys(units).forEach(function (unit) {
                box.querySelector('[data-unit="' + unit + '"]').textContent = String(units[unit]).padStart(2, '0');
            });
        };
        tick();
        setInterval(tick, 30000);
    }

    // Add to calendar: downloads a small .ics file the phone or computer calendar opens
    document.querySelectorAll('[data-calendar]').forEach(function (button) {
        button.addEventListener('click', function () {
            var event = JSON.parse(button.dataset.calendar);
            var clean = function (text) { return String(text).replace(/[\\,;]/g, '\\$&').replace(/\n/g, ' '); };
            var ics = [
                'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//More Than Giftz//Events//EN', 'BEGIN:VEVENT',
                'UID:' + event.start + '-' + event.name.replace(/\W+/g, '') + '@morethangiftz',
                'DTSTAMP:' + new Date().toISOString().replace(/[-:]/g, '').split('.')[0] + 'Z',
                'DTSTART;VALUE=DATE:' + event.start, 'DTEND;VALUE=DATE:' + event.end,
                'SUMMARY:' + clean(event.name + ' - More Than Giftz'),
                'URL:' + location.href,
                'END:VEVENT', 'END:VCALENDAR'
            ].join('\r\n');
            var link = document.createElement('a');
            link.href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar' }));
            link.download = event.name.replace(/[^\w ]+/g, '').trim().replace(/\s+/g, '-') + '.ics';
            document.body.appendChild(link);
            link.click();
            setTimeout(function () { URL.revokeObjectURL(link.href); link.remove(); }, 500);
        });
    });
})();
</script>
@endsection
