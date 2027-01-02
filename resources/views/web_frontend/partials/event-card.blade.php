{{-- One event under "Past Events" on the Exhibition Events page: date | name and dates | small picture (only if there is one) --}}
@php $first = $event->start_date ?: $event->end_date; @endphp
<article class="ev-past">
  @if($first)
    <div class="ev-past-day" aria-hidden="true"><strong>{{ $first->format('j') }}</strong><span>{{ $first->format('M Y') }}</span></div>
  @endif
  <div class="ev-past-text">
    <h3>{{ $event->name }}</h3>
    <p class="ev-date"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $event->dateRange() }}</p>
    <span class="ev-past-tag"><i class="bi bi-check2" aria-hidden="true"></i> {{ $event->whenLabel() }}</span>
  </div>
  @if($event->imageUrl())
    <img class="ev-past-pic" src="{{ resized_image_url($event->imageUrl(), 320) }}" alt="" loading="lazy">
  @endif
</article>
