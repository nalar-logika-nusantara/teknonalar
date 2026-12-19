<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Comment;
use Illuminate\Validation\Rule;
use App\Models\User;
use App\Models\ActivityLog;
use App\Models\Notification;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Mail\AccountDeleted;

class AdminController extends Controller
{
    private function submissions()
    {
        return Article::with('user:id,name,role')->where('is_admin_post', false)
            ->whereIn('status', ['pending', 'published', 'rejected']);
    }

    private function reviewQueue()
    {
        return $this->submissions()->where('status', 'pending')
            ->orderByDesc(User::selectRaw("CASE WHEN role = 'vip' THEN 1 ELSE 0 END")
                ->whereColumn('users.id', 'articles.user_id'))
            ->oldest('articles.id');
    }

    private function activities()
    {
        // Keep private snapshots, IPs and user agents out of the dashboard.
        return ActivityLog::with('user:id,name')
            ->select('id', 'user_id', 'action', 'model_type', 'model_id', 'created_at')
            ->selectRaw("CASE WHEN action IN ('role_change','status_change') AND model_type = ? THEN description END AS detail", [User::class])
            ->addSelect(['article_title' => Article::withTrashed()->select('title')
                ->whereColumn('articles.id', 'activity_logs.model_id')
                ->where('activity_logs.model_type', Article::class)])
            ->latest('id');
    }

