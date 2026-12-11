{{--
  The four shortcut buttons: Budget Planner, Search with Product Image, Compare Products, Most Liked Product.
  Used under the banner on category pages and beside the breadcrumb on product pages.
  $class: the list's class (the category page keeps its own "cp-highlights" look).
--}}
<ul class="{{ $class ?? 'shop-tools' }}">
  <li><a href="{{ route('planner.index') }}"><i class="bi bi-calculator" aria-hidden="true"></i> Budget Planner</a></li>
  <li>
    {{-- Picking a photo sends it straight away (script below) --}}
    <form method="post" action="{{ route('search.image') }}" enctype="multipart/form-data" class="shop-tools-image">
      @csrf
      <label><i class="bi bi-camera" aria-hidden="true"></i> Search with Product Image
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" hidden>
      </label>
    </form>
  </li>
  <li><a href="{{ route('compare.products') }}"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Compare Products</a></li>
  <li><a href="{{ route('home.search', ['list' => 'most-liked']) }}"><i class="bi bi-heart" aria-hidden="true"></i> Most Liked Product</a></li>
</ul>
@once
<script>
  // Search with Product Image: send the photo as soon as one is picked
  document.addEventListener('change', function (event) {
    var input = event.target;
    if (!input.matches || !input.matches('.shop-tools-image input[type="file"]') || !input.files.length) { return; }
    if (input.files[0].size > 8 * 1024 * 1024) { alert('The photo must be 8 MB or smaller.'); input.value = ''; return; }
    input.closest('label').classList.add('is-busy');
    input.form.submit();
  });
</script>
@endonce
