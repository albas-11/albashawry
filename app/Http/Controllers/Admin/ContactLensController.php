<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\ContactLens;
use App\Models\Image;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContactLensController extends Controller
{
    /* ==================== SEO + PRODUCT CODE ==================== */

    /** Validation rules of the SEO fields (all optional) */
    private function seoRules(?int $ignoreId = null): array
    {
        return [
            'slug' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[\pL\pN]+(?:-[\pL\pN]+)*$/u',
                Rule::unique('contact_lenses', 'slug')->ignore($ignoreId),
            ],
            'seo_title_en' => 'nullable|string|max:255',
            'seo_title_ar' => 'nullable|string|max:255',
            'seo_description_en' => 'nullable|string|max:500',
            'seo_description_ar' => 'nullable|string|max:500',
            'canonical_url' => 'nullable|url|max:255',
        ];
    }

    /** Product code: optional, but unique when filled */
    private function skuRules(?int $ignoreId = null): array
    {
        return [
            'sku' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('contact_lenses', 'sku')->ignore($ignoreId),
            ],
        ];
    }

    /** SEO columns to save (the slug is handled separately) */
    private function seoPayload(Request $request): array
    {
        // Only filled translations are saved: an empty value falls back to the lens name / description.
        $onlyFilled = fn(array $translations) => array_filter($translations, fn($v) => filled($v));

        return [
            'seo_title' => $onlyFilled([
                'en' => $request->seo_title_en,
                'ar' => $request->seo_title_ar,
            ]),
            'seo_description' => $onlyFilled([
                'en' => $request->seo_description_en,
                'ar' => $request->seo_description_ar,
            ]),
            'canonical_url' => $request->canonical_url ?: null,
            'seo_noindex' => $request->boolean('seo_noindex'),
        ];
    }

    /** Form-only SEO inputs that are not columns */
    private function withoutSeoInputs(array $data): array
    {
        unset(
            $data['seo_title_en'],
            $data['seo_title_ar'],
            $data['seo_description_en'],
            $data['seo_description_ar'],
            $data['images']
        );

        return $data;
    }

    /** Unique slug, suffixed when needed. Arabic letters are kept. */
    private function uniqueSlug(?string $value, ?int $ignoreId = null): ?string
    {
        $base = Str::slug((string) $value, '-', null);

        if ($base === '') {
            return null;
        }

        // A purely numeric slug would clash with the /products/contact-lenses/{id} URLs
        if (ctype_digit($base)) {
            $base .= '-l';
        }

        $slug = $base;
        $i = 2;

        while (
            ContactLens::withTrashed()
                ->where('slug', $slug)
                ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    /** Saves uploaded images the same way store() always did */
    private function saveImages(Request $request, ContactLens $lens): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasImages = $lens->images()->exists();

        foreach ($request->file('images') as $index => $image) {
            $filename = time() . '_' . $index . '_' . $image->getClientOriginalName();
            $image->move(public_path('images/lenses'), $filename);

            $lens->images()->create([
                'image'      => 'images/lenses/' . $filename,
                'is_primary' => ! $hasImages && $index === 0,
                'order'      => $index,
            ]);
        }
    }


    public function index()
    {
        $lenses = ContactLens::with('primaryImage')->paginate(20);
        return view('admin.products.index', compact('lenses'));
    }

    public function create()
    {
        return view('admin.contact-lenses.create', [
            'brands' => Brand::where('is_active', true)->get(),
            'categories' => Category::where('is_active', true)->get(),
        ]);
    }

    public function storeold3(Request $request)
    {
        // dd($request->all());
        $lens = ContactLens::create($request->except('images'));
        if ($request->hasFile('images')) {
            foreach ($request->file('images') as $index => $image) {

                $filename = time() . '_' . $index . '_' . $image->getClientOriginalName();
                $image->move(public_path('images/lenses'), $filename);

                $lens->images()->create([
                    'image' => 'images/lenses/' . $filename,
                    'is_primary' => $index === 0,
                    'order' => $index,
                ]);
            }
        }

        return back()->with('success', __('Lens added'));
    }
    public function storeOld6(Request $request)
{
    $data = $request->except('images');

    // منع null/empty فـ duration_of_use (حيت العمود NOT NULL)
    $data['duration_of_use'] = trim((string)($data['duration_of_use'] ?? ''));
    if ($data['duration_of_use'] === '') {
        $data['duration_of_use'] = 'daily'; // default اختار اللي بغيتي
    }

    // checkbox كيقدر مايبعثش
    $data['is_active'] = $request->boolean('is_active');
    $data['is_featured'] = $request->boolean('is_featured');

    $lens = ContactLens::create($data);

    if ($request->hasFile('images')) {
        foreach ($request->file('images') as $index => $image) {
            $filename = time() . '_' . $index . '_' . $image->getClientOriginalName();
            $image->move(public_path('images/lenses'), $filename);

            $lens->images()->create([
                'image' => 'images/lenses/' . $filename,
                'is_primary' => $index === 0,
                'order' => $index,
            ]);
        }
    }

     return redirect()->route('admin.products.index')
            ->with('success', __('Product created successfully'));
}

public function store(Request $request)
{
    // 1. Validate the data
    $validatedData = $request->validate([
        'name'             => 'required|array',
        'name.ar'          => 'required|string',
        'name.en'          => 'nullable|string',
        'name.fr'          => 'nullable|string',

        'description'      => 'nullable|array',
        'description.ar'   => 'nullable|string',
        'description.en'   => 'nullable|string',
        'description.fr'   => 'nullable|string',

        'water_content'    => 'nullable|numeric',
        'diameter'         => 'nullable|numeric',
        'convexity'        => 'nullable|numeric',

        'price'            => 'required|numeric|min:0',
        'discount_price'   => 'nullable|numeric|lt:price',

        'stock'            => 'required|integer|min:0',
        'type'             => 'required|string',
        'duration_of_use'  => 'nullable|string',
        'color'            => 'nullable|string',

        'brand_id'         => 'required|exists:brands,id',
        'is_active'        => 'nullable|boolean',
        'is_featured'      => 'nullable|boolean',

        'images'           => 'nullable|array',
        'images.*'         => 'image|mimes:jpeg,png,jpg,webp|max:2048',
    ] + $this->skuRules() + $this->seoRules(), [
        'slug.regex' => __('The URL may only contain letters, numbers and hyphens.'),
    ]);

    // 2. Default values for optional fields
    if (empty($validatedData['duration_of_use'])) {
        $validatedData['duration_of_use'] = 'daily';
    }

    // 3. Checkboxes
    $validatedData['is_active'] = $request->boolean('is_active');
    $validatedData['is_featured'] = $request->boolean('is_featured');

    // 4. Product code, slug and SEO fields
    $englishName = $request->input('name.fr') ?: $request->input('name.en') ?: $request->input('name.ar');

    $validatedData['sku'] = filled($request->sku) ? trim($request->sku) : null;
    // New lens: the slug is generated from the name + code when left empty
    $validatedData['slug'] = $this->uniqueSlug($request->slug ?: trim($englishName . ' ' . $request->sku));

    $validatedData = $this->withoutSeoInputs($validatedData) + $this->seoPayload($request);

    // 5. Create the record
    $lens = ContactLens::create($validatedData);

    // 6. Images
    $this->saveImages($request, $lens);

    return redirect()->route('admin.products.index')
            ->with('success', __('Product created successfully'));
}

    public function storeOLD(Request $request)
{
    $data = $request->validate([
        'name'            => 'required|array',
        'name.fr'         => 'required|string',
        'name.ar'         => 'required|string',

        'description'     => 'nullable|array',
        'description.fr'  => 'nullable|string',
        'description.ar'  => 'nullable|string',

        'water_content'   => 'nullable|numeric',
        'diameter'        => 'nullable|numeric',
        'convexity'       => 'nullable|numeric',
        'price'           => 'required|numeric',
        'discount_price'  => 'nullable|numeric',
        'stock'           => 'required|integer',
        'type'            => 'required|string|in:daily,monthly,yearly', // عدّل حسب عندك

        'duration_of_use' => 'required|string|in:daily,weekly,monthly,yearly', // مهم
        'color'           => 'nullable|string',
        'brand_id'        => 'required|integer|exists:brands,id',
        'is_active'       => 'nullable|boolean',

        'images'          => 'nullable|array',
        'images.*'        => 'image|max:4096',
    ]);

    // إذا checkbox ما كيبعثش القيمة
    $data['is_active'] = $request->boolean('is_active');

    $lens = ContactLens::create($data);

    if ($request->hasFile('images')) {
        foreach ($request->file('images') as $index => $image) {
            $filename = time().'_'.$index.'_'.$image->getClientOriginalName();
            $image->move(public_path('images/lenses'), $filename);

            $lens->images()->create([
                'image'      => 'images/lenses/'.$filename,
                'is_primary' => $index === 0,
                'order'      => $index,
            ]);
        }
    }

    return back()->with('success', __('Lens added'));
}

    public function edit(ContactLens $contact_lens)
    {
        $categories = Category::active()->get();
        $brands = Brand::where('is_active', 1)->get();

        return view('admin.contact-lenses.edit', [
            'contact_lens' => $contact_lens,
            'categories'   => $categories,
            'brands'       => $brands,
        ]);
    }
    

    public function update(Request $request, ContactLens $contact_lens)
    {
        $data = $request->validate([
            'name'             => 'required|array',
            'name.ar'          => 'required|string',
            'name.en'          => 'nullable|string',
            'name.fr'          => 'nullable|string',

            'description'      => 'nullable|array',
            'description.ar'   => 'nullable|string',
            'description.en'   => 'nullable|string',
            'description.fr'   => 'nullable|string',

            'water_content'    => 'nullable|numeric',
            'diameter'         => 'nullable|numeric',
            'convexity'        => 'nullable|numeric',

            'price'            => 'required|numeric|min:0',
            'discount_price'   => 'nullable|numeric|lt:price',

            'stock'            => 'required|integer|min:0',
            'type'             => 'required|string',
            'duration_of_use'  => 'nullable|string',
            'color'            => 'nullable|string',

            'brand_id'         => 'required|exists:brands,id',

            'images'           => 'nullable|array',
            'images.*'         => 'image|mimes:jpeg,png,jpg,webp|max:2048',
        ] + $this->skuRules($contact_lens->id) + $this->seoRules($contact_lens->id), [
            'slug.regex' => __('The URL may only contain letters, numbers and hyphens.'),
        ]);

        if (empty($data['duration_of_use'])) {
            $data['duration_of_use'] = 'daily';
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($request->has('is_featured')) {
            $data['is_featured'] = $request->boolean('is_featured');
        }

        $data['sku'] = filled($request->sku) ? trim($request->sku) : null;
        // On an existing lens the slug is never generated automatically:
        // it stays NULL (URL /products/contact-lenses/{id} unchanged) until the admin fills it.
        $data['slug'] = filled($request->slug) ? $this->uniqueSlug($request->slug, $contact_lens->id) : null;

        $data = $this->withoutSeoInputs($data) + $this->seoPayload($request);

        $contact_lens->update($data);

        $this->saveImages($request, $contact_lens);

        return redirect()->route('admin.contact-lenses.edit', $contact_lens->id)
            ->with('success', __('Contact Lens updated successfully.'));
    }
    public function destroyImage(ContactLens $contact_lens, Image $image): JsonResponse
    {
        $img = $contact_lens->images()->whereKey($image->id)->first();

        if (!$img) {
            return response()->json(['message' => 'Not allowed'], 403);
        }

        $wasPrimary = (bool) $img->is_primary;

        // delete file from public/
        $fullPath = public_path($img->image);
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }

        $img->delete();

        // if primary deleted -> pick a new one
        if ($wasPrimary) {
            $newPrimary = $contact_lens->images()->orderBy('order')->first();
            if ($newPrimary) {
                $newPrimary->update(['is_primary' => 1]);
            }
        }

        return response()->json(['message' => 'Deleted']);
    }


    public function destroy(ContactLens $contactLens)
    {
        foreach ($contactLens->images as $image) {
            if (file_exists(public_path($image->image))) {
                unlink(public_path($image->image));
            }
        }

        $contactLens->delete();

        return back()->with('success', __('Lens removed'));
    }
}