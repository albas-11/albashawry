<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ($lenses as $lens)
    <url>
        <loc>{{ $lens->canonical_url ?: $lens->public_url }}</loc>
        @if ($lens->updated_at)
            <lastmod>{{ $lens->updated_at->toAtomString() }}</lastmod>
        @endif
    </url>
@endforeach
</urlset>