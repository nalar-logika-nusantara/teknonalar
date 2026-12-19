<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StorageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\PageController;
use App\Services\PageSeo;
use App\Http\Controllers\SubscriptionController;

// Subscription
Route::get('/unsubscribe', [SubscriptionController::class, 'unsubscribe'])->name('unsubscribe');

// These public machine-readable resources have no session or user-specific content.
Route::withoutMiddleware('web')->group(function () {
    Route::get('/sitemap.xml', [SitemapController::class, 'index'])->middleware('cache.headers:public;max_age=300;etag');
    Route::get('/news-sitemap.xml', [SitemapController::class, 'news'])->middleware('cache.headers:public;max_age=300;etag');
    Route::get('/robots.txt', function () {
        $content = "User-agent: *\nAllow: /\nSitemap: ".PageSeo::url('/sitemap.xml')
            ."\nSitemap: ".PageSeo::url('/news-sitemap.xml')."\n";
        return response($content, 200)->header('Content-Type', 'text/plain; charset=UTF-8');
    })->middleware('cache.headers:public;max_age=3600;etag');
});

// Serve storage files (must be before catch-all route)
Route::get('/storage/{path}', [StorageController::class, 'serve'])
    ->where('path', '.*')
    ->name('storage.serve');

Route::get('/{any?}', PageController::class)->where('any', '.*');
