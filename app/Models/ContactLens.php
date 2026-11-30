<?php

namespace App\Models;

use App\Models\Concerns\HasSeoFields;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;

class ContactLens extends Model
{
    use HasFactory, SoftDeletes, HasTranslations, HasSeoFields;

    public $translatable = ['name', 'description', 'seo_title', 'seo_description'];

    protected $fillable = [
        'name',
        'description',
        'type',
        'color',
        'duration_of_use',
        'water_content',
        'diameter',
        'convexity',
        'price',
        'discount_price',
        'stock',
        'is_featured',
        'is_active',
        'brand_id',
        'sku',
        'slug',
        'seo_title',
        'seo_description',
        'canonical_url',
        'seo_noindex',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'water_content' => 'decimal:2',
        'diameter' => 'decimal:2',
        'convexity' => 'decimal:2',
        'is_active' => 'boolean',
        'seo_noindex' => 'boolean',
        'seo_title' => 'array',
        'seo_description' => 'array',
    ];
    protected $table = 'contact_lenses';

    // Relation avec Brand
    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function images()
    {
        return $this->morphMany(Image::class, 'imageable');
    }

    public function primaryImage()
    {
        return $this->morphOne(\App\Models\Image::class, 'imageable')
            ->where('is_primary', 1)
            ->orderBy('order');
    }

    public function getPrimaryImagePath()
    {
        if (!$this->relationLoaded('primaryImage')) {
            $this->load('primaryImage');
        }

        $primaryImage = $this->primaryImage;

        if ($primaryImage) {
            return $primaryImage->image;
        }

        if (!$this->relationLoaded('images')) {
            $this->load('images');
        }

        $firstImage = $this->images->first();
        return $firstImage ? $firstImage->image : null;
    }

    public function isInStock()
    {
        return $this->stock > 0;
    }

    public function reviews()
    {
        return $this->morphMany(Review::class, 'reviewable')->where('is_approved', true);
    }
    public function averageRating()
    {
        return $this->reviews()->avg('rating') ?? 0;
    }

    public function totalReviews()
    {
        return $this->reviews()->count();
    }

    /* ==================== SEO ==================== */

    /**
     * Segment used in the public URL.
     * Falls back to the id while no slug is set, so existing lens URLs keep working.
     */
    public function getSeoUrlAttribute()
    {
        return $this->slug ?: $this->id;
    }

    /** Public URL of the lens page */
    public function getPublicUrlAttribute(): string
    {
        return route('products.show_lenses', $this->seo_url);
    }

    /** Price to pay: the discount price when there is a real discount */
    public function getFinalPriceAttribute()
    {
        return ($this->discount_price && $this->discount_price < $this->price)
            ? $this->discount_price
            : $this->price;
    }

    /**
     * Lens names and descriptions were saved with the "fr" key for the English text
     * (the admin form field is labelled EN but is named name[fr]).
     * Prefer the requested language, then fall back to the other keys.
     */
    public function localizedName(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return (string) ($this->getTranslation('name', $locale, false)
            ?: $this->getTranslation('name', 'en', false)
            ?: $this->getTranslation('name', 'fr', false)
            ?: $this->getTranslation('name', 'ar', false));
    }

    public function localizedDescription(?string $locale = null): string
    {
        $locale = $locale ?: app()->getLocale();

        return (string) ($this->getTranslation('description', $locale, false)
            ?: $this->getTranslation('description', 'en', false)
            ?: $this->getTranslation('description', 'fr', false)
            ?: $this->getTranslation('description', 'ar', false));
    }

    /** Variables available in the SEO fields: {Name}, {Brand}, {SKU} */
    public function seoTokens(?string $locale = null): array
    {
        $locale = $locale ?: app()->getLocale();

        return [
            '{Name}' => $this->localizedName($locale),
            '{Brand}' => (string) ($this->brand?->getTranslation('name', $locale, true) ?? ''),
            '{SKU}' => (string) $this->sku,
        ];
    }

    protected function seoFallbackTitle(string $locale): string
    {
        return $this->localizedName($locale);
    }

    protected function seoFallbackDescription(string $locale): string
    {
        $description = $this->localizedDescription($locale);

        if (trim(strip_tags($description)) !== '') {
            return $description;
        }

        // No description written for this lens: use its name and brand,
        // so the meta description is never empty.
        $brand = (string) ($this->brand?->getTranslation('name', $locale, true) ?? '');

        return trim($this->localizedName($locale) . ' - ' . $brand, ' -');
    }

    // renderSeoTemplate(), metaTitle(), metaDescription() and canonicalUrl()
    // come from the HasSeoFields trait (same as products).
}