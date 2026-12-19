<?php echo '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
    @foreach ($pages as $page)
    <url><loc>{{ $page }}</loc></url>
    @endforeach
    @foreach ($articles as $article)
    <url>
        <loc>{{ \App\Services\PageSeo::url('/articles/'.$article->id) }}</loc>
        @if($article->updated_at)
        <lastmod>{{ $article->updated_at->toAtomString() }}</lastmod>
        @endif
        @if($article->image_url)
        <image:image><image:loc>{{ \App\Services\PageSeo::image($article->image_url) }}</image:loc></image:image>
        @endif
    </url>
    @endforeach
</urlset>
