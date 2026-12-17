<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->id();

            // Image paths are relative to /public (e.g. "images/2.webp"
            // for the original slides, "storage/hero-slides/xxx.webp" for uploads).
            $table->string('image_desktop_ar');
            $table->string('image_mobile_ar');
            $table->string('image_desktop_en')->nullable();
            $table->string('image_mobile_en')->nullable();

            $table->string('alt_ar')->nullable();
            $table->string('alt_en')->nullable();
            $table->string('link')->nullable();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Copy the 3 slides that were hard-coded in home.blade.php, using the same
        // images, so the home page looks exactly the same right after deploying.
        $now = now();

        DB::table('hero_slides')->insert([
            [
                'image_desktop_ar' => 'images/year-end-offers-desktop.webp',
                'image_mobile_ar'  => 'images/year-end-offers-mobile.webp',
                'image_desktop_en' => 'images/year-end-offer-desktop-eng.webp',
                'image_mobile_en'  => 'images/year-end-offers-mobile-eng.webp',
                'alt_ar'           => 'عروض نهاية العام - تخفيضات البشاوري حتى 75٪',
                'alt_en'           => 'Year-end offers - Al Bashawri discounts up to 75%',
                'link'             => '/products/sunglasses',
                'sort_order'       => 1,
                'is_active'        => true,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'image_desktop_ar' => 'images/2.webp',
                'image_mobile_ar'  => 'images/2mob.webp',
                'image_desktop_en' => 'images/22.webp',
                'image_mobile_en'  => 'images/mob22.webp',
                'alt_ar'           => 'نظارات شمسية',
                'alt_en'           => 'Sunglasses',
                'link'             => '/products/sunglasses',
                'sort_order'       => 2,
                'is_active'        => true,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
            [
                'image_desktop_ar' => 'images/3.webp',
                'image_mobile_ar'  => 'images/3mob.webp',
                'image_desktop_en' => 'images/33.webp',
                'image_mobile_en'  => 'images/mob33.webp',
                'alt_ar'           => 'نظارات طبية',
                'alt_en'           => 'Prescription Eyeglasses',
                'link'             => '/products/eyeglasses',
                'sort_order'       => 3,
                'is_active'        => true,
                'created_at'       => $now,
                'updated_at'       => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slides');
    }
};
