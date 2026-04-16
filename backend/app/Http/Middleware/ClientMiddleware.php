<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ClientMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->user() || $request->user()->role !== 'client') {
            return response()->json(['message' => 'غير مصرح لك بهذا الإجراء'], 403);
        }
        return $next($request);
    }
}
