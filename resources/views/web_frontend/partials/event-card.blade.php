{{-- One event on the Exhibition Events page. $calendar: function giving the "Add to calendar" data, or null for past events --}}
<article class="ev-card ev-card-{{ $event->status() }}">
  <div class="ev-card-media">
    @if($event->imageUrl())
      <img src="{{ resized_image_url($event->imageUrl(), 800) }}" alt="{{ $event->name }}" loading="lazy">
    @else
      <div class="ev-placeholder"><i class="bi bi-calendar2-week" aria-hidden="true"></i></div>
    @endif
    <span class="ev-badge ev-badge-{{ $event->status() }}">{{ $event->whenLabel() }}</span>
  </div>
  <div class="ev-card-body">
    @if($event->start_date)
      <div class="ev-card-day" aria-hidden="true"><strong>{{ $event->start_date->format('d') }}</strong><span>{{ $event->start_date->format('M') }}</span></div>
    @endif
    <div class="ev-card-text">
      <h3>{{ $event->name }}</h3>
      <p class="ev-date"><i class="bi bi-calendar3" aria-hidden="true"></i> {{ $event->dateRange() }}</p>
      @if($calendar && $event->start_date)
        <button type="button" class="ev-link" data-calendar='{{ $calendar($event) }}'><i class="bi bi-calendar-plus" aria-hidden="true"></i> Add to calendar</button>
      @endif
    </div>
  </div>
</article>
