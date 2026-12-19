<?php echo '<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL; ?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">
@foreach($articles as $article)
    <url>
        <loc>{{ \App\Services\PageSeo::url('/articles/'.$article->id) }}</loc>
        <news:news>
            <news:publication>
                <news:name>TeknoNalar</news:name>
                <news:language>id</news:language>
            </news:publication>
            <news:publication_date>{{ $article->created_at->toAtomString() }}</news:publication_date>
            <news:title>{{ preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $article->title) }}</news:title>
        </news:news>
    </url>
@endforeach
</urlset>
