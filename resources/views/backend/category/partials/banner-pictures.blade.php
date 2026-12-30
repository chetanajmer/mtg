{{-- The category page's banner, one picture for computers and one for phones (add and edit category).
     $items is the category being edited; a new category has none. --}}
@php
  $bannerPictures = [
      ['bannerimage', 'Desktop Banner', App\Http\Controllers\Backend\CategoryController::BANNER_SIZE, 'Shown on computers and tablets.'],
      ['mobile_bannerimage', 'Mobile Banner', App\Http\Controllers\Backend\CategoryController::MOBILE_BANNER_SIZE, 'Shown on phones. Optional: without it, phones show the desktop banner.'],
  ];
@endphp
<div class="card-box">
  <h5 class="text-muted text-uppercase m-t-0"><b>Category Banner</b></h5>
  <p>The category name and a short line are written over the left side of the banner.</p>
  @foreach($bannerPictures as [$field, $label, $size, $note])
    @php $current = isset($items) && !empty($items->$field) && is_file(public_path('upload/category/' . $items->$field)) ? asset('upload/category/' . $items->$field) : ''; @endphp
    <div class="form-group m-b-20" style="margin-left:0;margin-right:0">
      <label for="{{ $field }}">{{ $label }}</label>
      <p>{{ $note }} Exactly <b>{{ $size[0] }} x {{ $size[1] }} px</b> (JPG, PNG or WEBP, up to 5 MB)</p>
      <img id="{{ $field }}Preview" src="{{ $current }}" data-current="{{ $current }}" alt="{{ $label }}" @if(!$current) hidden @endif
           style="width:100%;max-width:{{ $field === 'bannerimage' ? 480 : 240 }}px;height:auto;margin-bottom:10px;border:1px solid #ddd;border-radius:4px;">
      <input type="file" id="{{ $field }}" name="{{ $field }}" accept="image/jpeg,image/png,image/webp" data-size="{{ $size[0] }}x{{ $size[1] }}" data-label="{{ $label }}" data-preview="{{ $field }}Preview">
      @error($field)<p class="text-danger cat-size-error" style="margin-top:6px">{{ $message }}</p>@enderror
      @if($current)
        <label style="display:block;margin-top:8px;font-weight:400"><input type="checkbox" name="remove_{{ $field }}" value="1"> Remove this banner when I save</label>
      @endif
    </div>
  @endforeach
</div>
