<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleFeed;
use App\Services\PageSeo;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function __invoke(Request $request)
    {
        $path = '/'.trim($request->path(), '/');
        // Only consolidate public pages on the configured production domain.
        if ($request->getHost() === 'teknonalar.my.id'
            && PageSeo::url() === 'https://www.teknonalar.my.id/'
            && preg_match('~^/(?:news|about|articles/[1-9][0-9]*)?$~D', $path)) {
            $query = $request->getQueryString();
            return redirect()->away(PageSeo::url($path).($query ? '?'.$query : ''), 301);
        }
        $sections = PageSeo::sections();
        $seo = $article = $feed = null;
        $related = [];
        $status = 200;
        $category = '';
        $page = 1;

        if (preg_match('~^/articles/([1-9][0-9]{0,17})$~D', $path, $match)) {
            // A public HTML request must never include draft data or increment views.
            $article = Article::with('user:id,name')->where('status', 'published')
                ->select(['id', 'user_id', 'title', 'content', 'image_url', 'category', 'status', 'created_at', 'updated_at', 'views_count'])
                ->find($match[1]);
            if ($article) {
                $seo = PageSeo::article($article);
                $related = collect(ArticleFeed::page(1, $article->category, '')->items())
                    ->reject(fn ($item) => $item['id'] === $article->id)->take(3);
            } else {
                $status = 404;
            }
        } elseif ($path === '/about') {
            $seo = $sections[$path];
        } elseif (in_array($path, ['/', '/news'], true)) {
            $query = $request->query();
            $category = $query['category'] ?? '';
            $term = $query['q'] ?? '';
            $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]);
            if (!$page || ($category !== '' && !in_array($category, Article::CATEGORIES, true))) {
                $status = 404;
            } elseif (is_string($term) && trim($term) === '' && ($query['sort'] ?? 'latest') === 'latest') {
                $feed = ArticleFeed::page($page, $category, '');
                if ($page > $feed->lastPage()) {
                    $status = 404;
                    $feed = null;
                } elseif ($feed->total() || !$category) {
                    $seo = $sections[$category ?: ($page > 1 ? '/news' : $path)];
                    if ($page > 1) {
                        $seo['canonical'] = PageSeo::archive($page, $category);
                        $seo['title'] .= " | Halaman $page";
                    }
                }
            }
        } elseif (!in_array($path, [
            '/login', '/register', '/forgot-password', '/admin-login', '/auth-google-callback',
            '/articles/new', '/my-articles', '/tersimpan', '/terpopuler', '/video', '/newsletter',
            '/admin', '/admin/activity', '/admin/edition', '/admin/users', '/admin/pending-articles',
        ], true) && !preg_match('~^/articles/[1-9][0-9]*/edit$~D', $path)) {
            $status = 404;
        }

        $response = response()->view('app', compact('sections', 'seo', 'article', 'related', 'feed', 'category', 'page', 'path', 'status'), $status);
        if (!$seo) {
            $response->header('X-Robots-Tag', 'noindex, follow');
        }
        return $response;
    }
}
