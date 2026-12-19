<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="/tn.svg" type="image/svg+xml">
    @if(config('app.google_site_verification'))
        <meta name="google-site-verification" content="{{ config('app.google_site_verification') }}">
    @endif
    @if(config('app.bing_site_verification'))
        <meta name="msvalidate.01" content="{{ config('app.bing_site_verification') }}">
    @endif
    <title>{{ $seo ? $seo['title'].' | TeknoNalar' : ($status === 404 ? 'Halaman tidak ditemukan | TeknoNalar' : 'TeknoNalar') }}</title>
    <meta name="robots" content="{{ $seo ? 'index, follow, max-image-preview:large' : 'noindex, follow' }}">
    @if($seo)
        <link rel="canonical" href="{{ $seo['canonical'] }}">
        <meta name="description" content="{{ $seo['description'] }}">
        <meta property="og:locale" content="id_ID">
        <meta property="og:site_name" content="TeknoNalar">
        <meta property="og:type" content="{{ $article ? 'article' : 'website' }}">
        <meta property="og:url" content="{{ $seo['canonical'] }}">
        <meta property="og:title" content="{{ $seo['title'] }}">
        <meta property="og:description" content="{{ $seo['description'] }}">
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:alt" content="{{ $seo['title'] }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seo['title'] }}">
        <meta name="twitter:description" content="{{ $seo['description'] }}">
        <meta name="twitter:image" content="{{ $seo['image'] }}">
        @if($article)
            <meta name="author" content="{{ $article->user?->name ?: 'TeknoNalar' }}">
            <meta property="article:section" content="{{ $article->category }}">
            <meta property="article:published_time" content="{{ $article->created_at?->toAtomString() }}">
            <meta property="article:modified_time" content="{{ $article->updated_at?->toAtomString() }}">
            <link rel="preload" as="image" fetchpriority="high" href="{{ $seo['image'] }}">
        @endif
        @isset($seo['schema'])
            <script type="application/ld+json" id="page-schema">{!! Illuminate\Support\Js::encode($seo['schema']) !!}</script>
        @endisset
    @endif
    <script type="application/json" id="site-pages">{!! Illuminate\Support\Js::encode($sections) !!}</script>
    @if($article)
        <script type="application/json" id="initial-article">{!! Illuminate\Support\Js::encode($article) !!}</script>
    @endif
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body>
    <div id="app">
        @include('public-content')
    </div>
</body>
</html>

