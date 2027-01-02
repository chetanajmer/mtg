{{-- One event under "Upcoming & Ongoing" on the Exhibition Events page: date | picture | what and when | buttons --}}
@php
  $isLive = $event->status() === 'live';
  $first = $event->start_date ?: $event->end_date;
  $last = $event->end_date && !$event->end_date->isSameDay($first) ? $event->end_date : null;
  $daysLeft = (int) now()->startOfDay()->diffInDays($last ?: $first, false);
  if ($isLive) {
    $note = $daysLeft <= 0 ? 'Last day today' : ($daysLeft === 1 ? 'Ends tomorrow' : 'Ends in ' . $daysLeft . ' days');
  } else {
    $note = $event->whenLabel();
  }
  $length = $last && $event->start_date ? (int) $first->diffInDays($last) + 1 : 1;
@endphp
<article class="ev-row{{ $isLive ? ' is-live' : '' }}">
  <div class="ev-row-dates" aria-hidden="true">
    <div><strong>{{ $first->format('j') }}</strong><span>{{ $first->format('M Y') }}</span></div>
    @if($last)
      <i>to</i>
      <div><strong>{{ $last->format('j') }}</strong><span>{{ $last->format('M Y') }}</span></div>
    @endif
  </div>
  <div class="ev-row-media{{ $event->imageUrl() ? '' : ' is-blank' }}">
    @if($event->imageUrl())
      <img src="{{ resized_image_url($event->imageUrl(), 800) }}" alt="" loading="lazy">
    @else
      <div class="ev-placeholder"><i class="bi bi-calendar2-week" aria-hidden="true"></i></div>
    @endif
  </div>
  <div class="ev-row-text">
    <h4>{{ $event->name }}</h4>
    <p class="ev-date"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $event->dateRange() }}{{ $length > 1 ? ' (' . $length . ' days)' : '' }}</p>
    <p class="ev-row-note"><i class="bi bi-clock" aria-hidden="true"></i> {{ $note }}</p>
  </div>
  <div class="ev-row-actions">
    @if($whatsappDigits)
      <a class="ev-btn ev-btn-dark" href="https://wa.me/{{ $whatsappDigits }}?text={{ rawurlencode('Hello, I would like to meet your team at ' . $event->name . '.') }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> Book a meeting</a>
    @endif
    @if($event->start_date)
      <button type="button" class="ev-btn ev-btn-light" data-calendar='{{ $calendar($event) }}'><i class="bi bi-calendar-plus" aria-hidden="true"></i> Add to calendar</button>
    @endif
  </div>
</article>
