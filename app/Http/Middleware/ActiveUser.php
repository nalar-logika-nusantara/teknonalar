<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user('api')?->is_active) {
            return response()->json(['message' => 'Akun Anda sudah tidak aktif.'], 401);
        }

        return $next($request);
    }
}
