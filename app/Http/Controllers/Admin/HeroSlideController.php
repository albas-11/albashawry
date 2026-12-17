<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HeroSlideController extends Controller
{
    private const REQUIRED_IMAGES = ['image_desktop_ar', 'image_mobile_ar'];
    private const OPTIONAL_IMAGES = ['image_desktop_en', 'image_mobile_en'];

    public function index()
    {
        return view('admin.hero-slides.index', [
            'slides' => HeroSlide::ordered()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.hero-slides.create');
    }

    public function store(Request $request)
    {
        $request->validate($this->rules(true), [], $this->attributes());

        $slide = new HeroSlide();

        foreach (array_merge(self::REQUIRED_IMAGES, self::OPTIONAL_IMAGES) as $field) {
            if ($request->hasFile($field)) {
                $slide->{$field} = $this->storeImage($request->file($field));
            }
        }

        $slide->alt_ar     = $request->filled('alt_ar') ? $request->alt_ar : null;
        $slide->alt_en     = $request->filled('alt_en') ? $request->alt_en : null;
        $slide->link       = $request->filled('link') ? trim($request->link) : null;
        $slide->is_active  = $request->boolean('is_active');
        $slide->sort_order = ((int) HeroSlide::max('sort_order')) + 1;
        $slide->save();

        return redirect()
            ->route('admin.hero-slides.index')
            ->with('success', __('heroslides.created'));
    }

    public function edit(HeroSlide $heroSlide)
    {
        return view('admin.hero-slides.edit', ['slide' => $heroSlide]);
    }

    public function update(Request $request, HeroSlide $heroSlide)
    {
        $request->validate($this->rules(false), [], $this->attributes());

        // Replace the Arabic (required) images only when a new file is uploaded.
        foreach (self::REQUIRED_IMAGES as $field) {
            if ($request->hasFile($field)) {
                $this->deleteImage($heroSlide->{$field});
                $heroSlide->{$field} = $this->storeImage($request->file($field));
            }
        }

        // English images are optional: replace, remove (fall back to Arabic), or keep.
        foreach (self::OPTIONAL_IMAGES as $field) {
            if ($request->hasFile($field)) {
                $this->deleteImage($heroSlide->{$field});
                $heroSlide->{$field} = $this->storeImage($request->file($field));
            } elseif ($request->boolean('remove_' . $field)) {
                $this->deleteImage($heroSlide->{$field});
                $heroSlide->{$field} = null;
            }
        }

        $heroSlide->alt_ar    = $request->filled('alt_ar') ? $request->alt_ar : null;
        $heroSlide->alt_en    = $request->filled('alt_en') ? $request->alt_en : null;
        $heroSlide->link      = $request->filled('link') ? trim($request->link) : null;
        $heroSlide->is_active = $request->boolean('is_active');
        $heroSlide->save();

        return redirect()
            ->route('admin.hero-slides.index')
            ->with('success', __('heroslides.updated'));
    }

    public function destroy(HeroSlide $heroSlide)
    {
        foreach (array_merge(self::REQUIRED_IMAGES, self::OPTIONAL_IMAGES) as $field) {
            $this->deleteImage($heroSlide->{$field});
        }

        $heroSlide->delete();

        return redirect()
            ->route('admin.hero-slides.index')
            ->with('success', __('heroslides.deleted'));
    }

    /** Show / hide a slide without deleting it. */
    public function toggle(HeroSlide $heroSlide)
    {
        $heroSlide->update(['is_active' => ! $heroSlide->is_active]);

        return redirect()
            ->route('admin.hero-slides.index')
            ->with('success', __('heroslides.toggled'));
    }

    /** Move a slide one position up or down. */
    public function move(Request $request, HeroSlide $heroSlide)
    {
        $request->validate(['direction' => 'required|in:up,down']);

        DB::transaction(function () use ($request, $heroSlide) {
            $ids = HeroSlide::ordered()->lockForUpdate()->pluck('id')->all();

            $from = array_search($heroSlide->id, $ids, true);
            $to   = $request->direction === 'up' ? $from - 1 : $from + 1;

            if ($from === false || ! isset($ids[$to])) {
                return;
            }

            [$ids[$from], $ids[$to]] = [$ids[$to], $ids[$from]];

            // Re-number everything 1..n so there are never duplicate positions.
            foreach ($ids as $position => $id) {
                HeroSlide::whereKey($id)->update(['sort_order' => $position + 1]);
            }
        });

        return redirect()->route('admin.hero-slides.index');
    }

    // -------------------------------------------------------------------------

    private function rules(bool $creating): array
    {
        $required = $creating ? 'required' : 'nullable';
        $image    = ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'];

        return [
            'image_desktop_ar' => array_merge([$required], $image),
            'image_mobile_ar'  => array_merge([$required], $image),
            'image_desktop_en' => array_merge(['nullable'], $image),
            'image_mobile_en'  => array_merge(['nullable'], $image),
            'alt_ar'           => ['nullable', 'string', 'max:255'],
            'alt_en'           => ['nullable', 'string', 'max:255'],
            // A path on this site ("/products/sunglasses") or a full http(s) URL.
            'link'             => ['nullable', 'string', 'max:500', 'regex:/^(\/(?!\/)\S*|https?:\/\/\S+)$/'],
            'is_active'        => ['nullable', 'boolean'],
        ];
    }

    private function attributes(): array
    {
        return [
            'image_desktop_ar' => __('heroslides.field_image_desktop_ar'),
            'image_mobile_ar'  => __('heroslides.field_image_mobile_ar'),
            'image_desktop_en' => __('heroslides.field_image_desktop_en'),
            'image_mobile_en'  => __('heroslides.field_image_mobile_en'),
            'alt_ar'           => __('heroslides.field_alt_ar'),
            'alt_en'           => __('heroslides.field_alt_en'),
            'link'             => __('heroslides.field_link'),
        ];
    }

    /** Save an uploaded image on the public disk and return its path relative to /public. */
    private function storeImage(UploadedFile $file): string
    {
        return 'storage/' . $file->store('hero-slides', 'public');
    }

    /** Delete a file only if it was uploaded from the dashboard (never the images tracked in git). */
    private function deleteImage(?string $path): void
    {
        if (HeroSlide::isUploaded($path)) {
            Storage::disk('public')->delete(Str::after($path, 'storage/'));
        }
    }
}
