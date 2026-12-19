<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Services\ActivityLogService;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $access = 'admin'): Response
    {
        $user = $request->user('api');
        if (!$user?->is_active || !($access === 'review' ? $user->canReview() : $user->is_admin)) {
            ActivityLogService::logUnauthorizedAccess();
            return response()->json(['message' => 'Anda tidak memiliki akses ke menu ini.'], 403);
        }

        return $next($request);
    }
}
