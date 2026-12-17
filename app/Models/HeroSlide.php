<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class HeroSlide extends Model
{
    /** Folder (inside public/) where uploaded slide images live. */
    public const UPLOAD_PREFIX = 'storage/hero-slides/';

    protected $fillable = [
        'image_desktop_ar',
        'image_mobile_ar',
        'image_desktop_en',
        'image_mobile_en',
        'alt_ar',
        'alt_en',
        'link',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Desktop image for the given locale (falls back to the Arabic one). */
    public function desktopImage(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        $path = ($locale === 'en' && $this->image_desktop_en)
            ? $this->image_desktop_en
            : $this->image_desktop_ar;

        return asset($path);
    }

    /** Mobile image for the given locale (falls back to the Arabic one). */
    public function mobileImage(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        $path = ($locale === 'en' && $this->image_mobile_en)
            ? $this->image_mobile_en
            : $this->image_mobile_ar;

        return asset($path);
    }

    /** Alt text for the given locale (falls back to the other language). */
    public function altText(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        $text = $locale === 'en'
            ? ($this->alt_en ?: $this->alt_ar)
            : ($this->alt_ar ?: $this->alt_en);

        return (string) $text;
    }

    /**
     * True only for files uploaded from the dashboard. The original slide
     * images live in public/images (tracked by git) and must never be deleted.
     */
    public static function isUploaded(?string $path): bool
    {
        return $path !== null && str_starts_with($path, self::UPLOAD_PREFIX);
    }
}
