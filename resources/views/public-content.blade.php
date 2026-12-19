{{-- Readable before Vue mounts, including when JavaScript cannot run. --}}
<main class="public-content">
    <nav aria-label="Utama">
        <a href="/">TeknoNalar</a>
        <a href="/news">Berita</a>
        @foreach(\App\Models\Article::CATEGORIES as $topic)
            <a href="/?category={{ urlencode($topic) }}">{{ $topic }}</a>
        @endforeach
        <a href="/about">Tentang</a>
    </nav>
    @if($article)
        <article>
            <a href="/?category={{ urlencode($article->category) }}">{{ $article->category }}</a>
            <h1>{{ $article->title }}</h1>
            <p>{{ $article->user?->name ?: 'TeknoNalar' }} · <time datetime="{{ $article->created_at?->toAtomString() }}">{{ $article->created_at?->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMMM YYYY') }}</time></p>
            <img src="{{ $seo['image'] }}" alt="{{ $article->title }}" fetchpriority="high">
            @foreach(preg_split('/\n\s*\n/', trim($article->content)) as $paragraph)
                @if(str_starts_with($paragraph, '## '))
                    <h2>{{ substr($paragraph, 3) }}</h2>
                @elseif(str_starts_with($paragraph, '~~~') && str_ends_with($paragraph, '~~~'))
                    <pre><code>{{ trim(substr($paragraph, 3, -3)) }}</code></pre>
                @elseif(preg_match('/^Sumber: (.+?) - (https:\/\/\S+)$/i', $paragraph, $source))
                    <p>Sumber <a href="{{ $source[2] }}" rel="nofollow noopener noreferrer">{{ $source[1] }}</a></p>
                @else
                    <p>{{ $paragraph }}</p>
                @endif
            @endforeach
        </article>
        @if(count($related))
            <h2>Artikel Terkait</h2>
            @foreach($related as $story)
                <p><a href="/articles/{{ $story['id'] }}">{{ $story['title'] }}</a></p>
            @endforeach
        @endif
    @elseif($feed)
        <h1>{{ $seo['title'] ?? $category }}</h1>
        @foreach($feed as $story)
            <article>
                <h2><a href="/articles/{{ $story['id'] }}">{{ $story['title'] }}</a></h2>
                <p>{{ $story['excerpt'] }}</p>
            </article>
        @endforeach
        <nav aria-label="Halaman berita">
            @if($page > 1)
                <a rel="prev" href="{{ \App\Services\PageSeo::archive($page-1, $category) }}">Halaman sebelumnya</a>
            @endif
            @if($feed->hasMorePages())
                <a rel="next" href="{{ \App\Services\PageSeo::archive($page+1, $category) }}">Halaman berikutnya</a>
            @endif
        </nav>
    @elseif($path === '/about')
        <h1>Tentang TeknoNalar</h1>
        <p>Kami menulis berita, analisis, dan panduan teknologi dalam bahasa Indonesia. Dari cara kerja chip hingga keamanan akun, kami membahas bagaimana teknologi bekerja dan apa pengaruhnya bagi pembaca.</p>
        @foreach(\App\Models\Article::CATEGORIES as $topic)
            <h2><a href="/?category={{ urlencode($topic) }}">{{ $topic }}</a></h2>
            <p>{{ $sections[$topic]['description'] }}</p>
        @endforeach
    @elseif($status === 404)
        <h1>Halaman tidak ditemukan</h1>
        <a href="/news">Baca berita terbaru</a>
    @else
        <noscript>Aktifkan JavaScript untuk menggunakan halaman ini.</noscript>
    @endif
</main>
