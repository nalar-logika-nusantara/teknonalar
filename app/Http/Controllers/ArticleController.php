<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\User;
use App\Models\Notification;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\ArticleFeed;
use App\Services\ArticleImage;
use App\Services\PageSeo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $params = $request->validate([
            'page' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'sort' => ['nullable', Rule::in(['latest', 'views'])],
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(Article::CATEGORIES)],
        ]);
        $articles = ArticleFeed::page($params['page'] ?? 1, $params['category'] ?? '', $params['q'] ?? '', $params['sort'] ?? 'latest');

        return response()->json($articles->appends($request->only('category', 'q', 'sort')));
    }

    public function saved(Request $request)
    {
        $request->validate(['ids' => ['required', 'string', 'regex:/^\d{1,18}(,\d{1,18}){0,99}$/D']]);

        return response()->json(ArticleFeed::saved(explode(',', $request->query('ids'))))
            ->header('Cache-Control', 'private, no-store');
    }

    public function myArticles()
    {
        $articles = Article::where('user_id', auth('api')->id())
            ->latest()
            ->paginate(10);
        
        return response()->json($articles);
    }

    public function show(Article $article)
    {
        $user = auth('api')->user();
        if (!$user?->is_active) {
            $user = null;
        }
        $isAdmin = $user && (bool) ($user->is_admin ?? false);
        $isOwner = $user && $article->user_id === $user->id;

        if ($article->status !== 'published' && !$isOwner && !$isAdmin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        if ($article->status === 'published') {
            // Count the read in one query without touching the editorial update timestamp.
            DB::table('articles')->where('id', $article->id)->incrementEach([
                'views_count' => 1, 'weekly_views_count' => 1,
            ]);
            $article->views_count++;
            $article->weekly_views_count++;
        }
        if (!$isOwner && !$isAdmin) {
            $article->makeHidden(['feedback', 'rejection_reason']);
        }

        $article->load('user:id,name');
        if ($article->status === 'published') {
            $article->setAttribute('seo', PageSeo::article($article));
        }
        return response()->json($article)->header('Cache-Control', 'private, no-store');
    }

    public function popular(Request $request)
    {
        $params = $request->validate([
            'category' => ['nullable', Rule::in(Article::CATEGORIES)],
        ]);

        return response()->json(ArticleFeed::popular($params['category'] ?? ''));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string', 'min:50'],
            'category' => ['required', 'string', Rule::in(Article::CATEGORIES)],
            'image_url' => ['nullable', 'required_without:image_file', 'string', 'max:255', ArticleImage::validateUrl(...)],
            'image_file' => ['nullable', ...ArticleImage::RULES, 'required_without:image_url'],
        ]);

        $uploaded = $request->hasFile('image_file') ? ArticleImage::store($request->file('image_file')) : null;
        unset($validated['image_file']);
        if ($uploaded) {
            $validated['image_url'] = $uploaded;
        }

        DB::beginTransaction();
        try {
            $user = auth('api')->user();
            $isAdmin = $user && (bool) ($user->is_admin ?? false);
            
            // Default status: Published for Admin, Pending for regular users
            $status = $isAdmin ? 'published' : 'pending';
            
            // Allow Admin to override status if provided
            if ($isAdmin && $request->has('status') && in_array($request->status, ['published', 'draft', 'pending'])) {
                $status = $request->status;
            }

            $article = Article::create([
                'title' => $validated['title'],
                'content' => $validated['content'],
                'category' => $validated['category'],
                'image_url' => $validated['image_url'],
                'user_id' => auth('api')->id(),
                'status' => $status,
                'is_admin_post' => $isAdmin && $status !== 'pending',
            ]);

            // Notify admins
            $admins = User::whereIn('role', ['owner', 'admin', 'editor'])->where('is_active', true)->get(['id']);
            foreach ($admins as $admin) {
                $msg = $isAdmin 
                    ? 'Artikel baru "' . $article->title . '" telah diterbitkan oleh Admin.'
                    : 'Artikel baru "' . $article->title . '" menunggu verifikasi.';

                Notification::create([
                    'user_id' => $admin->id,
                    'type' => 'new_article_submission',
                    'data' => ['article_id' => $article->id, 'status' => $status],
                    'message' => $msg,
                ]);
            }

            // Log the creation
            ActivityLogService::logArticleCreated($article);

            DB::commit();

            return response()->json([
                'message' => $status === 'published' ? 'Artikel berhasil diterbitkan.' : 'Artikel berhasil disimpan.',
                'article' => $article
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($uploaded) {
                ArticleImage::discard($uploaded);
            }
            Log::error('Failed to create article: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Gagal membuat artikel',
            ], 500);
        }
    }

    public function update(Request $request, Article $article)
    {
        $user = auth('api')->user();
        $isAdmin = $user && (bool) ($user->is_admin ?? false);
        $isOwner = $article->user_id === auth('api')->id();
        
        if (! $isOwner && ! $isAdmin) {
            return response()->json([
                'message' => 'Anda tidak memiliki izin untuk mengubah artikel ini'
            ], 403);
        }

        $rules = [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string', 'min:50'],
            'category' => ['sometimes', 'required', 'string', Rule::in(Article::CATEGORIES)],
            'image_url' => ['sometimes', 'required', 'string', 'max:255', ArticleImage::validateUrl(...)],
            'image_file' => ['nullable', ...ArticleImage::RULES],
        ];

        if ($isAdmin) {
            $rules['status'] = ['sometimes', 'required', Rule::in(['draft', 'pending', 'published', 'rejected'])];
            $rules['rejection_reason'] = ['sometimes', 'nullable', 'string'];
            $rules['feedback'] = ['sometimes', 'nullable', 'string'];
        }

        $validated = $request->validate($rules);

        $uploaded = $request->hasFile('image_file') ? ArticleImage::store($request->file('image_file')) : null;
        unset($validated['image_file']);
        if ($uploaded) {
            $validated['image_url'] = $uploaded;
        }

        DB::beginTransaction();
        try {
            // Store old values for logging
            $oldValues = $article->only(['title', 'content', 'category', 'image_url', 'status']);
            $oldStatus = $article->status;

            // If user updates (not admin), reset status to pending
            if (!$isAdmin) {
                $validated['status'] = 'pending';
                $validated['is_admin_post'] = false;
                $validated['rejection_reason'] = null;
                $validated['feedback'] = null;
            }

            $article->update($validated);

            // Notify owner if status changed (by Admin)
            if ($isAdmin && isset($validated['status']) && $validated['status'] !== $oldStatus && $article->user_id !== $user->id) {
                 $message = '';
                 $feedback = $validated['feedback'] ?? ($validated['rejection_reason'] ?? '');
                 
                 if ($validated['status'] === 'published') {
                     $message = 'Artikel Anda "' . $article->title . '" telah diterbitkan.';
                     if ($feedback) $message .= " Feedback: $feedback";
                 } elseif ($validated['status'] === 'rejected') {
                     $reason = $feedback ?: 'Tidak ada alasan.';
                     $message = 'Artikel Anda "' . $article->title . '" ditolak. Alasan: ' . $reason;
                 }
                 
                 if ($message) {
                     Notification::create([
                         'user_id' => $article->user_id,
                         'type' => 'article_status_update',
                         'message' => $message,
                     ]);
                 }
            }

            // Log the update
            ActivityLogService::logArticleUpdated($article, $oldValues);

            DB::commit();

            return response()->json([
                'message' => 'Artikel berhasil diperbarui',
                'article' => $article
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            if ($uploaded) {
                ArticleImage::discard($uploaded);
            }
            Log::error('Failed to update article: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Gagal memperbarui artikel',
            ], 500);
        }
    }

    public function destroy(Article $article)
    {
        // Check if article can be deleted (business logic)
        // Admin can delete any article, Owner can delete their own
        $user = auth('api')->user();
        $isAdmin = $user && (bool) ($user->is_admin ?? false);
        $isOwner = $article->user_id === $user->id;

        if (!$isOwner && !$isAdmin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::beginTransaction();
        try {
            // Log the deletion BEFORE deleting (so we still have the data)
            ActivityLogService::logArticleDeleted($article);

            $article->delete();

            DB::commit();

            return response()->json([
                'message' => 'Artikel berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete article: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Gagal menghapus artikel',
            ], 500);
        }
    }

    public function restore(int $id)
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $user = auth('api')->user();
        abort_unless($user->is_admin || $article->user_id === $user->id, 403);

        DB::transaction(function () use ($article, $user) {
            if (!$user->is_admin) {
                $article->status = 'pending';
                $article->is_admin_post = false;
            }
            $article->restore();
            ActivityLogService::logArticleRestored($article);
        });

        return response()->json(['article' => $article]);
    }

    public function logs(Article $article)
    {
        $user = auth('api')->user();
        $isAdmin = $user->is_admin || ($user->canReview() && !$article->is_admin_post && $article->status !== 'draft');
        $isOwner = $article->user_id === auth('api')->id();

        if (!$isOwner && !$isAdmin) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $logs = $article->activityLogs()->with('user:id,name')->latest()->limit(50)->get(['id', 'action', 'created_at', 'user_id']);

        return response()->json($logs);
    }
}
