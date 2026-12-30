<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\PageBanner;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Banners > Page Banners: the strips under the header, several per page, a different one on every visit. */
class PageBannerController extends Controller
{
    private const IMAGE_RULE = 'image|mimes:jpg,jpeg,png,webp|max:4096';

    private const MESSAGES = [
        'images.required_without' => 'Please choose a desktop banner, a mobile banner, or both.',
        'images.max' => 'Please upload up to 20 banners at a time.',
        'images.*.image' => 'Each banner must be a picture.',
        'images.*.mimes' => 'Banners must be JPG, PNG or WEBP files.',
        'images.*.max' => 'Each banner must be 4 MB or smaller.',
        'images.*.uploaded' => 'A banner could not be uploaded. Each must be 4 MB or smaller.',
        'image.image' => 'The banner must be a picture.',
        'image.mimes' => 'The banner must be a JPG, PNG or WEBP file.',
        'image.max' => 'The banner must be 4 MB or smaller.',
        'mobile_image.image' => 'The mobile banner must be a picture.',
        'mobile_image.mimes' => 'The mobile banner must be a JPG, PNG or WEBP file.',
        'mobile_image.max' => 'The mobile banner must be 4 MB or smaller.',
        'mobile_image.uploaded' => 'The mobile banner could not be uploaded. It must be 4 MB or smaller.',
        'link.regex' => 'The link must start with / (a page on this site) or https://.',
    ];

    public function index(Request $request)
    {
        $pages = config('page_banners.pages');
        $page = array_key_exists($request->query('page'), $pages) ? $request->query('page') : 'default';
        $counts = PageBanner::selectRaw('page, COUNT(*) as total, SUM(is_active) as active')->groupBy('page')->get()->keyBy('page');

        return view('backend.settings.page-banners', [
            'pages' => $pages,
            'page' => $page,
            'counts' => $counts,
            'banners' => PageBanner::where('page', $page)->ordered()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'page' => ['required', Rule::in(array_keys(config('page_banners.pages')))],
            'images' => 'required_without:mobile_image|array|max:20',
            'images.*' => 'required|' . self::IMAGE_RULE . self::sizeRule($request->input('page'), 'desktop'),
            'mobile_image' => 'nullable|' . self::IMAGE_RULE . self::sizeRule($request->input('page'), 'mobile'),
            'alt' => 'nullable|string|max:150',
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/|https://)#'],
        ], self::MESSAGES + self::sizeMessages($request->input('page')));

        if (!$request->hasFile('images')) {
            return $this->addMobileOnly($request, $data['page']);
        }
        if ($request->hasFile('mobile_image') && count($request->file('images')) > 1) {
            return back()->withInput()->withErrors(['mobile_image' => 'Add a mobile banner together with one banner at a time, or add it later in the list below.']);
        }

        $next = (int) PageBanner::where('page', $data['page'])->max('ranking');
        foreach ($request->file('images') as $file) {
            PageBanner::create([
                'page' => $data['page'],
                'image' => $this->saveImage($file),
                'mobile_image' => $request->hasFile('mobile_image') ? $this->saveImage($request->file('mobile_image')) : null,
                'alt' => trim((string) ($data['alt'] ?? '')) ?: null,
                'link' => $data['link'] ?? null,
                'is_active' => true,
                'ranking' => ++$next,
            ]);
        }
        $n = count($request->file('images'));

        return redirect()->route('page-banners.index', ['page' => $data['page']])
            ->with('success', $n . ' banner' . ($n === 1 ? '' : 's') . ' added to ' . config('page_banners.pages')[$data['page']]['label'] . '.');
    }

    /** A mobile banner chosen without a desktop one goes to the page's first banner that has none. */
    private function addMobileOnly(Request $request, $page)
    {
        $banner = PageBanner::where('page', $page)->whereNull('mobile_image')->orderByDesc('is_active')->ordered()->first();
        if (!$banner) {
            return back()->withInput()->withErrors(['mobile_image' => PageBanner::where('page', $page)->exists()
                ? 'Every banner on this page already has a mobile banner. Replace one in the list below.'
                : 'This page has no banner yet. Choose the desktop banner together with the mobile banner.']);
        }
        $banner->mobile_image = $this->saveImage($request->file('mobile_image'));
        $banner->save();

        return redirect()->route('page-banners.index', ['page' => $page])
            ->with('success', 'Mobile banner added to this page\'s banner. Phones show it now; computers keep the desktop banner.');
    }

    public function update(Request $request, $id)
    {
        $banner = PageBanner::findOrFail($id);
        $data = $request->validate([
            'alt' => 'nullable|string|max:150',
            'link' => ['nullable', 'string', 'max:255', 'regex:#^(/|https://)#'],
            'ranking' => 'required|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'image' => 'nullable|' . self::IMAGE_RULE . self::sizeRule($banner->page, 'desktop'),
            'mobile_image' => 'nullable|' . self::IMAGE_RULE . self::sizeRule($banner->page, 'mobile'),
            'remove_mobile_image' => 'nullable|boolean',
        ], self::MESSAGES + self::sizeMessages($banner->page));

        if ($request->hasFile('image')) {
            $banner->deleteUploadedImage();
            $banner->image = $this->saveImage($request->file('image'));
        }
        if ($request->hasFile('mobile_image')) {
            $banner->deleteMobileImage();
            $banner->mobile_image = $this->saveImage($request->file('mobile_image'));
        } elseif ($request->boolean('remove_mobile_image')) {
            $banner->deleteMobileImage();
            $banner->mobile_image = null;
        }
        $banner->alt = trim((string) ($data['alt'] ?? '')) ?: null;
        $banner->link = $data['link'] ?? null;
        $banner->ranking = $data['ranking'];
        $banner->is_active = $request->boolean('is_active');
        $banner->save();

        return redirect()->route('page-banners.index', ['page' => $banner->page])->with('success', 'Banner saved.');
    }

    public function destroy($id)
    {
        $banner = PageBanner::findOrFail($id);
        $banner->deleteUploadedImage();
        $banner->deleteMobileImage();
        $banner->delete();

        return redirect()->route('page-banners.index', ['page' => $banner->page])->with('success', 'Banner removed.');
    }

    /** The exact size a page's banners must have, as [width, height], or null when any size is allowed. */
    public static function exactSize($page, $kind)
    {
        return is_string($page) ? config('page_banners.exact_sizes.' . $page . '.' . $kind) : null;
    }

    private static function sizeRule($page, $kind)
    {
        $size = self::exactSize($page, $kind);

        return $size ? '|dimensions:width=' . $size[0] . ',height=' . $size[1] : '';
    }

    private static function sizeMessages($page)
    {
        $messages = [];
        if ($size = self::exactSize($page, 'desktop')) {
            $messages['images.*.dimensions'] = $messages['image.dimensions'] = 'The desktop banner must be exactly ' . $size[0] . ' x ' . $size[1] . ' px.';
        }
        if ($size = self::exactSize($page, 'mobile')) {
            $messages['mobile_image.dimensions'] = 'The mobile banner must be exactly ' . $size[0] . ' x ' . $size[1] . ' px.';
        }

        return $messages;
    }

    private function saveImage(UploadedFile $file)
    {
        // The name and extension come from the checked picture, never from what the browser sent
        $name = Str::random(24) . '.' . $file->guessExtension();
        $file->move(public_path(PageBanner::UPLOAD_FOLDER), $name);

        return PageBanner::UPLOAD_FOLDER . '/' . $name;
    }
}
