<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EditionController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\UploadController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\CommentController;

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:6,1');
    Route::post('verify-otp', [AuthController::class, 'verifyOtp'])->middleware('throttle:6,1');
    Route::post('resend-otp', [AuthController::class, 'resendOtp']);
    Route::middleware('web')->group(function () {
        Route::get('google', [AuthController::class, 'redirectToGoogle']);
        Route::post('google/callback', [AuthController::class, 'handleGoogleCallback']);
    });
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api');
});

Route::get('edition', [EditionController::class, 'show']);
Route::get('articles', [ArticleController::class, 'index'])->middleware('cache.headers:no_cache;etag');
Route::get('articles/popular', [ArticleController::class, 'popular'])->middleware('cache.headers:no_cache;etag');
Route::get('articles/saved', [ArticleController::class, 'saved']);
Route::get('articles/{article}', [ArticleController::class, 'show']);
Route::get('articles/{article}/comments', [CommentController::class, 'index'])->middleware('cache.headers:no_cache;etag');
Route::get('videos', [VideoController::class, 'index'])->middleware('cache.headers:no_cache;etag');
Route::post('videos/{id}/view', [VideoController::class, 'incrementViews']);

Route::middleware(['auth:api', \App\Http\Middleware\ActiveUser::class])->group(function () {
    Route::get('auth/me', fn () => response()->json(auth('api')->user())->header('Cache-Control', 'private, no-store'));
    Route::post('subscribe', [SubscriptionController::class, 'subscribe']);

    // Article Routes for Authenticated Users
    Route::get('my-articles', [ArticleController::class, 'myArticles']);
    Route::post('articles', [ArticleController::class, 'store']);
    Route::put('articles/{article}', [ArticleController::class, 'update']);
    Route::delete('articles/{article}', [ArticleController::class, 'destroy']); // Logic in controller handles permissions
    Route::post('articles/{id}/restore', [ArticleController::class, 'restore']);
    Route::get('articles/{article}/logs', [ArticleController::class, 'logs']);
    Route::post('uploads/images', [UploadController::class, 'store']);

    // Comment Routes
    Route::post('articles/{article}/comments', [CommentController::class, 'store']);
    Route::put('comments/{comment}', [CommentController::class, 'update']);
    Route::delete('comments/{comment}', [CommentController::class, 'destroy']);

    // Notification Routes
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::put('notifications/{notification}/read', [NotificationController::class, 'markAsRead']);
    Route::put('notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    
    // Sidebar Menu Route
    Route::get('sidebar-menu', function (\Illuminate\Http\Request $request) {
        $user = $request->user();
        $menu = [];
        
        // Common menu for all auth users
        $menu[] = [
            'label' => 'Artikel Saya',
            'to' => '/my-articles',
            'icon' => 'document'
        ];

        // Admin menu
        if ($user->canReview()) {
            $menu[] = ['label' => 'Portal admin', 'to' => '/admin', 'icon' => 'grid'];
            $menu[] = [
                'label' => 'Verifikasi Artikel',
                'to' => '/admin/pending-articles',
                'icon' => 'verify'
            ];
        }
        if ($user->is_admin) {
            $menu[] = ['label' => 'Redaksi & iklan', 'to' => '/admin/edition', 'icon' => 'layers'];
            $menu[] = ['label' => 'Aktivitas', 'to' => '/admin/activity', 'icon' => 'clock'];
            $menu[] = [
                'label' => 'Kelola pengguna',
                'to' => '/admin/users',
                'icon' => 'users'
            ];
        }

        return response()->json($menu);
    });
});

// Admin Routes
Route::middleware(['auth:api', 'admin:review'])->group(function () {
    Route::get('admin/overview', [AdminController::class, 'overview']);
    Route::get('admin/pending-articles', [AdminController::class, 'pendingArticles']);
    Route::post('admin/articles/{article}/approve', [AdminController::class, 'approveArticle']);
    Route::post('admin/articles/{article}/reject', [AdminController::class, 'rejectArticle']);
    Route::get('admin/verification-stats', [AdminController::class, 'getVerificationStats']);
});

Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('admin/edition', [EditionController::class, 'edit']);
    Route::put('admin/edition', [EditionController::class, 'update']);
    Route::put('admin/users/{user}/role', [AdminController::class, 'changeRole'])->middleware('superadmin');
    Route::get('admin/users', [AdminController::class, 'users']);
    Route::delete('admin/users/{user}', [AdminController::class, 'deleteUser'])->middleware('superadmin');
    Route::put('admin/users/{user}/toggle-active', [AdminController::class, 'toggleActive']);
    Route::get('admin/users/{user}/backup', [AdminController::class, 'backupUser']);
    Route::get('admin/audit-logs', [AdminController::class, 'auditLogs']);
    Route::post('admin/videos', [VideoController::class, 'store']);
    Route::delete('admin/videos/{video}', [VideoController::class, 'destroy']);
});
