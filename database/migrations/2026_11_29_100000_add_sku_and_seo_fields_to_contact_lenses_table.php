<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product code (SKU) + SEO fields for contact lenses, same idea as the products table.
 * Only adds nullable columns: existing lenses and their URLs stay exactly as they are.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contact_lenses', function (Blueprint $table) {
            if (! Schema::hasColumn('contact_lenses', 'sku')) {
                $table->string('sku', 100)->nullable()->unique();
            }

            // Optional SEO slug: while NULL the lens keeps its /products/contact-lenses/{id} URL
            if (! Schema::hasColumn('contact_lenses', 'slug')) {
                $table->string('slug')->nullable()->unique();
            }

            if (! Schema::hasColumn('contact_lenses', 'seo_title')) {
                $table->json('seo_title')->nullable();
            }

            if (! Schema::hasColumn('contact_lenses', 'seo_description')) {
                $table->json('seo_description')->nullable();
            }

            if (! Schema::hasColumn('contact_lenses', 'canonical_url')) {
                $table->string('canonical_url')->nullable();
            }

            if (! Schema::hasColumn('contact_lenses', 'seo_noindex')) {
                $table->boolean('seo_noindex')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('contact_lenses', function (Blueprint $table) {
            if (Schema::hasColumn('contact_lenses', 'sku')) {
                $table->dropUnique(['sku']);
            }

            if (Schema::hasColumn('contact_lenses', 'slug')) {
                $table->dropUnique(['slug']);
            }

            $table->dropColumn(array_values(array_filter(
                ['sku', 'slug', 'seo_title', 'seo_description', 'canonical_url', 'seo_noindex'],
                fn ($column) => Schema::hasColumn('contact_lenses', $column)
            )));
        });
    }
};