    public function overview(Request $request)
    {
        $admin = $request->user()->is_admin;
        return response()->json([
            'users' => $admin ? User::count() : null,
            'approved_today' => $admin ? null : ActivityLog::where('action', 'approve')->where('created_at', '>=', today())->count(),
            'rejected_today' => $admin ? null : ActivityLog::where('action', 'reject')->where('created_at', '>=', today())->count(),
            'published' => Article::where('status', 'published')->count(),
            'pending' => $this->reviewQueue()->count(),
            'comments' => Comment::whereHas('article', fn ($q) => $q->where('status', 'published'))->count(),
            'queue' => $this->reviewQueue()->limit(3)->get(['id', 'user_id', 'title', 'category', 'image_url', 'created_at']),
            'latest' => Article::where('status', 'published')->latest('updated_at')->limit(3)
                ->with('user:id,name')->get(['id', 'user_id', 'title', 'category', 'image_url', 'updated_at']),
            'activity' => $admin ? $this->activities()->limit(6)->get() : [],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function pendingArticles(Request $request)
    {
        $request->validate(['status' => 'sometimes|in:pending,published,rejected,all']);
        $status = $request->input('status', 'pending');
        $query = $status === 'pending' ? $this->reviewQueue() : $this->submissions()->latest('id');
        if (in_array($status, ['published', 'rejected'], true)) {
            $query->where('status', $status);
        }

        return response()->json($query->paginate(10))->header('Cache-Control', 'private, no-store');
    }

    public function users(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:120',
            'role' => ['nullable', Rule::in([...User::ASSIGNABLE_ROLES, 'owner'])],
            'status' => 'nullable|in:active,inactive',
        ]);
        $users = User::select('id', 'name', 'email', 'email_verified', 'role', 'is_active', 'is_admin', 'created_at', 'last_login_at')
            ->withCount(['articles', 'comments'])->latest('id');
        if ($request->filled('q')) {
            $pattern = '%'.$request->input('q').'%';
            $users->where(fn ($q) => $q->where('name', 'like', $pattern)->orWhere('email', 'like', $pattern));
        }
        if ($request->filled('role')) {
            $users->where('role', $request->input('role'));
        }
        if ($request->filled('status')) {
            $users->where('is_active', $request->input('status') === 'active');
        }

        return response()->json($users->paginate(20))->header('Cache-Control', 'private, no-store');
    }

    public function changeRole(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::in(User::ASSIGNABLE_ROLES)]]);
        return DB::transaction(function () use ($user, $data) {
            $target = User::lockForUpdate()->findOrFail($user->id);
            abort_if($target->hasOwnerEmail() || $target->is(auth('api')->user()), 403, 'Peran Owner dilindungi.');
            abort_if(!$target->email_verified && $data['role'] !== 'member', 422, 'Email pengguna belum terverifikasi.');
            $previous = $target->role;
            if ($previous !== $data['role']) {
                $target->role = $data['role'];
                $target->save();
                ActivityLogService::logGeneric('role_change', User::class, $target->id,
                    ['role' => $previous], ['role' => $target->role],
                    "{$target->name} · {$previous} → {$target->role}");
            }

            return response()->json(['role' => $target->role]);
        });
    }

    public function toggleActive(User $user)
    {
        if ($user->isSuperAdmin() || $user->hasOwnerEmail()) {
            return response()->json(['message' => 'Cannot modify super admin'], 403);
        }

        return DB::transaction(function () use ($user) {
            if ($user->exists) {
                $user = User::lockForUpdate()->findOrFail($user->id);
            }
            abort_if($user->is(auth('api')->user()) || ($user->is_admin && !auth('api')->user()?->isSuperAdmin()),
                403, 'Anda tidak dapat mengubah status akun ini.');
            $user->is_active = request()->has('is_active')
                ? request()->validate(['is_active' => 'required|boolean'])['is_active']
                : !$user->is_active;
            $user->save();
            $status = $user->is_active ? 'activated' : 'deactivated';
            if ($user->wasChanged('is_active')) {
                ActivityLogService::logUserStatusChanged($user);
            }

            return response()->json(['message' => "User {$status} successfully", 'user' => $user]);
        });
    }

    public function backupUser(User $user)
    {
        abort_if($user->is_admin && !auth('api')->user()->isSuperAdmin(), 403);
        $data = $user->makeHidden(['google_id'])->load(['articles']);
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
    
    public function deleteUser(User $user)
    {
        if ($user->hasOwnerEmail() || $user->id === auth('api')->id()) {
             return response()->json(['message' => 'Cannot delete super admin'], 403);
        }

        // Email notification
        try {
            Mail::to($user->email)->send(new AccountDeleted($user));
        } catch (\Exception $e) {
            // Log error but continue deletion
            Log::error('Failed to send account deletion email: ' . $e->getMessage());
        }

        DB::transaction(function () use ($user) {
            ActivityLogService::logUserDeleted($user);
            $user->delete();
        });
        \App\Services\ArticleFeed::invalidate();
        \Illuminate\Support\Facades\Cache::forget('videos.index.data');
        
        return response()->json(['message' => 'User deleted successfully']);
    }
    
    public function auditLogs(Request $request)
    {
        $request->validate(['action' => 'nullable|string|max:40', 'user_id' => 'nullable|integer|min:1']);
        $logs = $this->activities();
        if ($request->filled('action')) {
            $logs->where('action', $request->input('action'));
        }
        if ($request->filled('user_id')) {
            $logs->where('user_id', $request->input('user_id'));
        }

        return response()->json($logs->paginate(20))->header('Cache-Control', 'private, no-store');
    }

    public function approveArticle(Request $request, Article $article)
    {
        abort_if($article->is_admin_post || (!$request->user()->is_admin && $article->user_id === $request->user()->id),
            403, 'Naskah ini harus ditinjau oleh pengelola lain.');
        if ($article->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending articles can be approved'
            ], 400);
        }

        $validated = $request->validate([
            'feedback' => ['nullable', 'string', 'max:1000']
        ]);

        DB::beginTransaction();
        try {
            $article = Article::lockForUpdate()->findOrFail($article->id);
            if ($article->status !== 'pending') {
                DB::rollBack();
                return response()->json(['message' => 'Naskah sudah ditinjau.'], 409);
            }
            // Update article status
            $article->update([
                'status' => 'published',
                'rejection_reason' => null,
                'feedback' => $validated['feedback'] ?? null
            ]);

            // Create notification for article owner
            $message = 'Artikel Anda "' . $article->title . '" telah disetujui dan diterbitkan.';
            if (!empty($validated['feedback'])) {
                $message .= ' Feedback: ' . $validated['feedback'];
            }

            Notification::create([
                'user_id' => $article->user_id,
                'type' => 'article_approved',
                'data' => ['article_id' => $article->id],
                'message' => $message,
            ]);

            // Log the approval
            ActivityLogService::logArticleApproved($article, $validated['feedback'] ?? null);

            DB::commit();

            return response()->json([
                'message' => 'Artikel berhasil disetujui dan diterbitkan',
                'article' => $article->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to approve article: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Gagal menyetujui artikel',
            ], 500);
        }
    }

    public function rejectArticle(Request $request, Article $article)
    {
        abort_if($article->is_admin_post || (!$request->user()->is_admin && $article->user_id === $request->user()->id),
            403, 'Naskah ini harus ditinjau oleh pengelola lain.');
        if ($article->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending articles can be rejected'
            ], 400);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255']
        ]);

        DB::beginTransaction();
        try {
            $article = Article::lockForUpdate()->findOrFail($article->id);
            if ($article->status !== 'pending') {
                DB::rollBack();
                return response()->json(['message' => 'Naskah sudah ditinjau.'], 409);
            }
            // Update article status
            $article->update([
                'status' => 'rejected',
                'rejection_reason' => $validated['reason'],
                'feedback' => $validated['reason'] // Also store in feedback for consistency
            ]);

            // Create notification for article owner
            $message = 'Artikel Anda "' . $article->title . '" ditolak. Alasan: ' . $validated['reason'];

            Notification::create([
                'user_id' => $article->user_id,
                'type' => 'article_rejected',
                'message' => $message,
            ]);

            // Log the rejection
            ActivityLogService::logArticleRejected($article, $validated['reason']);

            DB::commit();

            return response()->json([
                'message' => 'Artikel berhasil ditolak',
                'article' => $article->fresh()
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to reject article: ' . $e->getMessage());
            
            return response()->json([
                'message' => 'Gagal menolak artikel',
            ], 500);
        }
    }

    public function getVerificationStats()
    {
        $today = now()->startOfDay();
        
        $stats = [
            'pending_count' => $this->reviewQueue()->count(),
            'approved_today' => Article::where('status', 'published')
                ->whereDate('updated_at', $today)
                ->where('is_admin_post', false)
                ->count(),
            'rejected_today' => Article::where('status', 'rejected')
                ->whereDate('updated_at', $today)
                ->count(),
            'total_pending_users' => Article::where('status', 'pending')
                ->distinct('user_id')
                ->count('user_id'),
        ];

        return response()->json($stats);
    }
}
