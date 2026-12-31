@if(Session::has('role'))
@else
<script>
window.location.href = "{{url('/admin')}}";</script>
@endif
@extends('layouts.app')
@section('content')
<style>
  .pb-pages { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; }
  .pb-pages a { display: flex; justify-content: space-between; align-items: center; padding: 9px 12px; border: 1px solid #e5e7eb; border-radius: 6px; color: #15171a; font-size: 13px; }
  .pb-pages a:hover { border-color: #15171a; }
  .pb-pages a.active { background: #15171a; border-color: #15171a; color: #fff; }
  .pb-pages small { color: inherit; opacity: .75; }
  .pb-note { color: #6b7280; font-size: 12px; }
  .pb-thumb { display: block; width: 260px; max-width: 100%; aspect-ratio: 1920 / 250; object-fit: cover; border-radius: 4px; background: #f3f4f6; }
  .pb-mthumb { display: block; width: 120px; max-width: 100%; height: auto; border-radius: 4px; background: #f3f4f6; margin-bottom: 6px; }
  .pb-none { display: block; color: #9ca3af; font-size: 12px; margin-bottom: 6px; }
  .pb-remove { display: block; margin-top: 4px; font-size: 12px; font-weight: normal; color: #6b7280; }
</style>
            <div class="content-page">
                <div class="content">
                    <div class="container">
                        <div class="row">
                            <div class="col-sm-12">
                                <h4 class="page-title">Page Banners</h4>
                                <ol class="breadcrumb">
                                    <li>The banner strip under the header on every page except the home page. Add several to a page and a different one shows on every visit. Pages without their own banners use the Default banners.</li>
                                </ol>
                            </div>
                        </div>
                        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
                        @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

                        <div class="card-box">
                            <h4 class="m-t-0 m-b-15">Choose a page</h4>
                            <div class="pb-pages">
                                @foreach($pages as $key => $item)
                                    @php $c = $counts[$key] ?? null; @endphp
                                    <a href="{{ route('page-banners.index', ['page' => $key]) }}" class="{{ $page === $key ? 'active' : '' }}">
                                        <span>{{ $item['label'] }}</span>
                                        <small>{{ $c ? (int) $c->active . ' on' . ((int) $c->total !== (int) $c->active ? ', ' . ((int) $c->total - (int) $c->active) . ' off' : '') : 'none' }}</small>
                                    </a>
                                @endforeach
                            </div>
                        </div>

                        <div class="card-box">
                            <h4 class="m-t-0 m-b-15">{{ $pages[$page]['label'] }}</h4>
                            @if($page === 'home-categories')
                                <p class="pb-note">Shown on the <b>home page</b> between the category product sections (Categories list &gt; Home Section). The 1st banner goes after the 1st section and the 2nd after the 2nd, in a new order on every visit. With none switched on, no banner is shown.</p>
                            @elseif($page === 'portal')
                                <p class="pb-note">Shown in the heading of <b>every page of the customer portal</b>: Dashboard, Orders, Addresses, Branding Assets, Saved Collections, Employees, Reports and Account Settings. Only one banner is shown: the newest one switched on. To change it, add a new one or replace the picture below. The page's title is written on the left side, so keep that side of the picture light.</p>
                            @elseif($page !== 'default' && $banners->where('is_active', true)->isEmpty())
                                <p class="pb-note">No banners switched on here, so this page shows the Default banners (or no strip if there are none).</p>
                            @endif

                            @php
                                // Pages with a fixed banner size (config page_banners.exact_sizes): checked here in the browser and again on the server
                                $deskSize = \App\Http\Controllers\Backend\PageBannerController::exactSize($page, 'desktop');
                                $mobSize = \App\Http\Controllers\Backend\PageBannerController::exactSize($page, 'mobile');
                                $deskAttr = $deskSize ? 'data-exact-size=' . $deskSize[0] . 'x' . $deskSize[1] . ' data-size-label=desktop' : '';
                                $mobAttr = $mobSize ? 'data-exact-size=' . $mobSize[0] . 'x' . $mobSize[1] . ' data-size-label=mobile' : '';
                            @endphp
                            <form method="post" action="{{ route('page-banners.store') }}" enctype="multipart/form-data" class="row m-b-20">
                                @csrf
                                <input type="hidden" name="page" value="{{ $page }}">
                                <div class="col-sm-3">
                                    <label for="pbImages" class="control-label">Desktop banner (you can choose several){!! $deskSize ? ' <b>' . $deskSize[0] . ' x ' . $deskSize[1] . ' px</b>' : '' !!}</label>
                                    <input type="file" id="pbImages" name="images[]" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple {{ $deskAttr }}>
                                </div>
                                <div class="col-sm-2">
                                    <label for="pbMobile" class="control-label">Mobile banner (phones){!! $mobSize ? ' <b>' . $mobSize[0] . ' x ' . $mobSize[1] . ' px</b>' : '' !!}</label>
                                    <input type="file" id="pbMobile" name="mobile_image" class="form-control" accept=".jpg,.jpeg,.png,.webp" {{ $mobAttr }}>
                                </div>
                                <div class="col-sm-2">
                                    <label for="pbAlt" class="control-label">Description (optional)</label>
                                    <input type="text" id="pbAlt" name="alt" class="form-control" maxlength="150" placeholder="e.g. Branded bottles in five colours">
                                </div>
                                <div class="col-sm-3">
                                    <label for="pbLink" class="control-label">Link when clicked (optional)</label>
                                    <input type="text" id="pbLink" name="link" class="form-control" maxlength="255" placeholder="/category/drinkware-and-kitchenware">
                                </div>
                                <div class="col-sm-2">
                                    <label class="control-label" style="display:block;">&nbsp;</label>
                                    <button type="submit" class="btn btn-info waves-effect waves-light">Add banners</button>
                                </div>
                            </form>
                            @if($deskSize || $mobSize)
                            <p class="pb-note" style="color:#9a6b16;"><b>Required size on this page:</b>{{ $deskSize ? ' desktop banner exactly ' . $deskSize[0] . ' x ' . $deskSize[1] . ' px' : '' }}{{ $deskSize && $mobSize ? ',' : '' }}{{ $mobSize ? ' mobile banner exactly ' . $mobSize[0] . ' x ' . $mobSize[1] . ' px' : '' }}. A picture of any other size is not accepted, when adding or replacing.</p>
                            @endif
                            <p class="pb-note">Computers show the desktop banner and phones show the mobile banner. {{ $page === 'portal' ? 'Without a mobile banner, phones show the desktop one, lightly, behind the title.' : 'Without a mobile banner, phones show no banner at all.' }} To give a banner you already added a mobile one, choose only the mobile banner here and press Add banners, or choose it in the list below and press Save.</p>
                            <p class="pb-note">JPG, PNG or WEBP, up to 4 MB each. Best size {{ config('page_banners.recommended_size') }}: a wide strip. <b>Mobile banner:</b> best size {{ config('page_banners.recommended_mobile_size') }}. Phones show it as a 3:1 strip across the screen; a taller picture is trimmed equally at the top and bottom.</p>

                            <div class="table-responsive">
                                <table class="table table-actions-bar">
                                    <thead>
                                        <tr>
                                            <th style="width:280px;">Desktop banner</th>
                                            <th>Description and link</th>
                                            <th style="width:170px;">Mobile banner</th>
                                            <th style="width:200px;">Replace desktop banner</th>
                                            <th style="width:90px;">Position</th>
                                            <th style="width:90px;">On website</th>
                                            <th style="min-width:150px;">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($banners as $banner)
                                        @php $form = 'pbUpdate' . $banner->id; @endphp
                                        <tr>
                                            <td><a href="{{ $banner->imageUrl() }}" target="_blank" rel="noopener"><img class="pb-thumb" src="{{ $banner->imageUrl() }}" alt=""></a></td>
                                            <td>
                                                <input form="{{ $form }}" type="text" name="alt" class="form-control input-sm" maxlength="150" value="{{ $banner->alt }}" placeholder="Description" aria-label="Description">
                                                <input form="{{ $form }}" type="text" name="link" class="form-control input-sm" style="margin-top:6px;" maxlength="255" value="{{ $banner->link }}" placeholder="Link (optional)" aria-label="Link">
                                            </td>
                                            <td>
                                                @if($banner->mobileImageUrl())
                                                    <a href="{{ $banner->mobileImageUrl() }}" target="_blank" rel="noopener"><img class="pb-mthumb" src="{{ $banner->mobileImageUrl() }}" alt=""></a>
                                                @else
                                                    <span class="pb-none">{{ $page === 'portal' ? 'None: phones show the desktop one' : 'None: not shown on phones' }}</span>
                                                @endif
                                                <input form="{{ $form }}" type="file" name="mobile_image" class="form-control input-sm" accept=".jpg,.jpeg,.png,.webp" {{ $mobAttr }} aria-label="{{ $banner->mobile_image ? 'Replace the mobile banner' : 'Add a mobile banner' }}">
                                                @if($banner->mobile_image)
                                                    <label class="pb-remove"><input form="{{ $form }}" type="checkbox" name="remove_mobile_image" value="1"> Remove mobile banner</label>
                                                @endif
                                            </td>
                                            <td><input form="{{ $form }}" type="file" name="image" class="form-control input-sm" accept=".jpg,.jpeg,.png,.webp" {{ $deskAttr }} aria-label="Replace the desktop banner"></td>
                                            <td><input form="{{ $form }}" type="number" name="ranking" class="form-control input-sm" min="0" max="9999" required value="{{ $banner->ranking }}" aria-label="Position"></td>
                                            <td><input form="{{ $form }}" type="checkbox" name="is_active" value="1" {{ $banner->is_active ? 'checked' : '' }} aria-label="Show on the website"></td>
                                            <td>
                                                <form id="{{ $form }}" method="post" action="{{ route('page-banners.update', $banner->id) }}" enctype="multipart/form-data" style="display:inline;">
                                                    @csrf
                                                    <button type="submit" class="btn btn-success btn-sm waves-effect waves-light">Save</button>
                                                </form>
                                                <form method="post" action="{{ route('page-banners.destroy', $banner->id) }}" style="display:inline;" onsubmit="return confirm('Remove this banner?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-danger btn-sm waves-effect waves-light">Remove</button>
                                                </form>
                                            </td>
                                        </tr>
                                        @empty
                                        <tr><td colspan="7" style="text-align:center;">No banners for this page yet.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
<script>
/* Banners with a fixed size: check each chosen picture's width and height before it is sent */
document.addEventListener('change', function (e) {
    var input = e.target;
    if (!input.matches || !input.matches('input[type=file][data-exact-size]') || !input.files.length) return;
    var want = input.dataset.exactSize.split('x').map(Number);
    var files = Array.prototype.slice.call(input.files);
    Promise.all(files.map(function (file) {
        return new Promise(function (done) {
            var url = URL.createObjectURL(file), img = new Image();
            img.onload = function () { done({ name: file.name, w: img.naturalWidth, h: img.naturalHeight }); URL.revokeObjectURL(url); };
            img.onerror = function () { done({ name: file.name, w: 0, h: 0 }); URL.revokeObjectURL(url); };
            img.src = url;
        });
    })).then(function (sizes) {
        var wrong = sizes.filter(function (s) { return s.w !== want[0] || s.h !== want[1]; });
        if (!wrong.length) return;
        alert('The ' + input.dataset.sizeLabel + ' banner must be exactly ' + want[0] + ' x ' + want[1] + ' px.\n\n'
            + wrong.map(function (s) { return s.name + ': ' + (s.w ? s.w + ' x ' + s.h + ' px' : 'not a picture'); }).join('\n')
            + '\n\nPlease choose a picture of the right size.');
        input.value = '';
    });
});
</script>
@endsection
