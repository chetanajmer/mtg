{{-- Page links as on the category pages: < 1 2 3 4 5 … 12 >. Pass $paginator (a LengthAwarePaginator). --}}
@if($paginator->lastPage() > 1)
  @php
    $last = $paginator->lastPage();
    $current = $paginator->currentPage();
    if ($last <= 7) {
        $pageLinks = range(1, $last);
    } else {
        // Five pages around the current one, plus the first and last; … only where pages are skipped
        $start = max(1, min($current - 2, $last - 4));
        $end = min($last, $start + 4);
        $pageLinks = range($start, $end);
        if ($start > 1) {
            array_unshift($pageLinks, ...($start > 2 ? [1, '...'] : [1]));
        }
        if ($end < $last) {
            array_push($pageLinks, ...($end < $last - 1 ? ['...', $last] : [$last]));
        }
    }
  @endphp
  <nav class="cp-pages" aria-label="Pages">
    <a class="{{ $paginator->onFirstPage() ? 'disabled' : '' }}" href="{{ $paginator->previousPageUrl() ?: '#' }}" aria-label="Previous page"><i class="bi bi-chevron-left" aria-hidden="true"></i></a>
    @foreach($pageLinks as $link)
      @if($link === '...')
        <span>…</span>
      @else
        <a class="{{ $link === $current ? 'active' : '' }}" href="{{ $paginator->url($link) }}" @if($link === $current) aria-current="page" @endif>{{ $link }}</a>
      @endif
    @endforeach
    <a class="{{ $paginator->hasMorePages() ? '' : 'disabled' }}" href="{{ $paginator->nextPageUrl() ?: '#' }}" aria-label="Next page"><i class="bi bi-chevron-right" aria-hidden="true"></i></a>
  </nav>
@endif
