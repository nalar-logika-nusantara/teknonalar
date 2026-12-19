<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\PageSeo;

class SitemapController extends Controller
{
    public function news()
    {
        // Use the date shown in the byline, never refresh publication on a view or edit.
        $now = now()->toImmutable();
        $articles = Article::where('status', 'published')
            ->whereBetween('created_at', [$now->subHours(48), $now])
            ->latest()->orderByDesc('id')->limit(1000)->get(['id', 'title', 'created_at']);

        return response()->view('news-sitemap', compact('articles'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }

    public function index()
    {
        $query = Article::where('status', 'published');
        $pages = [PageSeo::url(), PageSeo::url('/news'), PageSeo::url('/about')];
        foreach ((clone $query)->distinct()->pluck('category') as $category) {
            if (in_array($category, Article::CATEGORIES, true)) {
                $pages[] = PageSeo::category($category);
            }
        }
        $articles = $query->select(['id', 'updated_at', 'image_url'])->lazyById();
        return response()->view('sitemap', compact('pages', 'articles'))
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
